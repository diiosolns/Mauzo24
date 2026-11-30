<?php

namespace App\Services\Rbac;

use App\Models\AccessRight;
use App\Models\BusinessMembership;
use App\Models\Rbac\Role;
use App\Models\User;

/**
 * Translates pre-RBAC access into granular permissions (config rbac.legacy_map):
 *
 *  - membership role 'Owner' (co-owner employee)  → Business Administrator template
 *  - access_rights row present                    → permissions per module level (0–3)
 *  - no access_rights row                         → every module permission at level 3
 *                                                    (Phase 1 behaviour: "no row = full access")
 * Administrative permissions (users/roles/subscriptions) are never derived from
 * module levels; legacy employees never had them.
 */
class LegacyPermissionMapper
{
    public function __construct(private PermissionCatalog $catalog) {}

    public function map(User $user, string $businessid): EffectivePermissions
    {
        $role = BusinessMembership::where('businessid', $businessid)->where('user_id', $user->id)->value('role') ?? $user->role;

        if ($role === 'Owner') {
            return new EffectivePermissions(EffectivePermissions::LEGACY,
                $this->catalog->expand(Role::BUSINESS, config('rbac.business_roles.business_admin.permissions')),
                [], [], 'Legacy co-owner (Owner role) → Business Administrator');
        }

        $row = AccessRight::where('businessid', $businessid)->where('userid', $user->id)->latest('id')->first();
        if (! $row) {
            return new EffectivePermissions(EffectivePermissions::LEGACY, $this->allModulePermissions(), [], [],
                'No access_rights row → full module access (pre-RBAC behaviour)');
        }

        $levels = [];
        $keys = [];
        foreach (config('rbac.legacy_map') as $module => $byLevel) {
            $level = max(0, min(3, (int) ($row->{$module} ?? 0)));
            $levels[$module] = $level;
            foreach ($byLevel as $min => $perms) {
                if ($level >= $min) {
                    array_push($keys, ...$perms);
                }
            }
        }

        return new EffectivePermissions(EffectivePermissions::LEGACY, array_values(array_unique($keys)), [], $levels,
            'access_rights levels');
    }

    /** @return array<int, string> */
    public function allModulePermissions(): array
    {
        $keys = [];
        foreach (config('rbac.legacy_map') as $byLevel) {
            foreach ($byLevel as $perms) {
                array_push($keys, ...$perms);
            }
        }

        return array_values(array_unique($keys));
    }

    /** @return array<string, int> module => level that grants the permission (for reports) */
    public function levelFor(string $permission): ?array
    {
        foreach (config('rbac.legacy_map') as $module => $byLevel) {
            foreach ($byLevel as $min => $perms) {
                if (in_array($permission, $perms, true)) {
                    return [$module => $min];
                }
            }
        }

        return null;
    }
}
