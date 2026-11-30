<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Rbac\BusinessRoleAssignment;
use App\Models\Rbac\Permission;
use App\Models\Rbac\Role;
use App\Models\User;
use App\Services\Rbac\LegacyPermissionMapper;
use App\Services\Rbac\RoleManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * OPTIONAL one-way conversion: gives every legacy employee (no RBAC role yet)
 * an explicit custom role holding exactly the permissions their legacy access
 * maps to. Afterwards those permissions are ENFORCED (no audit-mode leniency)
 * and owners can edit them in the UI. Identical permission sets in a business
 * share one role. Legacy tables are not modified. Use --dry-run first.
 */
class ConvertLegacyAccess extends Command
{
    protected $signature = 'mauzo:rbac-convert-legacy {--business= : Only this businessid} {--dry-run}';

    protected $description = 'Convert legacy access_rights / positions into explicit RBAC roles (optional)';

    public function handle(LegacyPermissionMapper $mapper, RoleManager $roles): int
    {
        $businesses = Business::query()->when($this->option('business'), fn ($q, $b) => $q->where('businessid', $b))->get();
        $rows = [];

        foreach ($businesses as $business) {
            $bid = $business->businessid;
            $memberIds = BusinessMembership::where('businessid', $bid)->where('status', 'Active')->pluck('user_id')
                ->reject(fn ($id) => (int) $id === (int) $business->userid)
                ->reject(fn ($id) => app(\App\Services\Rbac\BusinessAuthorizer::class)->isManaged((int) $id, $bid));

            $bySet = [];
            foreach (User::whereIn('id', $memberIds)->get() as $user) {
                $keys = $mapper->map($user, $bid)->keys;
                sort($keys);
                $bySet[implode(',', $keys)][] = $user;
            }

            $n = 0;
            foreach ($bySet as $signature => $users) {
                $n++;
                $keys = $signature === '' ? [] : explode(',', $signature);
                $rows[] = [$bid, "Legacy access {$n}", count($keys), implode(', ', array_map(fn ($u) => $u->name, $users))];
                if ($this->option('dry-run')) {
                    continue;
                }
                DB::transaction(function () use ($bid, $n, $keys, $users, $roles) {
                    $role = Role::create([
                        'scope' => Role::BUSINESS, 'businessid' => $bid, 'key' => 'legacy_access_'.$n.'_'.substr(md5(implode(',', $keys)), 0, 6),
                        'name' => "Legacy access {$n}", 'description' => 'Converted from pre-RBAC access rights. Rename or edit as needed.',
                        'is_system' => false, 'is_active' => true,
                    ]);
                    $role->permissions()->sync(Permission::where('scope', Role::BUSINESS)->whereIn('key', $keys)->pluck('id'));
                    $roles->log(Role::BUSINESS, $bid, null, 'role', $role->id, 'created', "Converted legacy access into role \"{$role->name}\"", null, ['permissions' => $keys]);
                    foreach ($users as $u) {
                        BusinessRoleAssignment::create(['businessid' => $bid, 'user_id' => $u->id, 'role_id' => $role->id]);
                        app(\App\Services\Rbac\RoleManager::class)->markManaged($bid, $u->id);
                        $roles->log(Role::BUSINESS, $bid, null, 'user', $u->id, 'assigned', "Assigned \"{$role->name}\" to {$u->name} (legacy conversion)", null, ['role' => $role->key]);
                    }
                });
            }
        }

        $this->table(['Business', 'Role', 'Permissions', 'Employees'], $rows);
        $this->info($this->option('dry-run') ? 'Dry run — nothing was changed.' : count($rows).' role(s) created and assigned.');

        return self::SUCCESS;
    }
}
