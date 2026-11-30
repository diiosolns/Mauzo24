<?php

namespace App\Services\Rbac;

use App\Models\Business;
use App\Models\Rbac\BusinessRoleAssignment;
use App\Models\Rbac\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Tenancy\BusinessContext;
use Illuminate\Support\Facades\DB;

/**
 * Business-level authorization: one place that answers "may this user do X in
 * this business?" for routes (middleware `permission`), controllers, Blade
 * (@can) and the JSON API.
 *
 * Resolution order: owner → active RBAC role assignments → legacy rights.
 * Platform roles grant nothing here: only owners and members of the business
 * have business permissions.
 */
class BusinessAuthorizer
{
    /** @var array<string, EffectivePermissions> */
    private array $memo = [];

    public function __construct(
        private BusinessContext $context,
        private PermissionCatalog $catalog,
        private LegacyPermissionMapper $legacy,
        private AuditLogger $audit,
    ) {}

    public function effective(User $user, ?string $businessid = null): EffectivePermissions
    {
        $businessid ??= $this->context->id();
        if (! $businessid) {
            return new EffectivePermissions(EffectivePermissions::NONE, []);
        }

        return $this->memo[$user->id.'|'.$businessid] ??= $this->resolve($user, $businessid);
    }

    private function resolve(User $user, string $businessid): EffectivePermissions
    {
        if (Business::where('businessid', $businessid)->where('userid', $user->id)->exists()) {
            return new EffectivePermissions(EffectivePermissions::OWNER, $this->catalog->keys(Role::BUSINESS), ['Business Owner']);
        }
        if (! $this->context->canAccess($businessid, $user)) {
            return new EffectivePermissions(EffectivePermissions::NONE, []);
        }

        $assignments = BusinessRoleAssignment::with('role.permissions')
            ->where('businessid', $businessid)->where('user_id', $user->id)->get()
            ->filter(fn ($a) => $a->role && $a->role->is_active && $a->role->scope === Role::BUSINESS
                && ($a->role->businessid === null || $a->role->businessid === $businessid));

        if ($assignments->isNotEmpty() || $this->isManaged($user->id, $businessid)) {
            // Explicit RBAC: legacy rights no longer apply, even if every role is disabled or revoked.
            $keys = $assignments->flatMap(fn ($a) => $a->role->permissions->pluck('key'))->unique()->values()->all();

            return new EffectivePermissions(EffectivePermissions::RBAC, $keys, $assignments->pluck('role.name')->values()->all());
        }

        return $this->legacy->map($user, $businessid);
    }

    public function isManaged(int $userId, string $businessid): bool
    {
        return BusinessRoleAssignment::where('businessid', $businessid)->where('user_id', $userId)->exists()
            || DB::table('rbac_managed_users')->where('businessid', $businessid)->where('user_id', $userId)->exists();
    }

    /** Strict check (no legacy leniency). Use for UI decisions and escalation rules. */
    public function has(User $user, string $permission, ?string $businessid = null): bool
    {
        return $this->effective($user, $businessid)->has($permission);
    }

    /**
     * Authorization decision used by middleware/controllers.
     * Legacy employees in audit mode (MAUZO_ENFORCE_ACCESS_RIGHTS=false) are
     * allowed module permissions their old access_rights level lacked, and the
     * would-be denial is audited — exactly the Phase 1 behaviour. Strict
     * permissions and RBAC-assigned users are always enforced.
     */
    public function allows(User $user, string $permission, ?string $businessid = null, bool $audit = true): bool
    {
        $eff = $this->effective($user, $businessid);
        if ($eff->has($permission)) {
            return true;
        }

        $lenient = $eff->source === EffectivePermissions::LEGACY
            && ! config('mauzo.enforce_access_rights')
            && ! in_array($permission, config('rbac.strict_permissions', []), true);

        if ($audit) {
            $this->audit->log($lenient ? 'authz.permission_would_deny' : 'authz.permission_denied', meta: [
                'permission' => $permission, 'source' => $eff->source, 'route' => request()?->route()?->getName(),
            ]);
        }

        return $lenient;
    }

    /** Any of the given permissions. */
    public function allowsAny(User $user, array $permissions, ?string $businessid = null): bool
    {
        foreach ($permissions as $p) {
            if ($this->effective($user, $businessid)->has($p)) {
                return true;
            }
        }
        foreach ($permissions as $i => $p) {
            if ($this->allows($user, $p, $businessid, $i === array_key_last($permissions))) {
                return true;
            }
        }

        return false;
    }

    public function forget(): void
    {
        $this->memo = [];
    }
}
