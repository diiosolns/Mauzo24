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

    /** @var array<int, array<int, string>> */
    private array $abilityCache = [];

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

    /**
     * Phase 3: abilities come from the RBAC tables (system platform roles are
     * synced from config; custom platform roles are editable). Disabled roles
     * grant nothing. Falls back to config/platform.php before the Phase 3
     * migration has run.
     *
     * @return array<int, string>
     */
    public function abilities(?User $user): array
    {
        $roles = $this->roles($user);
        if (! $roles) {
            return [];
        }

        if (! \Illuminate\Support\Facades\Schema::hasTable('permission_role')) {
            $abilities = [];
            foreach ($roles as $role) {
                $abilities = array_merge($abilities, config("platform.roles.$role.abilities", []));
            }

            return array_values(array_unique($abilities));
        }

        return $this->abilityCache[$user->id] ??= \App\Models\Rbac\Permission::query()
            ->where('scope', 'platform')
            ->whereIn('id', \Illuminate\Support\Facades\DB::table('permission_role')
                ->join('roles', 'roles.id', '=', 'permission_role.role_id')
                ->where('roles.scope', 'platform')->where('roles.is_active', true)->whereIn('roles.key', $roles)
                ->select('permission_role.permission_id'))
            ->pluck('key')->unique()->values()->all();
    }

    public function can(?User $user, string $ability): bool
    {
        if (! $this->isPlatformUser($user)) {
            return false;
        }
        if ($this->isSuperAdmin($user)) {
            return true; // platform owner: every platform ability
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
        foreach (config('rbac.platform_permissions', []) as $perms) {
            $all = array_merge($all, array_keys($perms));
        }

        return array_values(array_diff(array_unique($all), ['*']));
    }

    /** Role key → display name (system + custom platform roles). */
    public function roleLabel(string $key): string
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('roles')) {
            $name = \App\Models\Rbac\Role::where('scope', 'platform')->whereNull('businessid')->where('key', $key)->value('name');
            if ($name) {
                return $name;
            }
        }

        return config("platform.roles.$key.label", $key);
    }

    /**
     * Grant a platform role.
     * Rules: roles.manage required; only a super_admin may grant super_admin.
     *
     * @throws AuthorizationException
     */
    public function grant(User $target, string $role, User $actor): void
    {
        $roleModel = \App\Models\Rbac\Role::where('scope', 'platform')->whereNull('businessid')->where('key', $role)->first();
        if (! $roleModel && ! array_key_exists($role, config('platform.roles'))) {
            throw new \InvalidArgumentException(__('Unknown platform role.'));
        }
        $this->assertCanManage($actor, $role);
        if ($target->id === $actor->id) {
            throw new AuthorizationException('You cannot change your own platform roles.');
        }
        if ($roleModel && ! $roleModel->is_active) {
            throw new AuthorizationException('Disabled roles cannot be assigned.');
        }
        // Subset rule: never hand out abilities you do not hold yourself.
        if ($roleModel && ! $this->isSuperAdmin($actor)) {
            $beyond = array_diff($roleModel->permissionKeys(), $this->abilities($actor));
            if ($beyond) {
                $this->audit->log('authz.escalation_blocked', $target, meta: ['role' => $role, 'permissions' => array_values($beyond)], businessid: '', userId: $actor->id);
                throw new AuthorizationException('You cannot assign a role with abilities you do not hold yourself.');
            }
        }

        PlatformUserRole::firstOrCreate(['user_id' => $target->id, 'role' => $role], ['granted_by' => $actor->id]);
        $this->forget($target);
        $this->audit->log('platform.role_granted', $target, new: ['role' => $role], userId: $actor->id, businessid: '');
        $this->history($actor, $target, 'assigned', "Granted platform role \"{$this->roleLabel($role)}\" to {$target->name}", null, ['role' => $role]);
    }

    /** @throws AuthorizationException */
    public function revoke(User $target, string $role, User $actor): void
    {
        $this->assertCanManage($actor, $role);
        if ($target->id === $actor->id) {
            throw new AuthorizationException('You cannot change your own platform roles.');
        }

        if ($role === self::SUPER_ADMIN && $this->superAdminCount() <= 1 && $this->isSuperAdmin($target)) {
            throw new AuthorizationException('The last platform owner cannot be removed.');
        }
        if ($role === self::SUPER_ADMIN && in_array($target->role, config('platform.legacy_admin_roles', []), true)) {
            throw new AuthorizationException('This account is a legacy administrator (users.role). Change it through a database migration with approval.');
        }

        PlatformUserRole::where('user_id', $target->id)->where('role', $role)->delete();
        $this->forget($target);
        $this->audit->log('platform.role_revoked', $target, ['role' => $role], userId: $actor->id, businessid: '');
        $this->history($actor, $target, 'revoked', "Revoked platform role \"{$this->roleLabel($role)}\" from {$target->name}", ['role' => $role], null);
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
        if ($user) {
            unset($this->cache[$user->id], $this->abilityCache[$user->id]);
        } else {
            $this->cache = [];
            $this->abilityCache = [];
        }
    }

    private function history(User $actor, User $target, string $action, string $summary, ?array $before, ?array $after): void
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('permission_changes')) {
            \App\Models\Rbac\PermissionChange::create([
                'scope' => 'platform', 'businessid' => null, 'actor_id' => $actor->id, 'subject_type' => 'user',
                'subject_id' => $target->id, 'action' => $action, 'summary' => $summary, 'before' => $before, 'after' => $after,
            ]);
        }
    }
}
