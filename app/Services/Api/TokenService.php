<?php

namespace App\Services\Api;

use App\Models\Api\ApiDevice;
use App\Models\Api\PersonalAccessToken;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Phase 9 — token lifecycle for the REST API.
 *
 *  - issue():   one token per sign-in, bound to the device (X-Device-Id / device_id), expiring after
 *               config('api.token_ttl_days'); a re-login from the same device replaces its old tokens;
 *               beyond config('api.max_tokens_per_user') the oldest tokens are revoked.
 *  - rotate():  refresh = new token for the same device and business, old token revoked.
 *  - revoke*(): single token, a whole device, or everything (password change / reset, suspension).
 */
class TokenService
{
    public function __construct(private AuditLogger $audit) {}

    /** @return array{0: string, 1: PersonalAccessToken, 2: ApiDevice|null} */
    public function issue(User $user, array $device, ?string $businessid = null): array
    {
        return DB::transaction(function () use ($user, $device, $businessid) {
            $dev = null;
            if (! empty($device['device_id'])) {
                $dev = ApiDevice::firstOrNew(['user_id' => $user->id, 'device_uid' => (string) $device['device_id']]);
                $dev->fill([
                    'name' => $device['device_name'] ?? $dev->name,
                    'platform' => $device['platform'] ?? $dev->platform,
                    'app_version' => $device['app_version'] ?? $dev->app_version,
                    'os_version' => $device['os_version'] ?? $dev->os_version,
                    'last_ip' => request()->ip(),
                    'last_seen_at' => now(),
                    'revoked_at' => null,
                ])->save();
                // One live token per device: signing in again on the same device replaces it.
                PersonalAccessToken::where('tokenable_type', $user->getMorphClass())->where('tokenable_id', $user->id)->where('device_id', $dev->id)->delete();
            }

            $new = $user->createToken(
                substr($device['device_name'] ?? ($dev?->name ?: 'API client'), 0, 100),
                ['*'],
                now()->addDays(max(1, (int) config('api.token_ttl_days', 30)))
            );
            /** @var PersonalAccessToken $token */
            $token = $new->accessToken;
            $token->forceFill(['device_id' => $dev?->id, 'businessid' => $businessid, 'last_used_ip' => request()->ip()])->save();

            $this->enforceLimit($user);

            return [$new->plainTextToken, $token, $dev];
        });
    }

    /** @return array{0: string, 1: PersonalAccessToken} */
    public function rotate(User $user, PersonalAccessToken $old): array
    {
        return DB::transaction(function () use ($user, $old) {
            $new = $user->createToken($old->name, $old->abilities ?? ['*'], now()->addDays(max(1, (int) config('api.token_ttl_days', 30))));
            $token = $new->accessToken;
            $token->forceFill(['device_id' => $old->device_id, 'businessid' => $old->businessid, 'last_used_ip' => request()->ip()])->save();
            $old->delete();
            $this->audit->log('api.token_refreshed', $user, meta: ['old_token' => $old->id, 'new_token' => $token->id], userId: $user->id);

            return [$new->plainTextToken, $token];
        });
    }

    public function revokeDevice(User $user, ApiDevice $device, string $reason): int
    {
        $n = PersonalAccessToken::where('tokenable_type', $user->getMorphClass())->where('tokenable_id', $user->id)->where('device_id', $device->id)->delete();
        $device->forceFill(['revoked_at' => now()])->save();
        $this->audit->log('api.device_revoked', $user, meta: ['device' => $device->id, 'name' => $device->name, 'reason' => $reason, 'tokens' => $n], userId: $user->id);

        return $n;
    }

    public function revokeAll(User $user, string $reason, ?int $exceptTokenId = null): int
    {
        $q = PersonalAccessToken::where('tokenable_type', $user->getMorphClass())->where('tokenable_id', $user->id);
        if ($exceptTokenId) {
            $q->where('id', '!=', $exceptTokenId);
        }
        $n = $q->delete();
        $this->audit->log('api.tokens_revoked', $user, meta: ['reason' => $reason, 'tokens' => $n], userId: $user->id);

        return $n;
    }

    /** Nightly: expired and idle tokens; old idempotency records and tombstones. */
    public function prune(): array
    {
        $tokens = PersonalAccessToken::where(fn ($q) => $q->where('expires_at', '<', now())
            ->orWhere(fn ($w) => $w->whereNotNull('last_used_at')->where('last_used_at', '<', now()->subDays((int) config('api.token_idle_days', 60))))
            ->orWhere(fn ($w) => $w->whereNull('last_used_at')->where('created_at', '<', now()->subDays((int) config('api.token_idle_days', 60)))))->delete();
        $idem = DB::table('api_idempotency_records')->where('expires_at', '<', now())->delete();
        $tomb = DB::table('sync_tombstones')->where('deleted_at', '<', now()->subDays((int) config('api.tombstone_days', 90)))->delete();

        return ['tokens' => $tokens, 'idempotency_records' => $idem, 'tombstones' => $tomb];
    }

    private function enforceLimit(User $user): void
    {
        $max = max(1, (int) config('api.max_tokens_per_user', 10));
        $ids = PersonalAccessToken::where('tokenable_type', $user->getMorphClass())->where('tokenable_id', $user->id)
            ->orderByDesc('id')->pluck('id');
        if ($ids->count() > $max) {
            PersonalAccessToken::whereIn('id', $ids->slice($max)->all())->delete();
        }
    }
}
