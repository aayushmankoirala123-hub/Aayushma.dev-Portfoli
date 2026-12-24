<?php

namespace App\Console\Commands;

use App\Support\PrintOwner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('lab-prints:password')]
#[Description('Set or change the private print desk password and sign out existing sessions')]
class SetPrintPassword extends Command
{
    public function handle(PrintOwner $owner): int
    {
        $password = $this->secret('New print desk password', false);

        if (! is_string($password) || ! $owner->acceptsPassword($password)) {
            $this->error('Use at least 12 characters and no more than 72 bytes.');

            return self::FAILURE;
        }

        if ($password !== $this->secret('Confirm print desk password', false)) {
            $this->error('The passwords did not match.');

            return self::FAILURE;
        }

        if (! $owner->setPassword($password)) {
            $this->error('Could not save the password. Check private storage permissions.');

            return self::FAILURE;
        }

        $this->info('Print desk password saved. Sign in again on each device.');

        return self::SUCCESS;
    }
}
