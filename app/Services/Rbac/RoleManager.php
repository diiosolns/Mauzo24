<?php

namespace App\Services\Rbac;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Rbac\BusinessRoleAssignment;
use App\Models\Rbac\Permission;
use App\Models\Rbac\PermissionChange;
use App\Models\Rbac\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Platform\PlatformAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Role administration for both scopes, with privilege-escalation protection:
 *
 *  1. The actor must hold roles.manage in the scope (business or platform).
 *  2. Subset rule: a role may only contain — and the actor may only assign —
 *     permissions the actor already holds (business owners / platform owners excepted).
 *  3. Nobody can change their own role assignments.
 *  4. System roles cannot be edited or disabled (copy them instead).
 *  5. Business Owner role: assignable only by the business owner; the owner's
 *     own access is implicit and can never be revoked.
 *  6. Roles and targets must belong to the business being administered.
 * Every change is written to permission_changes and the audit log.
 */
class RoleManager
{
    public function __construct(
        private BusinessAuthorizer $authorizer,
        private PermissionCatalog $catalog,
        private PlatformAccess $platform,
        private AuditLogger $audit,
    ) {}

    // ─────────────────────────── role CRUD ───────────────────────────

    /** @throws AuthorizationException */
    public function create(string $scope, ?string $businessid, array $data, User $actor, ?Role $copiedFrom = null): Role
    {
        $this->assertCanManage($scope, $businessid, $actor);
        $this->assertUniqueName($scope, $businessid, $data['name']);
        $keys = $this->validatePermissions($scope, $businessid, $data['permissions'] ?? [], $actor);

        $role = DB::transaction(function () use ($scope, $businessid, $data, $actor, $copiedFrom, $keys) {
            $role = Role::create([
                'scope' => $scope,
                'businessid' => $businessid,
                'key' => $this->uniqueKey($scope, $businessid, $data['name']),
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'is_system' => false,
                'is_active' => true,
                'copied_from_role_id' => $copiedFrom?->id,
                'created_by' => $actor->id,
            ]);
            $role->permissions()->sync(Permission::where('scope', $scope)->whereIn('key', $keys)->pluck('id'));

            return $role;
        });

        $this->log($scope, $businessid, $actor, 'role', $role->id, $copiedFrom ? 'copied' : 'created',
            ($copiedFrom ? "Copied role \"{$copiedFrom->name}\" as" : 'Created role')." \"{$role->name}\" with ".count($keys).' permission(s)',
            null, ['name' => $role->name, 'permissions' => $keys]);

        return $role;
    }

    /** @throws AuthorizationException */
    public function update(Role $role, array $data, User $actor): Role
    {
        $this->assertEditable($role, $actor);
        $this->assertUniqueName($role->scope, $role->businessid, $data['name'], $role->id);
        $keys = $this->validatePermissions($role->scope, $role->businessid, $data['permissions'] ?? [], $actor);
        $before = ['name' => $role->name, 'description' => $role->description, 'permissions' => $role->permissionKeys()];

        DB::transaction(function () use ($role, $data, $keys) {
            $role->update(['name' => $data['name'], 'description' => $data['description'] ?? null]);
            $role->permissions()->sync(Permission::where('scope', $role->scope)->whereIn('key', $keys)->pluck('id'));
        });

        $added = array_values(array_diff($keys, $before['permissions']));
        $removed = array_values(array_diff($before['permissions'], $keys));
        $summary = "Updated role \"{$role->name}\"";
        if ($added) {
            $summary .= '; granted '.implode(', ', $added);
        }
        if ($removed) {
            $summary .= '; revoked '.implode(', ', $removed);
        }
        $this->log($role->scope, $role->businessid, $actor, 'role', $role->id, $added || $removed ? 'permissions_changed' : 'updated',
            $summary, $before, ['name' => $role->name, 'description' => $role->description, 'permissions' => $keys]);
        $this->authorizer->forget();

        return $role;
    }

    /** @throws AuthorizationException */
    public function setActive(Role $role, bool $active, User $actor): void
    {
        $this->assertEditable($role, $actor);
        $role->update(['is_active' => $active]);
        $this->log($role->scope, $role->businessid, $actor, 'role', $role->id, $active ? 'enabled' : 'disabled',
            ($active ? 'Enabled' : 'Disabled')." role \"{$role->name}\"", ['is_active' => ! $active], ['is_active' => $active]);
        $this->authorizer->forget();
    }

    /** Copy any visible role (system or custom) into a new custom role. */
    public function copy(Role $source, string $name, string $scope, ?string $businessid, User $actor): Role
    {
        $this->assertVisible($source, $scope, $businessid);

        return $this->create($scope, $businessid, [
            'name' => $name,
            'description' => $source->description,
            'permissions' => $source->permissionKeys(),
        ], $actor, $source);
    }

