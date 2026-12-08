<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Random\Randomizer;

/**
 * A test session travels in an encrypted token instead of being stored, so results never reach the database.
 */
final class SessionToken
{
    /**
     * @param  array<string, mixed>  $session
     */
    public static function encrypt(array $session): string
    {
        return Crypt::encryptString(json_encode($session));
    }

    /**
     * The session inside the token, or null when the token was tampered with or holds no session.
     *
     * @return array<string, mixed>|null
     */
    public static function decrypt(string $token): ?array
    {
        try {
            $session = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            return null;
        }

        return is_array($session) ? $session : null;
    }

    /**
     * Same token, same ID, so a result page that is sent again is not recorded twice in the browser history.
     */
    public static function attemptId(string $token): string
    {
        return hash('xxh128', $token);
    }

    public static function newSeed(): int
    {
        return (new Randomizer)->getInt(1, PHP_INT_MAX);
    }
}
