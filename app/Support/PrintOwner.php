<?php

namespace App\Support;

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use SensitiveParameter;

class PrintOwner
{
    private const PASSWORD_FILE = 'lab-prints/owner.hash';

    private const SESSION_KEY = 'lab_print_owner';

    /**
     * The default bcrypt driver only uses the first 72 bytes.
     */
    public function acceptsPassword(#[SensitiveParameter] string $password): bool
    {
        return strlen($password) <= 72 && mb_strlen($password) >= 12 && ! str_contains($password, "\0");
    }

    public function setPassword(#[SensitiveParameter] string $password): bool
    {
        return $this->acceptsPassword($password)
            && Storage::disk('local')->put(self::PASSWORD_FILE, Hash::make($password), 'private');
    }

    public function attempt(Session $session, string $username, #[SensitiveParameter] string $password): bool
    {
        $hash = Storage::disk('local')->get(self::PASSWORD_FILE);

        if (! $hash || ! $this->acceptsPassword($password)) {
            return false;
        }

        try {
            if (! Hash::check($password, $hash) || strtolower(trim($username)) !== config('lab_prints.owner_username')) {
                return false;
            }
        } catch (RuntimeException) {
            // A damaged file or incompatible hash must keep the desk locked.
            return false;
        }

        $session->regenerate(true);
        $session->put(self::SESSION_KEY, hash('sha256', $hash));

        return true;
    }

    /**
     * A password change signs out every device without keeping the hash in the session.
     */
    public function authenticated(Session $session): bool
    {
        $fingerprint = $session->get(self::SESSION_KEY);

        if (! is_string($fingerprint)) {
            return false;
        }

        $hash = Storage::disk('local')->get(self::PASSWORD_FILE);

        if (! $hash || ! hash_equals(hash('sha256', $hash), $fingerprint)) {
            $session->forget(self::SESSION_KEY);

            return false;
        }

        return true;
    }
}
