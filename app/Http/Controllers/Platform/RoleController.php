<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Concerns\ManagesRoles;
use App\Http\Controllers\Controller;
use App\Models\Platform\PlatformUserRole;
use App\Models\Rbac\Role;
use App\Models\User;

/** Platform roles (/platform/roles). Route: platform:roles.manage. */
class RoleController extends Controller
{
    use ManagesRoles;

    protected function scope(): string
    {
        return Role::PLATFORM;
    }

    protected function scopeBusinessId(): ?string
    {
        return null;
    }

    protected function layout(): string
    {
        return 'platform.layouts.app';
    }

    protected function routeName(string $action): string
    {
        return 'platform.roles.'.$action;
    }

    protected function memberCounts(): array
    {
        $byKey = PlatformUserRole::selectRaw('role, COUNT(*) as n')->groupBy('role')->pluck('n', 'role');
        $legacyAdmins = User::whereIn('role', config('platform.legacy_admin_roles'))->count();

        return Role::where('scope', Role::PLATFORM)->whereNull('businessid')->get()
            ->mapWithKeys(fn ($r) => [$r->id => (int) ($byKey[$r->key] ?? 0) + ($r->key === 'super_admin' ? $legacyAdmins : 0)])->all();
    }

    protected function members(Role $role): iterable
    {
        return User::whereIn('id', PlatformUserRole::where('role', $role->key)->select('user_id'))
            ->when($role->key === 'super_admin', fn ($q) => $q->orWhereIn('role', config('platform.legacy_admin_roles')))
            ->orderBy('name')->get()->map(fn ($u) => ['user' => $u, 'url' => route('platform.users.show', $u)]);
    }
}
