<?php

use App\Models\LabPrint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('visitors cannot manage the queue or read receipts through the dashboard', function (): void {
    $waiting = LabPrint::factory()->create();
    $ready = LabPrint::factory()->create(['ready_at' => now()]);
    $paid = LabPrint::factory()->create(['redeemed_at' => now(), 'price_rupees' => 200]);

    $this->followingRedirects()->get('/admin')->assertOk()->assertViewIs('lab-prints.login');
    $this->get(route('lab-prints.records'))->assertRedirectToRoute('lab-prints.login');
    $this->post(route('lab-prints.ready', $waiting))->assertRedirectToRoute('lab-prints.login');
    $this->delete(route('lab-prints.undo-ready', $ready))->assertRedirectToRoute('lab-prints.login');
    $this->get(route('lab-prints.receipt', $paid))->assertRedirectToRoute('lab-prints.login')
        ->assertDontSee($paid->displayCode());

    $this->assertDatabaseHas($waiting, ['ready_at' => null]);
    $this->assertDatabaseHas($ready, ['ready_at' => $ready->ready_at]);
});

describe('owner dashboard', function (): void {
    beforeEach(function (): void {
        Storage::fake('local')->put('lab-prints/owner.hash', Hash::make('a-test-password'));
        $this->post(route('lab-prints.login.store'), ['username' => config('lab_prints.owner_username'), 'password' => 'a-test-password'])
            ->assertRedirectToRoute('lab-prints.desk');
    });

    test('only the owner can load a sealed table without copying rows into the booking queue', function (): void {
        $disk = Storage::disk('local');
        $file = 'lab-prints/print-lab.enc';
        $this->getJson(route('lab-prints.records'))->assertNotFound();
        $disk->put($file, '{"rows":["a private record"]}');
        $this->getJson(route('lab-prints.records'))->assertNotFound()->assertDontSee('a private record');
        $snapshot = 'PL1.'.base64_encode(random_bytes(16)).'.'.base64_encode(random_bytes(12)).'.'.base64_encode(random_bytes(60));
        $disk->put($file, $snapshot);
        $this->get(route('lab-prints.desk'))->assertOk()->assertSee('Unlock table')->assertDontSee($snapshot);
        $response = $this->getJson(route('lab-prints.records'))->assertOk()->assertExactJson(['snapshot' => $snapshot]);
        expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
        $this->post(route('lab-prints.records'), ['rows' => []])->assertStatus(405);
        expect($disk->get($file))->toBe($snapshot);
        $this->assertDatabaseCount(LabPrint::class, 0);
    });

    test('the summary counts unprinted copies and payments since midnight in Nepal across all filters', function (): void {
        $this->travelTo(Carbon::parse('2026-02-10 12:00:00 UTC'));
        LabPrint::factory()->create(['copies' => 3]);
        LabPrint::factory()->create(['copies' => 5, 'ready_at' => now()]);
        LabPrint::factory()->create(['copies' => 4, 'expires_at' => now()]);

        // Nepal's 10 February starts at 18:15 UTC on 9 February.
        LabPrint::factory()->create(['redeemed_at' => '2026-02-09 18:14:59', 'price_rupees' => 500]);
        LabPrint::factory()->create(['redeemed_at' => '2026-02-09 18:15:00', 'price_rupees' => 137, 'discount_percent' => 10]);
        LabPrint::factory()->create(['redeemed_at' => now(), 'price_rupees' => 100, 'discount_percent' => 15]);
        LabPrint::factory()->create(['redeemed_at' => '2026-02-10 18:15:00', 'price_rupees' => 400]);

        $response = $this->get(route('lab-prints.desk', ['filter' => 'ready', 'q' => 'absent report']));

        $response->assertOk()->assertSee('No matching bookings in this list.')
            ->assertSeeTextInOrder(['Active bookings', '2', 'Copies to print', '3', 'Paid today', '2', 'Collected today', 'Rs. 208.30']);
    });

    test('marking a print ready and undoing it changes the student ticket without redeeming it', function (): void {
        $this->freezeSecond();
        $ticket = LabPrint::factory()->create();
        $this->withSession(['lab_print_id' => $ticket->id]);
        $desk = route('lab-prints.desk', ['q' => 'Database']);

        $this->from($desk)->post(route('lab-prints.ready', $ticket))->assertRedirect($desk)
            ->assertSessionHas('success', 'Print marked ready for pickup.');
        $this->assertDatabaseHas($ticket, ['ready_at' => now(), 'redeemed_at' => null, 'price_rupees' => null]);
        $this->get(route('lab-prints.ticket'))->assertOk()->assertSee(['Ready for pickup!', 'Save as image', $ticket->displayCode()]);

        $this->from($desk)->delete(route('lab-prints.undo-ready', $ticket))->assertRedirect($desk)
            ->assertSessionHas('success', 'Print moved back to the queue.');
        $this->assertDatabaseHas($ticket, ['ready_at' => null, 'redeemed_at' => null, 'price_rupees' => null]);
        $this->get(route('lab-prints.ticket'))->assertOk()->assertDontSee('Ready for pickup!');
    });

    test('stale queue actions cannot change ticket history', function (string $state, bool $undo): void {
        $this->freezeSecond();
        $alreadyReady = $state === 'stale' ? ! $undo : $undo;
        $ticket = LabPrint::factory()->create([
            'ready_at' => $alreadyReady ? now()->subMinute() : null,
            'expires_at' => $state === 'expired' ? now() : now()->addDay(),
            'redeemed_at' => $state === 'paid' ? now() : null,
            'price_rupees' => $state === 'paid' ? 200 : null,
        ]);

        $response = $undo
            ? $this->delete(route('lab-prints.undo-ready', $ticket))
            : $this->post(route('lab-prints.ready', $ticket));

        $response->assertRedirectToRoute('lab-prints.desk')
            ->assertSessionHasErrors(['booking' => 'This booking changed or expired. Check the updated list.']);
        $this->assertDatabaseHas($ticket, $ticket->only(['ready_at', 'redeemed_at', 'price_rupees']));
    })->with(['paid', 'expired', 'stale'])->with(['undo' => true, 'mark ready' => false]);

    test('search checks names and report titles within the selected status only', function (): void {
        $this->freezeSecond();
        LabPrint::factory()->create(['name' => 'Sam', 'report' => 'Math', 'ready_at' => now()]);
        LabPrint::factory()->create(['name' => 'Asha', 'report' => 'Sampling', 'ready_at' => now()]);
        LabPrint::factory()->create(['name' => 'Lee', 'report' => 'Physics', 'ready_at' => now()]);
        LabPrint::factory()->create(['name' => 'Sam', 'report' => 'Waiting']);
        LabPrint::factory()->create(['report' => 'Sample old', 'ready_at' => now(), 'expires_at' => now()]);
        $paid = LabPrint::factory()->create(['report' => 'Sample paid', 'ready_at' => now(), 'redeemed_at' => now(), 'price_rupees' => 200]);

        $this->get(route('lab-prints.desk', ['filter' => 'ready', 'q' => 'sam']))->assertOk()
            ->assertSee(['Math', 'Sampling', 'Undo'])->assertDontSee(['Waiting', 'Physics', 'Sample old', 'Sample paid']);
        $this->get(route('lab-prints.desk', ['filter' => 'expired']))->assertOk()
            ->assertSee('Sample old')->assertDontSee(['Sample paid', 'Waiting', 'Mark ready', 'Undo']);
        $this->get(route('lab-prints.desk', ['filter' => 'paid']))->assertOk()
            ->assertSee(['Sample paid', route('lab-prints.receipt', $paid), 'Rs. 180.00'])
            ->assertDontSee(['Waiting', 'Sample old', $paid->displayCode()]);
    });

    test('status links and page links preserve a numeric search', function (): void {
        LabPrint::factory()->count(11)->create(['report' => 'Lab 10', 'ready_at' => now()]);

        $this->get(route('lab-prints.desk', ['filter' => 'ready', 'q' => '0']))->assertOk()
            ->assertSee(route('lab-prints.desk', ['filter' => 'paid', 'q' => '0']))
            ->assertSee(route('lab-prints.desk', ['filter' => 'ready', 'q' => '0', 'page' => 2]));
    });

    test('invalid filters fall back to active orders and search input is escaped', function (): void {
        LabPrint::factory()->create(['report' => 'Visible order']);
        $this->get(route('lab-prints.desk', ['filter' => ['paid'], 'q' => ['Sam']]))
            ->assertOk()->assertSee('Visible order');
        $this->get(route('lab-prints.desk', ['filter' => 'unknown', 'q' => '<b>name</b>']))
            ->assertOk()->assertSee('<b>name</b>')->assertDontSeeHtml('<b>name</b>')->assertDontSee('Visible order');
    });

    test('only a paid booking has a private reprintable receipt', function (): void {
        $ticket = LabPrint::factory()->create(['report' => 'Science <b>lab</b>']);
        $receipt = route('lab-prints.receipt', $ticket);
        $this->get($receipt)->assertNotFound();

        $this->post(route('lab-prints.redeem'), ['code' => $ticket->code, 'name' => $ticket->name, 'price' => 137])
            ->assertRedirectToRoute('lab-prints.desk')->assertSessionHas('receipt_id', $ticket->id);
        $this->get(route('lab-prints.desk'))->assertOk()->assertSee(['View receipt', $receipt]);
        $this->travel(8)->days();
        $response = $this->get($receipt);

        $response->assertOk()->assertSee(['Lab print receipt', $ticket->report, 'Rs. 123.30', 'Save as image', 'Back to dashboard'])
            ->assertDontSeeHtml($ticket->report)->assertDontSee(['Copy code', 'Book another print']);
        expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    });
});
