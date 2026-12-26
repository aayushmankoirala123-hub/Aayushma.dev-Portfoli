<?php

namespace App\Console\Commands;

use App\Models\LabPrint;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use SensitiveParameter;

#[Signature('lab-prints:backup {--stdin : Read the dashboard password from a private pipe}')]
#[Description('Save an encrypted copy of Laravel print orders for import in the dashboard')]
class ExportPickupBackup extends Command
{
    public function handle(): int
    {
        $password = $this->option('stdin')
            ? rtrim((string) fgets(STDIN), "\r\n")
            : $this->secret('Dashboard password', false);

        $master = is_string($password) && $password !== '' ? $this->openOwnerKey($password) : null;
        if ($master === null) {
            $this->error('Could not unlock the dashboard. No backup written.');

            return self::FAILURE;
        }

        $orders = LabPrint::query()->latest('id')->cursor()->map(fn (LabPrint $ticket): array => [
            'id' => $ticket->id,
            'code' => $ticket->code,
            'name' => $ticket->name,
            'report' => $ticket->report,
            'copies' => (int) $ticket->copies,
            'discount' => $ticket->discount_percent,
            'created' => $ticket->created_at->getTimestamp(),
            'expires' => $ticket->expires_at->getTimestamp(),
            'ready' => $ticket->ready_at?->getTimestamp(),
            'paid' => $ticket->redeemed_at?->getTimestamp(),
            'price' => $ticket->price_rupees,
        ]);

        $backup = $this->encryptOrders($orders->toJson(JSON_THROW_ON_ERROR), $master);
        if ($backup === null || strlen($backup) > 5 * 1024 * 1024) {
            $this->error('Could not create a dashboard backup within the 5 MB file limit.');

            return self::FAILURE;
        }

        $path = 'lab-prints/pickups-'.now()->format('Ymd-His-u').'.json';
        $disk = Storage::disk('local');
        if ($disk->exists($path) || ! $disk->put($path, $backup, 'private')) {
            $this->error('Could not write the private backup.');

            return self::FAILURE;
        }

        $this->info("Saved {$orders->count()} orders in {$path}.");

        return self::SUCCESS;
    }

    /**
     * Match the browser's owner key in pickup-log.js. AES-GCM authenticates the password.
     */
    private function openOwnerKey(#[SensitiveParameter] string $password): ?string
    {
        $lock = File::json(resource_path('js/owner-lock.json'));
        $salt = base64_decode($lock['salt'], true);
        $iv = base64_decode($lock['iv'], true);
        $data = base64_decode($lock['data'], true);
        if (strlen((string) $salt) !== 16 || strlen((string) $iv) !== 12 || strlen((string) $data) !== 48) {
            return null;
        }

        $credentials = config('lab_prints.owner_username')."\0".$password;
        $key = hash_pbkdf2('sha256', $credentials, $salt, 600000, 32, true);
        $master = openssl_decrypt(substr($data, 0, -16), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, substr($data, -16));

        return $master === false ? null : $master;
    }

    /**
     * Web Crypto expects the authentication tag attached to the end of the encrypted data.
     */
    private function encryptOrders(#[SensitiveParameter] string $orders, #[SensitiveParameter] string $master): ?string
    {
        $salt = random_bytes(16);
        $iv = random_bytes(12);
        $key = hash_pbkdf2('sha256', base64_encode($master), $salt, 600000, 32, true);
        $data = openssl_encrypt($orders, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($data === false) {
            return null;
        }

        return json_encode([
            'version' => 2,
            'salt' => base64_encode($salt),
            'iv' => base64_encode($iv),
            'data' => base64_encode($data.$tag),
        ], JSON_THROW_ON_ERROR);
    }
}