    /** @throws AuthorizationException */
    public function delete(Role $role, User $actor): void
    {
        $this->assertEditable($role, $actor);
        $inUse = $role->scope === Role::PLATFORM
            ? DB::table('platform_user_roles')->where('role', $role->key)->exists()
            : $role->assignments()->exists();
        if ($inUse) {
            throw new AuthorizationException('This role is still assigned. Revoke it from everyone (or disable it) first.');
        }
        $before = ['name' => $role->name, 'permissions' => $role->permissionKeys()];
        $role->delete();
        $this->log($role->scope, $role->businessid, $actor, 'role', $role->id, 'deleted', "Deleted role \"{$role->name}\"", $before, null);
    }

    // ─────────────────────────── business assignments ───────────────────────────

    /** @throws AuthorizationException */
    public function assign(string $businessid, User $target, Role $role, User $actor): void
    {
        $this->assertCanManage(Role::BUSINESS, $businessid, $actor);
        $this->assertAssignable($businessid, $target, $role, $actor);

        if (! $role->is_active) {
            throw new AuthorizationException('Disabled roles cannot be assigned.');
        }

        BusinessRoleAssignment::firstOrCreate(
            ['businessid' => $businessid, 'user_id' => $target->id, 'role_id' => $role->id],
            ['assigned_by' => $actor->id],
        );
        $this->markManaged($businessid, $target->id, $actor->id);
        $this->log(Role::BUSINESS, $businessid, $actor, 'user', $target->id, 'assigned',
            "Assigned role \"{$role->name}\" to {$target->name}", null, ['role' => $role->key]);
        $this->authorizer->forget();
    }

    /** @throws AuthorizationException */
    public function revoke(string $businessid, User $target, Role $role, User $actor): void
    {
        $this->assertCanManage(Role::BUSINESS, $businessid, $actor);
        $this->assertAssignable($businessid, $target, $role, $actor);

        $this->markManaged($businessid, $target->id, $actor->id);
        BusinessRoleAssignment::where('businessid', $businessid)->where('user_id', $target->id)->where('role_id', $role->id)->delete();
        $this->log(Role::BUSINESS, $businessid, $actor, 'user', $target->id, 'revoked',
            "Revoked role \"{$role->name}\" from {$target->name}", ['role' => $role->key], null);
        $this->authorizer->forget();
    }

