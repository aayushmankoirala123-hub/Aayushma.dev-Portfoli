<?php

use App\Models\LabPrint;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

describe('student bookings', function (): void {
    test('the portfolio links to a public booking page with its own search preview', function (): void {
        $this->get(route('home'))->assertOk()
            ->assertSeeHtml('href="'.route('lab-prints.create').'"');

        $page = $this->get(route('lab-prints.create'))->assertOk();
        $page->assertSeeHtml('rel="canonical" href="'.config('portfolio.url').'lab-prints"')
            ->assertSeeHtml('name="description"')
            ->assertDontSee('noindex');
        expect($page->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    });

    test('the form issues a seven-day ticket and leaves pricing to the owner', function (): void {
        $this->freezeTime();
        $form = $this->get('/lab-prints')->assertOk()->assertSee('10%');
        $page = HTMLDocument::createFromString($form->getContent());
        $requestId = $page->querySelector('input[name="request_id"]')?->getAttribute('value');
        expect($requestId)->toBeUuid();
        $booking = [
            'name' => 'Sam <b>K</b>',
            'report' => 'Physics <i>lab</i>',
            'copies' => 2,
            'request_id' => $requestId,
        ];

        $response = $this->post(route('lab-prints.store'), $booking + ['discount_percent' => 100, 'price_rupees' => 1]);

        $response->assertRedirectToRoute('lab-prints.ticket');
        $ticket = LabPrint::sole();
        expect($ticket->code)->toMatch('/^[A-F0-9]{12}$/');
        $this->assertDatabaseHas($ticket, [
            'name' => $booking['name'], 'report' => $booking['report'], 'copies' => 2,
            'discount_percent' => 10, 'expires_at' => now()->addDays(7),
            'price_rupees' => null, 'redeemed_at' => null,
        ]);
        $ticketPage = $this->get(route('lab-prints.ticket'))->assertOk()
            ->assertSeeHtml('name="robots" content="noindex,nofollow"')
            ->assertSeeHtml('id="choose-chat"')
            ->assertDontSeeHtml('wa.me/')
            ->assertSee([$ticket->displayCode(), '10%', $booking['name'], $booking['report']])
            ->assertDontSeeHtml([$booking['name'], $booking['report']]);
        expect($ticketPage->headers->hasCacheControlDirective('no-store'))->toBeTrue();

        $this->travel(7)->days();
        $this->get(route('lab-prints.ticket'))->assertOk()->assertSee('This ticket expired')->assertDontSee(['Copy code', 'Share on WhatsApp']);
    });

    test('resubmitting the same form returns the same ticket', function (): void {
        $booking = ['name' => 'Sam', 'report' => 'Physics', 'copies' => 1, 'request_id' => (string) Str::uuid()];
        $this->post(route('lab-prints.store'), $booking)->assertRedirectToRoute('lab-prints.ticket');
        $ticket = LabPrint::sole();

        $response = $this->withCookie(session()->getName(), session()->getId())->post(route('lab-prints.store'), $booking);

        $response->assertRedirectToRoute('lab-prints.ticket');
        $this->assertDatabaseCount(LabPrint::class, 1);
        $this->get(route('lab-prints.ticket'))->assertOk()->assertSee($ticket->displayCode());
    });

    test('the same request ID in another session cannot reveal an earlier ticket', function (): void {
        $booking = ['name' => 'Sam', 'report' => 'Physics', 'copies' => 1, 'request_id' => (string) Str::uuid()];
        $this->post(route('lab-prints.store'), $booking)->assertRedirectToRoute('lab-prints.ticket');
        $original = LabPrint::sole();
        session()->invalidate();

        $this->post(route('lab-prints.store'), ['name' => 'Asha'] + $booking)->assertRedirectToRoute('lab-prints.ticket');

        $this->assertDatabaseCount(LabPrint::class, 2);
        $this->get(route('lab-prints.ticket'))->assertOk()->assertSee('Asha')->assertDontSee($original->displayCode());
    });

    test('the ticket page shows only the latest booking in the same session', function (): void {
        $booking = ['name' => 'Sam', 'copies' => 1];
        $this->post(route('lab-prints.store'), $booking + ['report' => 'First lab', 'request_id' => (string) Str::uuid()])
            ->assertRedirectToRoute('lab-prints.ticket');
        $this->withCookie(session()->getName(), session()->getId());

        $this->post(route('lab-prints.store'), $booking + ['report' => 'Next lab', 'request_id' => (string) Str::uuid()])
            ->assertRedirectToRoute('lab-prints.ticket');

        $this->assertDatabaseCount(LabPrint::class, 2);
        $this->get(route('lab-prints.ticket'))->assertOk()->assertSee('Next lab')->assertDontSee('First lab');
    });

    test('a visitor without a booking cannot open a ticket by code', function (): void {
        $ticket = LabPrint::factory()->create();

        $response = $this->get(route('lab-prints.ticket', ['code' => $ticket->code]));

        $response->assertRedirectToRoute('lab-prints.create')->assertDontSee($ticket->displayCode());
    });

    test('invalid forms produce errors without issuing a ticket', function (array $fields, array $errors): void {
        $response = $this->from(route('lab-prints.create'))->post(route('lab-prints.store'), $fields);

        $response->assertRedirectToRoute('lab-prints.create')->assertSessionHasErrors($errors);
        $this->assertDatabaseEmpty(LabPrint::class);
    })->with([
        'missing fields' => [[], ['name', 'report', 'copies', 'request_id']],
        'oversized fields and invalid request ID' => [
            ['name' => str_repeat('a', 41), 'report' => str_repeat('a', 101), 'copies' => 11, 'request_id' => 'invalid'],
            ['name', 'report', 'copies', 'request_id'],
        ],
        'no copies' => [['copies' => 0], ['copies' => 'The copies field must be at least 1.']],
        'fractional copies' => [['copies' => '1.5'], ['copies' => 'The copies field must be an integer.']],
    ]);
});

test('visitors cannot check or spend a ticket at the print desk', function (string $action): void {
    $ticket = LabPrint::factory()->create();

    $response = $this->post(route('lab-prints.'.$action), ['code' => $ticket->code, 'ticket_name' => $ticket->name, 'price' => 200]);

    $response->assertRedirectToRoute('lab-prints.login');
    $this->assertDatabaseHas($ticket, ['redeemed_at' => null, 'price_rupees' => null]);
})->with(['verify', 'redeem']);

describe('owner pickup', function (): void {
    beforeEach(function (): void {
        Storage::fake('local')->put('lab-prints/owner.hash', Hash::make('a-test-password'));
        $this->post(route('lab-prints.login.store'), ['username' => config('lab_prints.owner_username'), 'password' => 'a-test-password'])
            ->assertRedirectToRoute('lab-prints.desk');
    });

    test('the desk lists only active pickups', function (): void {
        $this->freezeSecond();
        config(['portfolio.url' => 'https://portfolio.example/']);
        $active = LabPrint::factory()->create(['report' => 'Current <b>lab</b>', 'name' => 'Sam <i>K</i>']);
        LabPrint::factory()->create(['report' => 'Expired lab', 'expires_at' => now()]);
        LabPrint::factory()->create(['report' => 'Collected lab', 'redeemed_at' => now(), 'price_rupees' => 100]);

        $response = $this->get(route('lab-prints.desk'));

        $response->assertOk()->assertSeeHtml('name="robots" content="noindex,nofollow"')
            ->assertSeeHtml('data-copy="https://portfolio.example/lab-prints/"')
            ->assertSee([$active->name, $active->report])
            ->assertDontSeeHtml([$active->name, $active->report])
            ->assertDontSee(['Expired lab', 'Collected lab', $active->displayCode(), $active->code]);
        expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    });

    test('a price preview uses the booked discount once for all copies and keeps the ticket active', function (int $price, string $saved, string $due): void {
        $ticket = LabPrint::factory()->create(['code' => 'AABB0123CDEF', 'copies' => 3]);
        config(['lab_prints.discount_percent' => 20]);

        $response = $this->post(route('lab-prints.verify'), ['name' => $ticket->name, 'code' => 'aabb-0123-cdef', 'price' => $price]);

        $response->assertOk()->assertSee(['AABB-0123-CDEF', $saved, $due]);
        expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
        $this->assertDatabaseHas($ticket, ['redeemed_at' => null, 'price_rupees' => null]);
    })->with([
        'whole rupees' => [200, 'Rs. 20.00', 'Rs. 180.00'],
        'including paisa' => [137, 'Rs. 13.70', 'Rs. 123.30'],
    ]);

    test('a name and code can be checked before pricing and neither a missing nor different name can redeem', function (): void {
        $ticket = LabPrint::factory()->create(['name' => 'Asha Koirala']);
        $pickup = ['name' => '  ASHA   koirala ', 'code' => $ticket->displayCode()];
        $this->post(route('lab-prints.verify'), $pickup)->assertOk()
            ->assertSee('Name and code match')->assertSee('Unused')->assertDontSee('Mark paid');

        foreach (['verify', 'redeem'] as $action) {
            $this->post(route('lab-prints.'.$action), ['code' => $ticket->code, 'price' => 80])->assertSessionHasErrors('name');
            $this->post(route('lab-prints.'.$action), ['name' => 'Asha', 'code' => $ticket->code, 'price' => 80])->assertSessionHasErrors('code');
        }

        $this->post(route('lab-prints.redeem'), $pickup)->assertSessionHasErrors('price');
        $this->assertDatabaseHas($ticket, ['redeemed_at' => null, 'price_rupees' => null]);
    });

    test('a valid code with the wrong name cannot be checked or redeemed', function (string $action): void {
        $ticket = LabPrint::factory()->create(['name' => 'Example User']);

        $response = $this->post(route('lab-prints.'.$action), [
            'code' => $ticket->code, 'ticket_name' => 'Other User', 'price' => 100,
        ]);

        $response->assertRedirectToRoute('lab-prints.desk')
            ->assertSessionHasErrors(['code' => 'No matching ticket. Check the full name and code.']);
        $this->assertDatabaseHas($ticket, ['redeemed_at' => null, 'price_rupees' => null]);
    })->with(['verify', 'redeem']);

    test('the owner can check a name with different case and spacing before payment', function (): void {
        $ticket = LabPrint::factory()->create(['name' => 'Example User']);

        $response = $this->post(route('lab-prints.verify'), [
            'code' => $ticket->code, 'ticket_name' => ' example   USER ', 'price' => 100,
        ]);

        $response->assertOk()->assertSeeHtml('name="name" value="Example User"');
        $this->assertDatabaseHas($ticket, ['redeemed_at' => null, 'price_rupees' => null]);
    });

    test('confirming pickup stores the original total and prevents a second redemption', function (): void {
        $this->freezeTime();
        $this->post(route('lab-prints.store'), [
            'name' => 'Asha', 'report' => 'Physics', 'copies' => 2, 'request_id' => (string) Str::uuid(),
        ])->assertRedirectToRoute('lab-prints.ticket');
        $ticket = LabPrint::sole();
        $pickup = ['code' => $ticket->code, 'name' => $ticket->name, 'price' => 200];
        $receipt = ['redeemed_at' => now(), 'price_rupees' => 200];

        $this->post(route('lab-prints.redeem'), $pickup)->assertRedirectToRoute('lab-prints.desk')
            ->assertSessionHas('success', "Ticket redeemed for {$ticket->name}. Paid Rs. 180.00.");
        $this->assertDatabaseHas($ticket, $receipt);
        $this->get(route('lab-prints.ticket'))->assertOk()
            ->assertSee(['Redeemed', 'Paid', 'Rs. 180.00'])->assertDontSee(['Copy code', 'Share on WhatsApp']);

        $this->travel(1)->minute();
        $this->post(route('lab-prints.verify'), $pickup)->assertRedirectToRoute('lab-prints.desk')
            ->assertSessionHasErrors(['code' => 'This ticket has already been redeemed.']);
        $this->post(route('lab-prints.redeem'), ['code' => $ticket->code, 'name' => $ticket->name, 'price' => 999])
            ->assertRedirectToRoute('lab-prints.desk')->assertSessionHasErrors('code');
        $this->assertDatabaseHas($ticket, $receipt);
    });

    test('a ticket is unusable from the moment it expires', function (string $action): void {
        $this->freezeSecond();
        $ticket = LabPrint::factory()->create(['expires_at' => now()]);

        $response = $this->post(route('lab-prints.'.$action), ['code' => $ticket->code, 'name' => $ticket->name, 'price' => 200]);

        $response->assertRedirectToRoute('lab-prints.desk')->assertSessionHasErrors('code');
        $this->assertDatabaseHas($ticket, ['redeemed_at' => null, 'price_rupees' => null]);
    })->with(['verify', 'redeem']);

    test('unknown codes and invalid pickup prices never redeem a ticket', function (string $action, array $fields, array $errors): void {
        $ticket = LabPrint::factory()->create(['code' => 'AABB0123CDEF']);

        $response = $this->from(route('lab-prints.desk'))->post(route('lab-prints.'.$action), $fields);

        $response->assertRedirectToRoute('lab-prints.desk')->assertSessionHasErrors($errors);
        $this->assertDatabaseHas($ticket, ['redeemed_at' => null, 'price_rupees' => null]);
    })->with([
        'missing inputs' => ['verify', [], ['code', 'name']],
        'incomplete code' => ['verify', ['code' => 'abc', 'price' => 100], ['code' => 'Enter the 12 characters on the ticket.']],
        'unknown ticket' => ['verify', ['code' => 'FFFFFFFFFFFF', 'name' => 'Sam', 'price' => 200], ['code' => 'No matching ticket. Check the full name and code.']],
        'fractional price' => ['verify', ['code' => 'AABB0123CDEF', 'price' => '20.5'], ['price' => 'Enter the total price in whole rupees.']],
        'zero price' => ['redeem', ['code' => 'AABB0123CDEF', 'price' => 0], ['price']],
        'price above limit' => ['redeem', ['code' => 'AABB0123CDEF', 'price' => 100001], ['price']],
    ]);
});
