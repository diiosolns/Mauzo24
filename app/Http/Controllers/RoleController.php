<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesRoles;
use App\Models\Rbac\BusinessRoleAssignment;
use App\Models\Rbac\Role;
use App\Models\User;

/** Business roles (/roles): system templates + this business's custom roles. Route: permission:roles.manage. */
class RoleController extends Controller
{
    use ManagesRoles;

    protected function scope(): string
    {
        return Role::BUSINESS;
    }

    protected function scopeBusinessId(): ?string
    {
        return $this->businessId();
    }

    protected function layout(): string
    {
        return 'layouts.business';
    }

    protected function routeName(string $action): string
    {
        return 'roles.'.$action;
    }

    protected function memberCounts(): array
    {
        return BusinessRoleAssignment::where('businessid', $this->businessId())
            ->selectRaw('role_id, COUNT(*) as n')->groupBy('role_id')->pluck('n', 'role_id')->all();
    }

    protected function members(Role $role): iterable
    {
        return User::whereIn('id', BusinessRoleAssignment::where('businessid', $this->businessId())->where('role_id', $role->id)->select('user_id'))
            ->orderBy('name')->get()->map(fn ($u) => ['user' => $u, 'url' => route('employee.access', $u->id)]);
    }
}