    /**
     * Record that the user's access in this business is governed by RBAC.
     * Kept when every role is later revoked, so revoking never falls back
     * to the (usually broader) legacy access_rights.
     */
    public function markManaged(string $businessid, int $userId, ?int $actorId = null): void
    {
        if (! DB::table('rbac_managed_users')->where('businessid', $businessid)->where('user_id', $userId)->exists()) {
            DB::table('rbac_managed_users')->insert(['businessid' => $businessid, 'user_id' => $userId, 'managed_by' => $actorId,
                'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /** Replace all of a user's roles in a business (used by the employee form). */
    public function sync(string $businessid, User $target, array $roleIds, User $actor): void
    {
        $current = BusinessRoleAssignment::where('businessid', $businessid)->where('user_id', $target->id)->pluck('role_id')->all();
        $roles = Role::whereIn('id', array_unique(array_merge($current, $roleIds)))->get()->keyBy('id');
        foreach (array_diff($roleIds, $current) as $id) {
            $this->assign($businessid, $target, $roles[$id] ?? throw new AuthorizationException('Unknown role.'), $actor);
        }
        foreach (array_diff($current, $roleIds) as $id) {
            $this->revoke($businessid, $target, $roles[$id], $actor);
        }
    }

    // ─────────────────────────── checks ───────────────────────────

    /** @throws AuthorizationException */
    public function assertCanManage(string $scope, ?string $businessid, User $actor): void
    {
        $ok = $scope === Role::PLATFORM
            ? $this->platform->can($actor, 'roles.manage')
            : ($businessid !== null && $this->authorizer->has($actor, 'roles.manage', $businessid));

        if (! $ok) {
            $this->audit->log('authz.role_management_denied', $actor, meta: ['scope' => $scope], businessid: $businessid, userId: $actor->id);
            throw new AuthorizationException('You are not allowed to manage roles.');
        }
    }

    /** Permissions the actor may hand out in this scope. */
    public function grantable(string $scope, ?string $businessid, User $actor): array
    {
        if ($scope === Role::PLATFORM) {
            return $this->platform->isSuperAdmin($actor)
                ? $this->catalog->keys(Role::PLATFORM)
                : array_values(array_intersect($this->catalog->keys(Role::PLATFORM), $this->platform->abilities($actor)));
        }

        return $this->authorizer->effective($actor, $businessid)->keys;
    }

    /** @throws AuthorizationException */
    private function validatePermissions(string $scope, ?string $businessid, array $requested, User $actor): array
    {
        $keys = array_values(array_unique(array_intersect($requested, $this->catalog->keys($scope))));
        $beyond = array_values(array_diff($keys, $this->grantable($scope, $businessid, $actor)));
        if ($beyond) {
            $this->audit->log('authz.escalation_blocked', $actor, meta: ['permissions' => $beyond, 'scope' => $scope], businessid: $businessid, userId: $actor->id);
            throw new AuthorizationException('You cannot grant permissions you do not hold yourself: '.implode(', ', $beyond));
        }

        return $keys;
    }

    /** @throws AuthorizationException */
    private function assertEditable(Role $role, User $actor): void
    {
        $this->assertCanManage($role->scope, $role->businessid, $actor);
        if ($role->is_system) {
            throw new AuthorizationException('System roles cannot be changed. Copy the role to customise it.');
        }
        if ($role->scope === Role::BUSINESS && $role->businessid === null) {
            throw new AuthorizationException('This role does not belong to your business.');
        }
        // Subset rule also applies to the role being edited (cannot touch a role more powerful than yourself).
        $beyond = array_diff($role->permissionKeys(), $this->grantable($role->scope, $role->businessid, $actor));
        if ($beyond) {
            throw new AuthorizationException('This role has permissions you do not hold, so you cannot change it.');
        }
    }

    /** @throws AuthorizationException */
    private function assertAssignable(string $businessid, User $target, Role $role, User $actor): void
    {
        if ($target->id === $actor->id) {
            throw new AuthorizationException('You cannot change your own roles.');
        }
        if ($role->scope !== Role::BUSINESS || ($role->businessid !== null && $role->businessid !== $businessid)) {
            throw new AuthorizationException('This role does not belong to this business.');
        }
        if (Business::where('businessid', $businessid)->where('userid', $target->id)->exists()) {
            throw new AuthorizationException('The business owner always has full access; their roles cannot be changed.');
        }
        if (! BusinessMembership::where('businessid', $businessid)->where('user_id', $target->id)->exists()
            && $target->businessid !== $businessid) {
            throw new AuthorizationException('This user is not a member of the business.');
        }
        $isOwner = Business::where('businessid', $businessid)->where('userid', $actor->id)->exists();
        if ($role->isOwnerRole() && ! $isOwner) {
            throw new AuthorizationException('Only the business owner can assign the Business Owner role.');
        }
        $beyond = array_diff($role->permissionKeys(), $this->grantable(Role::BUSINESS, $businessid, $actor));
        if ($beyond) {
            $this->audit->log('authz.escalation_blocked', $actor, meta: ['role' => $role->key, 'permissions' => array_values($beyond)], businessid: $businessid, userId: $actor->id);
            throw new AuthorizationException('You cannot assign a role with permissions you do not hold yourself.');
        }
    }

    /** Role names must be unique among the roles a business (or the platform) can see, incl. system roles. */
    private function assertUniqueName(string $scope, ?string $businessid, string $name, ?int $ignoreId = null): void
    {
        $exists = Role::where('scope', $scope)
            ->where(fn ($q) => $q->whereNull('businessid')->when($businessid !== null, fn ($w) => $w->orWhere('businessid', $businessid)))
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
        if ($exists) {
            throw ValidationException::withMessages(['name' => __('A role with this name already exists.')]);
        }
    }

    private function assertVisible(Role $role, string $scope, ?string $businessid): void
    {
        if ($role->scope !== $scope || ($scope === Role::BUSINESS && $role->businessid !== null && $role->businessid !== $businessid)) {
            throw new AuthorizationException('This role does not belong to this business.');
        }
    }

    private function uniqueKey(string $scope, ?string $businessid, string $name): string
    {
        $base = 'custom_'.(Str::slug($name, '_') ?: 'role');
        $key = $base;
        $n = 1;
        while (Role::where('scope', $scope)->where('key', $key)
            ->where(fn ($q) => $businessid === null ? $q->whereNull('businessid') : $q->where('businessid', $businessid))->exists()
            || ($scope === Role::PLATFORM && array_key_exists($key, config('rbac.platform_roles')))) {
            $key = $base.'_'.(++$n);
        }

        return $key;
    }

    public function log(string $scope, ?string $businessid, ?User $actor, string $subjectType, int $subjectId, string $action, string $summary, ?array $before, ?array $after): void
    {
        PermissionChange::create([
            'scope' => $scope, 'businessid' => $businessid, 'actor_id' => $actor?->id, 'subject_type' => $subjectType,
            'subject_id' => $subjectId, 'action' => $action, 'summary' => mb_substr($summary, 0, 500), 'before' => $before, 'after' => $after,
        ]);
        $this->audit->log('rbac.'.$action, null, $before ?? [], $after ?? [], ['summary' => $summary, 'subject' => "$subjectType#$subjectId"],
            businessid: $businessid ?? '', userId: $actor?->id);
    }
}
