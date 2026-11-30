<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Laravel 11 refuses to verify non-bcrypt hashes (hashing.bcrypt.verify = true)
 * and throws a RuntimeException, turning a login into a 500 error. Older
 * Mauzo deployments may contain md5/sha1 digests. This service verifies those
 * digests (never plain text) and upgrades them to bcrypt on successful login.
 */
class LegacyPasswordService
{
    public function isModernHash(string $hash): bool
    {
        $algo = password_get_info($hash)['algoName'] ?? 'unknown';

        return in_array($algo, ['bcrypt', 'argon2i', 'argon2id'], true);
    }

    public function check(User $user, string $plain): bool
    {
        $hash = (string) $user->getAuthPassword();
        if ($hash === '') {
            return false;
        }

        if ($this->isModernHash($hash)) {
            return Hash::check($plain, $hash);
        }

        foreach (config('mauzo.legacy_password_algorithms', []) as $algo) {
            $algo = strtolower(trim($algo));
            if (! in_array($algo, ['md5', 'sha1', 'sha256'], true)) {
                continue;
            }
            if (hash_equals(strtolower($hash), hash($algo, $plain))) {
                return true;
            }
        }

        return false;
    }

    /** Re-hash with the current algorithm. Returns true if the stored hash changed. */
    public function upgradeIfNeeded(User $user, string $plain): bool
    {
        $hash = (string) $user->getAuthPassword();
        if ($this->isModernHash($hash) && ! Hash::needsRehash($hash)) {
            return false;
        }

        $user->forceFill(['password' => Hash::make($plain)])->save();

        return true;
    }
}
