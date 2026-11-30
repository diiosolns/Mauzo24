<?php

namespace App\Services\Rbac;

use App\Models\Rbac\Permission;
use App\Models\Rbac\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Syncs config/rbac.php into the database (idempotent):
 *  - creates/updates permission rows (labels, modules, order)
 *  - creates system roles and (re)sets THEIR permissions to the catalog
 * Custom roles and assignments are never touched.
 */
class PermissionCatalog
{
    /** @return array<string, array<string, string>> module => [key => label] */
    public function businessModules(): array
    {
        return config('rbac.business_permissions');
    }

    /** @return array<string, array<string, string>> */
    public function platformModules(): array
    {
        return config('rbac.platform_permissions');
    }

    /** @return array<int, string> */
    public function keys(string $scope): array
    {
        $modules = $scope === Role::PLATFORM ? $this->platformModules() : $this->businessModules();

        return array_merge(...array_map('array_keys', array_values($modules)));
    }

    /**
     * Expand patterns: '*' (all), 'sales.*' (prefix), '*.view' (suffix), exact keys.
     *
     * @return array<int, string>
     */
    public function expand(string $scope, array $patterns): array
    {
        $all = $this->keys($scope);
        $out = [];
        foreach ($patterns as $p) {
            foreach ($all as $key) {
                if ($p === '*' || $p === $key
                    || (str_ends_with($p, '.*') && str_starts_with($key, substr($p, 0, -1)))
                    || (str_starts_with($p, '*.') && str_ends_with($key, substr($p, 1)))) {
                    $out[$key] = true;
                }
            }
        }

        return array_keys($out);
    }

    public function sync(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        DB::transaction(function () {
            foreach ([Role::BUSINESS => $this->businessModules(), Role::PLATFORM => $this->platformModules()] as $scope => $modules) {
                $order = 0;
                foreach ($modules as $module => $perms) {
                    foreach ($perms as $key => $label) {
                        Permission::updateOrCreate(['scope' => $scope, 'key' => $key], ['module' => $module, 'label' => $label, 'sort_order' => $order++]);
                    }
                }
            }

            foreach (config('rbac.business_roles') as $key => $def) {
                $this->syncSystemRole(Role::BUSINESS, $key, $def, $this->expand(Role::BUSINESS, $def['permissions']));
            }
            foreach (config('rbac.platform_roles') as $key => $def) {
                $perms = is_string($def['permissions']) && str_starts_with($def['permissions'], 'config:')
                    ? config('platform.roles.'.substr($def['permissions'], 7).'.abilities', [])
                    : $def['permissions'];
                $this->syncSystemRole(Role::PLATFORM, $key, $def, $this->expand(Role::PLATFORM, $perms));
            }
        });
    }

    private function syncSystemRole(string $scope, string $key, array $def, array $permissionKeys): void
    {
        $role = Role::whereNull('businessid')->firstOrNew(['scope' => $scope, 'key' => $key]);
        $role->fill(['name' => $def['name'], 'description' => $def['description'], 'is_system' => true]);
        if (! $role->exists) {
            $role->is_active = true;
        }
        $role->save();
        $role->permissions()->sync(Permission::where('scope', $scope)->whereIn('key', $permissionKeys)->pluck('id'));
    }
}
