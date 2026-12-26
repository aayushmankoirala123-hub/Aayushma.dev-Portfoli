<?php

use App\Models\LabPrint;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

test('the export fails closed if the dashboard password is incorrect', function (): void {
    $disk = Storage::fake('local');
    $this->artisan('lab-prints:backup')
        ->expectsQuestion('Dashboard password', 'incorrect-test-password')
        ->doesntExpectOutputToContain('incorrect-test-password')
        ->assertFailed();

    expect($disk->allFiles())->toBeEmpty();
});

test('a private dashboard backup preserves orders and payments without login or request secrets', function (): void {
    $disk = Storage::fake('local');
    $ticket = LabPrint::factory()->create([
        'price_rupees' => 137,
        'redeemed_at' => now(),
        'ready_at' => now()->subMinute(),
    ]);

    $password = 'example-dashboard-password';
    $master = random_bytes(32);
    $salt = random_bytes(16);
    $iv = random_bytes(12);
    $key = hash_pbkdf2('sha256', config('lab_prints.owner_username')."\0".$password, $salt, 600000, 32, true);
    $sealed = openssl_encrypt($master, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    File::partialMock()->shouldReceive('json')->with(resource_path('js/owner-lock.json'))->once()->andReturn([
        'salt' => base64_encode($salt),
        'iv' => base64_encode($iv),
        'data' => base64_encode($sealed.$tag),
    ]);

    $this->artisan('lab-prints:backup')
        ->expectsQuestion('Dashboard password', $password)
        ->doesntExpectOutputToContain($password)
        ->doesntExpectOutputToContain($ticket->code)
        ->assertSuccessful();

    $files = $disk->allFiles('lab-prints');
    expect($files)->toHaveCount(1);
    $json = $disk->get($files[0]);
    expect($json)->not->toContain($password, $ticket->code, $ticket->report, $ticket->request_key);
    $this->get('/storage/'.$files[0])->assertForbidden()->assertDontSee($json, false);
    $backup = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    expect($backup['version'])->toBe(2);
    $data = base64_decode($backup['data']);
    $key = hash_pbkdf2('sha256', base64_encode($master), base64_decode($backup['salt']), 600000, 32, true);
    $plain = openssl_decrypt(substr($data, 0, -16), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, base64_decode($backup['iv']), substr($data, -16));
    $export = json_decode($plain, true, flags: JSON_THROW_ON_ERROR);

    expect($export)->toHaveCount(1);
    expect($export[0])->toMatchArray([
        'code' => $ticket->code,
        'report' => $ticket->report,
        'paid' => $ticket->redeemed_at->getTimestamp(),
        'ready' => $ticket->ready_at->getTimestamp(),
        'price' => 137,
        'discount' => $ticket->discount_percent,
    ])->not->toHaveKey('request_key');
    $this->assertDatabaseHas('lab_prints', ['id' => $ticket->id, 'price_rupees' => 137]);
});
