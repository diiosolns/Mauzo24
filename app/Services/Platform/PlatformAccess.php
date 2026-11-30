<?php

namespace App\Services\Platform;

use App\Models\Platform\PlatformUserRole;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Platform (SaaS-owner) roles and abilities. Completely separate from business
 * roles: holding a platform role grants NO access to any business's data.
 */
class PlatformAccess
{
    public const SUPER_ADMIN = 'super_admin';

    /** @var array<int, array<int, string>> */
    private array $cache = [];

    public function __construct(private AuditLogger $audit) {}

    /** @return array<int, string> */
    public function roles(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return $this->cache[$user->id] ??= array_values(array_unique(array_merge(
            PlatformUserRole::where('user_id', $user->id)->pluck('role')->all(),
            in_array($user->role, config('platform.legacy_admin_roles', []), true) ? [self::SUPER_ADMIN] : [],
        )));
    }

    public function isPlatformUser(?User $user): bool
    {
        return $user !== null && $this->roles($user) !== [] && ($user->status ?? 'Active') === 'Active';
    }

    public function isSuperAdmin(?User $user): bool
    {
        return in_array(self::SUPER_ADMIN, $this->roles($user), true);
    }

    /** @return array<int, string> */
    public function abilities(?User $user): array
    {
        $abilities = [];
        foreach ($this->roles($user) as $role) {
            $abilities = array_merge($abilities, config("platform.roles.$role.abilities", []));
        }

        return array_values(array_unique($abilities));
    }

    public function can(?User $user, string $ability): bool
    {
        if (! $this->isPlatformUser($user)) {
            return false;
        }
        $abilities = $this->abilities($user);

        return in_array('*', $abilities, true) || in_array($ability, $abilities, true);
    }

    /** All abilities defined across roles (for Gate registration). */
    public static function allAbilities(): array
    {
        $all = [];
        foreach (config('platform.roles', []) as $role) {
            $all = array_merge($all, $role['abilities']);
        }

        return array_values(array_diff(array_unique($all), ['*']));
    }

    /**
     * Grant a platform role.
     * Rules: roles.manage required; only a super_admin may grant super_admin.
     *
     * @throws AuthorizationException
     */
    public function grant(User $target, string $role, User $actor): void
    {
        if (! array_key_exists($role, config('platform.roles'))) {
            throw new \InvalidArgumentException('Unknown platform role.');
        }
        $this->assertCanManage($actor, $role);

        PlatformUserRole::firstOrCreate(['user_id' => $target->id, 'role' => $role], ['granted_by' => $actor->id]);
        $this->forget($target);
        $this->audit->log('platform.role_granted', $target, new: ['role' => $role], userId: $actor->id, businessid: '');
    }

    /** @throws AuthorizationException */
    public function revoke(User $target, string $role, User $actor): void
    {
        $this->assertCanManage($actor, $role);

        if ($role === self::SUPER_ADMIN && $this->superAdminCount() <= 1 && $this->isSuperAdmin($target)) {
            throw new AuthorizationException('The last platform owner cannot be removed.');
        }
        if ($role === self::SUPER_ADMIN && in_array($target->role, config('platform.legacy_admin_roles', []), true)) {
            throw new AuthorizationException('This account is a legacy administrator (users.role). Change it through a database migration with approval.');
        }

        PlatformUserRole::where('user_id', $target->id)->where('role', $role)->delete();
        $this->forget($target);
        $this->audit->log('platform.role_revoked', $target, ['role' => $role], userId: $actor->id, businessid: '');
    }

    public function superAdminCount(): int
    {
        $explicit = PlatformUserRole::where('role', self::SUPER_ADMIN)->pluck('user_id');
        $legacy = DB::table('users')->whereIn('role', config('platform.legacy_admin_roles', []))->pluck('id');

        return $explicit->merge($legacy)->unique()->count();
    }

    /** @throws AuthorizationException */
    private function assertCanManage(User $actor, string $role): void
    {
        if (! $this->can($actor, 'roles.manage')) {
            throw new AuthorizationException('You may not manage platform roles.');
        }
        if ($role === self::SUPER_ADMIN && ! $this->isSuperAdmin($actor)) {
            throw new AuthorizationException('Only the platform owner can assign or revoke the platform owner role.');
        }
    }

    public function forget(?User $user = null): void
    {
        $user ? (function () use ($user) { unset($this->cache[$user->id]); })() : $this->cache = [];
    }
}
