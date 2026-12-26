<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

test('the owner command stores only a password hash in private storage', function (): void {
    $disk = Storage::fake('local');

    $this->artisan('lab-prints:password')
        ->expectsQuestion('New print desk password', 'a-test-password')
        ->expectsQuestion('Confirm print desk password', 'a-test-password')
        ->doesntExpectOutputToContain('a-test-password')
        ->assertSuccessful();

    $hash = $disk->get('lab-prints/owner.hash');
    expect(Hash::check('a-test-password', $hash))->toBeTrue();
    expect($disk->allFiles())->toBe(['lab-prints/owner.hash']);
});

test('the password file cannot be downloaded from the public storage URL', function (): void {
    $hash = Hash::make('a-test-password');
    Storage::fake('local')->put('lab-prints/owner.hash', $hash);

    $this->get('/storage/lab-prints/owner.hash')
        ->assertForbidden()
        ->assertDontSee($hash, false);
});

test('an invalid password cannot configure the desk', function (string $password): void {
    $disk = Storage::fake('local');

    $this->artisan('lab-prints:password')
        ->expectsQuestion('New print desk password', $password)
        ->expectsOutput('Use at least 12 characters and no more than 72 bytes.')
        ->assertFailed();

    $disk->assertMissing('lab-prints/owner.hash');
})->with([
    'eleven characters' => 'shortphrase',
    'would be truncated by bcrypt' => str_repeat('a', 73),
]);

test('a mismatched confirmation leaves the existing password intact', function (): void {
    $disk = Storage::fake('local');
    $previousHash = Hash::make('original-test-password');
    $disk->put('lab-prints/owner.hash', $previousHash);

    $this->artisan('lab-prints:password')
        ->expectsQuestion('New print desk password', 'another-test-password')
        ->expectsQuestion('Confirm print desk password', 'a-different-password')
        ->expectsOutput('The passwords did not match.')
        ->assertFailed();

    expect($disk->get('lab-prints/owner.hash'))->toBe($previousHash);
});

test('the desk stays locked and gives the same sign-in error on failure', function (string $configuration, mixed $password): void {
    $disk = Storage::fake('local');

    if ($configuration !== 'missing') {
        $disk->put('lab-prints/owner.hash', $configuration === 'broken' ? 'damaged' : Hash::make('a-test-password'));
    }

    $this->post(route('lab-prints.login.store'), ['username' => config('lab_prints.owner_username'), 'password' => $password])
        ->assertRedirectToRoute('lab-prints.login')
        ->assertSessionHasErrors(['password' => 'Could not sign in. Check your username and password.'])
        ->assertSessionMissing('_old_input.password');

    $this->get(route('lab-prints.desk'))->assertRedirectToRoute('lab-prints.login');
})->with([
    'not configured' => ['missing', 'a-test-password'],
    'damaged password file' => ['broken', 'a-test-password'],
    'incorrect password' => ['ready', 'some-other-password'],
    'malformed password' => ['ready', ['a-test-password']],
    'no password' => ['ready', null],
]);

test('a valid password alone cannot unlock the dashboard', function (mixed $username): void {
    Storage::fake('local')->put('lab-prints/owner.hash', Hash::make('a-test-password'));

    $this->post(route('lab-prints.login.store'), ['username' => $username, 'password' => 'a-test-password'])
        ->assertSessionHasErrors(['password' => 'Could not sign in. Check your username and password.']);

    $this->get(route('lab-prints.desk'))->assertRedirectToRoute('lab-prints.login');
})->with(['missing' => [null], 'incorrect' => ['another-user'], 'malformed' => [['another-user']]]);

test('signing in redirects the owner to the desk until they sign out', function (): void {
    Storage::fake('local')->put('lab-prints/owner.hash', Hash::make('a-test-password'));

    $this->get('/dashboard')->assertOk()->assertViewIs('lab-prints.login')
        ->assertSee('autocomplete="username"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('noindex,nofollow');
    $this->get(route('lab-prints.login'))->assertOk()->assertViewIs('lab-prints.login');
    $this->post(route('lab-prints.login.store'), ['username' => config('lab_prints.owner_username'), 'password' => 'a-test-password'])
        ->assertRedirectToRoute('lab-prints.desk');
    $this->get(route('lab-prints.login'))->assertRedirectToRoute('lab-prints.desk');
    $this->get(route('dashboard'))->assertRedirectToRoute('lab-prints.desk');

    $this->post(route('lab-prints.logout'))->assertRedirectToRoute('lab-prints.login');
    $this->get(route('lab-prints.desk'))->assertRedirectToRoute('lab-prints.login');
});

test('the sixth sign-in attempt from an address within a minute is rate limited', function (): void {
    Storage::fake('local')->put('lab-prints/owner.hash', Hash::make('a-test-password'));

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('lab-prints.login.store'), ['username' => config('lab_prints.owner_username'), 'password' => 'wrong-test-password'])
            ->assertRedirectToRoute('lab-prints.login');
    }

    $this->post(route('lab-prints.login.store'), ['username' => config('lab_prints.owner_username'), 'password' => 'a-test-password'])
        ->assertTooManyRequests();
    $this->get(route('lab-prints.desk'))->assertRedirectToRoute('lab-prints.login');
});

test('changing the password signs out an existing owner session and disables the old password', function (): void {
    Storage::fake('local')->put('lab-prints/owner.hash', Hash::make('a-test-password'));
    $this->post(route('lab-prints.login.store'), ['username' => config('lab_prints.owner_username'), 'password' => 'a-test-password'])
        ->assertRedirectToRoute('lab-prints.desk');

    $this->artisan('lab-prints:password')
        ->expectsQuestion('New print desk password', 'rotated-test-password')
        ->expectsQuestion('Confirm print desk password', 'rotated-test-password')
        ->assertSuccessful();

    $this->get(route('lab-prints.desk'))->assertRedirectToRoute('lab-prints.login');
    $this->post(route('lab-prints.login.store'), ['username' => config('lab_prints.owner_username'), 'password' => 'a-test-password'])
        ->assertRedirectToRoute('lab-prints.login');
    $this->post(route('lab-prints.login.store'), ['username' => config('lab_prints.owner_username'), 'password' => 'rotated-test-password'])
        ->assertRedirectToRoute('lab-prints.desk');
});
