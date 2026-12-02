<?php

namespace App\Services\Auth;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Credential checks shared by the web sign-in form and the API (Phase 9).
 * Same lockout, suspended-account rule, legacy password upgrade, audit trail and
 * suspicious-activity alerts for both.
 */
class LoginGuard
{
    public const OK = 'ok';

    public const LOCKED = 'locked';

    public const INVALID = 'invalid';

    public const SUSPENDED = 'suspended';

    public function __construct(private LegacyPasswordService $passwords, private AuditLogger $audit) {}

    /** @return array{0: string, 1: User|null, 2: int} [result, user, seconds locked] */
    public function check(string $phone, string $password, ?string $ip, string $channel = 'web'): array
    {
        $phone = trim($phone);
        $key = Str::transliterate(Str::lower($phone).'|'.$ip);
        $max = (int) config('mauzo.login_max_attempts', 5);

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $seconds = RateLimiter::availableIn($key);
            $this->audit->log('auth.lockout', meta: ['phone' => $phone, 'seconds' => $seconds, 'channel' => $channel]);
            $this->reportSuspicious($phone, $ip, 'Repeated failed sign-in attempts; sign-in temporarily locked');

            return [self::LOCKED, null, $seconds];
        }

        // users.phone is not unique at the database level; match Auth::attempt (first row).
        $user = User::where('phone', $phone)->orderBy('id')->first();
        if (! $user || ! $this->passwords->check($user, $password)) {
            RateLimiter::hit($key, (int) config('mauzo.login_decay_seconds', 60));
            $this->audit->log('auth.login_failed', $user, meta: ['phone' => $phone, 'channel' => $channel], userId: $user?->id);

            return [self::INVALID, null, 0];
        }

        if (($user->status ?? 'Active') !== 'Active') {
            $this->audit->log('auth.login_blocked_suspended', $user, meta: ['channel' => $channel], userId: $user->id);

            return [self::SUSPENDED, $user, 0];
        }

        $recentFailures = AuditLog::where('event', 'auth.login_failed')->where('user_id', $user->id)->where('created_at', '>=', now()->subMinutes(30))->count();
        $knownIp = AuditLog::where('event', 'auth.login')->where('user_id', $user->id)->where('ip_address', $ip)->exists();
        $firstLogin = ! AuditLog::where('event', 'auth.login')->where('user_id', $user->id)->exists();

        RateLimiter::clear($key);
        if ($this->passwords->upgradeIfNeeded($user, $password)) {
            $this->audit->log('auth.password_rehashed', $user, userId: $user->id, businessid: $user->businessid);
        }
        if (! $firstLogin && ! $knownIp && $recentFailures >= 3) {
            $this->reportSuspicious($phone, $ip, "Signed in from a new IP after {$recentFailures} failed attempts", $user);
        }

        return [self::OK, $user, 0];
    }

    /** Record a successful sign-in (after the session or token exists). */
    public function recordLogin(User $user, ?string $ip, ?string $businessid, string $channel = 'web'): void
    {
        $this->audit->log('auth.login', $user, meta: $channel === 'web' ? [] : ['channel' => $channel], businessid: $businessid);
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $ip])->saveQuietly();
    }

    public function reportSuspicious(string $phone, ?string $ip, string $description, ?User $user = null): void
    {
        $user ??= User::where('phone', $phone)->orderBy('id')->first();
        $notifier = app(\App\Services\Notifications\Notifier::class);
        $notification = new \App\Notifications\SuspiciousAccountActivity($description, $ip, $user ? "{$user->name} ({$phone})" : $phone);

        $this->audit->log('security.suspicious_activity', $user, meta: ['description' => $description, 'phone' => $phone], userId: $user?->id);
        $notifier->toUser($user, $notification);
        $notifier->toPlatform('users.manage', $notification);
    }
}
