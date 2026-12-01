<?php

namespace App\Services\Platform;

use App\Models\Platform\AccessResetToken;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class UserAdministration
{
    public const RESET_TTL_MINUTES = 60;

    public function __construct(private PlatformAccess $access, private AuditLogger $audit) {}

    public function suspend(User $target, string $reason, User $actor): void
    {
        if ($target->id === $actor->id) {
            throw new RuntimeException(__('You cannot suspend your own account.'));
        }
        if ($this->access->isSuperAdmin($target) && ! $this->access->isSuperAdmin($actor)) {
            throw new RuntimeException(__('Only the platform owner can suspend a platform owner.'));
        }
        if ($this->access->isSuperAdmin($target) && $this->access->superAdminCount() <= 1) {
            throw new RuntimeException(__('The last platform owner cannot be suspended.'));
        }

        $target->forceFill(['status' => 'Suspended', 'suspended_at' => now(), 'suspension_reason' => $reason, 'remember_token' => null])->save();
        $this->endSessions($target);
        $this->audit->log('platform.user_suspended', $target, ['status' => 'Active'], ['status' => 'Suspended'], ['reason' => $reason], businessid: '', userId: $actor->id);
    }

    public function reactivate(User $target, User $actor): void
    {
        $target->forceFill(['status' => 'Active', 'suspended_at' => null, 'suspension_reason' => null])->save();
        $this->audit->log('platform.user_reactivated', $target, ['status' => 'Suspended'], ['status' => 'Active'], businessid: '', userId: $actor->id);
    }

    /**
     * Secure access reset: a single-use, 60-minute link. Only the SHA-256 hash
     * is stored; the plain token is shown once to the administrator, who passes
     * it to the verified account holder (most users have no e-mail address).
     */
    public function issueAccessReset(User $target, User $actor): string
    {
        if ($this->access->isSuperAdmin($target) && ! $this->access->isSuperAdmin($actor)) {
            throw new RuntimeException(__('Only the platform owner can reset a platform owner\'s access.'));
        }

        $plain = Str::random(48);
        AccessResetToken::where('user_id', $target->id)->whereNull('used_at')->update(['used_at' => now()]);
        AccessResetToken::create([
            'user_id' => $target->id,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addMinutes(self::RESET_TTL_MINUTES),
            'created_by' => $actor->id,
        ]);
        $this->audit->log('platform.access_reset_issued', $target, businessid: '', userId: $actor->id);

        return route('access-reset.show', $plain);
    }

    public function findUsableToken(string $plain): ?AccessResetToken
    {
        $token = AccessResetToken::where('token_hash', hash('sha256', $plain))->first();

        return $token && $token->isUsable() ? $token : null;
    }

    public function consumeAccessReset(AccessResetToken $token, string $newPassword): User
    {
        $user = $token->user;
        DB::transaction(function () use ($token, $user, $newPassword) {
            $token->update(['used_at' => now()]);
            $user->forceFill(['password' => Hash::make($newPassword), 'remember_token' => null])->save();
        });
        $this->endSessions($user);
        $this->audit->log('auth.access_reset_completed', $user, userId: $user->id);

        return $user;
    }

    /** Remove stored sessions (database session driver) so the change takes effect immediately. */
    private function endSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
