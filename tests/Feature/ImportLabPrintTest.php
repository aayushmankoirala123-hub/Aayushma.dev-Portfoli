<?php

use App\Models\LabPrint;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('visitors cannot turn a message into a booking', function (): void {
    $response = $this->post(route('lab-prints.import'), [
        'message' => "Ticket: ABCD-1234-0001\nName: Sam\nReport: Physics\nCopies: 2",
    ]);

    $response->assertRedirectToRoute('lab-prints.login');
    $this->assertDatabaseCount(LabPrint::class, 0);
});

describe('accepting a request from the hosted site', function (): void {
    beforeEach(function (): void {
        Storage::fake('local')->put('lab-prints/owner.hash', Hash::make('a-test-password'));
        $this->post(route('lab-prints.login.store'), ['username' => config('lab_prints.owner_username'), 'password' => 'a-test-password'])
            ->assertRedirectToRoute('lab-prints.desk');
    });

    test('the owner can import the emailed code and apply the configured discount once at pickup', function (): void {
        $this->freezeSecond();
        config(['lab_prints.valid_days' => 3, 'lab_prints.discount_percent' => 15]);
        $message = "Ticket: AABB-0123-CDEF\r\nName: Sam <K>\r\nReport: SQL: <b>Lab 3</b>\r\nCopies: 2";

        $response = $this->post(route('lab-prints.import'), [
            'message' => $message, 'price_rupees' => 1, 'discount_percent' => 100, 'redeemed_at' => now(),
        ]);

        $response->assertRedirectToRoute('lab-prints.desk')->assertSessionHas('success');
        $ticket = LabPrint::sole();
        $this->assertDatabaseHas($ticket, [
            'name' => 'Sam <K>', 'report' => 'SQL: <b>Lab 3</b>', 'copies' => 2, 'code' => 'AABB0123CDEF',
            'expires_at' => now()->addDays(3), 'discount_percent' => 15, 'price_rupees' => null, 'redeemed_at' => null,
        ]);
        $this->get(route('lab-prints.desk'))->assertOk()
            ->assertSee(['Import request', 'Sam <K>', 'SQL: <b>Lab 3</b>'])
            ->assertDontSeeHtml(['Sam <K>', '<b>Lab 3</b>']);
        $pickup = ['code' => 'AABB-0123-CDEF', 'price' => 137];
        $this->post(route('lab-prints.verify'), $pickup)->assertOk()->assertSee(['Rs. 20.55', 'Rs. 116.45']);
        $this->post(route('lab-prints.redeem'), $pickup)->assertSessionHas('receipt_id', $ticket->id);
        $this->post(route('lab-prints.redeem'), $pickup)->assertSessionHasErrors('code');
        $this->assertDatabaseHas($ticket, ['price_rupees' => 137, 'redeemed_at' => now()]);
    });

    test('a ticket shown in class can be accepted without email and fills the pickup code', function (): void {
        $this->freezeSecond();
        $data = [
            'source' => 'in-person', 'walk_in_code' => 'ab45-66e0-0f23',
            'name' => 'Sam', 'report' => 'SQL', 'copies' => 2, 'price_rupees' => 1,
        ];

        $response = $this->post(route('lab-prints.import'), $data);

        $response->assertRedirectToRoute('lab-prints.desk')->assertSessionHas('success');
        $this->assertDatabaseHas(LabPrint::class, [
            'name' => 'Sam', 'report' => 'SQL', 'copies' => 2, 'code' => 'AB4566E00F23',
            'price_rupees' => null, 'discount_percent' => 10, 'expires_at' => now()->addDays(7),
        ]);
        $this->get(route('lab-prints.desk'))->assertOk()->assertSeeHtml('value="AB45-66E0-0F23"');
        $this->post(route('lab-prints.import'), $data)->assertSessionHasErrorsIn('walkIn', ['code']);
        $this->assertDatabaseCount(LabPrint::class, 1);
    });

    test('invalid in-person tickets reopen the correct form without adding an order', function (): void {
        $response = $this->followingRedirects()->post(route('lab-prints.import'), [
            'source' => 'in-person', 'walk_in_code' => 'ABCD', 'name' => 'Sam', 'report' => '  ', 'copies' => 11,
        ]);

        $response->assertOk()->assertViewIs('lab-prints.desk');
        $page = HTMLDocument::createFromString($response->getContent());
        expect($page->querySelector('details[open] #walk-in-code')?->getAttribute('value'))->toBe('ABCD');
        expect($page->querySelectorAll('details[open] [role="alert"]'))->toHaveCount(3);
        expect($page->querySelector('details[open] [role="alert"]')?->textContent)->toBe('Check the 12 characters on the ticket.');
        $this->assertDatabaseCount(LabPrint::class, 0);
    });

    test('pasting a duplicate cannot change or reopen a booking', function (string $state): void {
        $this->freezeSecond();
        $ticket = LabPrint::factory()->create([
            'code' => 'AABB0123CDEF',
            'expires_at' => $state === 'expired' ? now()->subDay() : now()->addDay(),
            'redeemed_at' => $state === 'redeemed' ? now() : null,
            'price_rupees' => $state === 'redeemed' ? 100 : null,
        ]);

        $response = $this->post(route('lab-prints.import'), [
            'message' => "Ticket: aabb-0123-cdef\nName: Changed\nReport: Wrong\nCopies: 4",
        ]);

        $response->assertRedirectToRoute('lab-prints.desk')->assertSessionHasErrorsIn('import', [
            'message' => 'That code is already on file. The original booking has not changed.',
        ]);
        $this->assertDatabaseCount(LabPrint::class, 1);
        $this->assertDatabaseHas($ticket, $ticket->only(['name', 'report', 'copies', 'expires_at', 'redeemed_at', 'price_rupees']));
    })->with(['active', 'expired', 'redeemed']);

    test('invalid messages cannot create bookings even alongside valid separate fields', function (mixed $message, string $field): void {
        $response = $this->post(route('lab-prints.import'), [
            'message' => $message, 'name' => 'Sam', 'report' => 'Math', 'code' => 'AABB0123CDEF', 'copies' => 2,
        ]);

        $response->assertRedirectToRoute('lab-prints.desk')->assertSessionHasErrorsIn('import', [$field]);
        $this->assertDatabaseCount(LabPrint::class, 0);
    })->with([
        'missing' => [null, 'message'],
        'array' => [['invalid'], 'message'],
        'incomplete' => ["Name: Jane\nReport: Math\nCopies: 1", 'code'],
        'bad code' => ["Ticket: ABCD-1234-ZZZZ\nName: Jane\nReport: Math\nCopies: 1", 'code'],
        'blank report' => ["Ticket: ABCD-1234-0001\nName: Jane\nReport:   \nCopies: 1", 'report'],
        'long name' => ["Ticket: ABCD-1234-0001\nName: ".str_repeat('a', 41)."\nReport: Math\nCopies: 1", 'name'],
        'long report' => ["Ticket: ABCD-1234-0001\nName: Jane\nReport: ".str_repeat('a', 101)."\nCopies: 1", 'report'],
        'zero' => ["Ticket: ABCD-1234-0001\nName: Jane\nReport: Math\nCopies: 0", 'copies'],
        'too many' => ["Ticket: ABCD-1234-0001\nName: Jane\nReport: Math\nCopies: 11", 'copies'],
        'extra field' => ["Ticket: ABCD-1234-0001\nName: Jane\nReport: Math\nCopies: 1\nPaid: yes", 'code'],
    ]);
});
