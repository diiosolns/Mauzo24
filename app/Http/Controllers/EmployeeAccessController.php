<?php

namespace App\Http\Controllers;

use App\Models\AccessRight;
use App\Models\Employee;
use App\Models\Rbac\BusinessRoleAssignment;
use App\Models\Rbac\Permission;
use App\Models\Rbac\Role;
use App\Models\User;
use App\Services\Rbac\BusinessAuthorizer;
use App\Services\Rbac\EffectivePermissions;
use App\Services\Rbac\RoleManager;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

/** Per-employee role assignment and effective permissions (route: permission:roles.manage). */
class EmployeeAccessController extends Controller
{
    public function __construct(private RoleManager $roles, private BusinessAuthorizer $authorizer) {}

    public function show($id)
    {
        $bid = $this->businessId();
        $employee = $this->employee($id);
        $effective = $this->authorizer->effective($employee, $bid);
        $assignments = BusinessRoleAssignment::with('role.permissions', 'assigner')->where('businessid', $bid)->where('user_id', $employee->id)->get();
        $mine = $this->authorizer->effective(auth()->user(), $bid)->keys;

        // Which assigned role(s) grant each permission
        $sources = [];
        foreach ($assignments as $a) {
            if ($a->role && $a->role->is_active) {
                foreach ($a->role->permissions as $p) {
                    $sources[$p->key][] = $a->role->name;
                }
            }
        }

        return view('rbac.employee', [
            'layout' => 'layouts.business',
            'employee' => $employee,
            'effective' => $effective,
            'assignments' => $assignments,
            'sources' => $sources,
            'modules' => Permission::where('scope', Role::BUSINESS)->orderBy('sort_order')->get()->groupBy('module'),
            'legacy' => AccessRight::where('businessid', $bid)->where('userid', $employee->id)->latest('id')->first(),
            'available' => Role::availableToBusiness($bid)->where('is_active', true)->with('permissions')
                ->whereNotIn('id', $assignments->pluck('role_id'))->orderByDesc('is_system')->orderBy('name')->get()
                ->filter(fn ($r) => array_diff($r->permissionKeys(), $mine) === []
                    && (! $r->isOwnerRole() || $this->context()->isOwner($bid))),
            'isSelf' => $employee->id === auth()->id(),
            'isOwner' => $effective->source === EffectivePermissions::OWNER,
        ]);
    }

    public function assign(Request $request, $id)
    {
        $bid = $this->businessId();
        $data = $request->validate(['role_id' => 'required|integer']);
        $role = Role::availableToBusiness($bid)->find($data['role_id']);
        if (! $role) {
            abort(404);
        }

        return $this->attempt(fn () => $this->roles->assign($bid, $this->employee($id), $role, $request->user()), __('Role ":v1" assigned.', ['v1' => $role->name]));
    }

    public function revoke(Request $request, $id, $role)
    {
        $bid = $this->businessId();
        $role = Role::availableToBusiness($bid)->findOrFail($role);

        return $this->attempt(fn () => $this->roles->revoke($bid, $this->employee($id), $role, $request->user()), __('Role ":v1" revoked.', ['v1' => $role->name]));
    }

    /** Employees of the current business only (members or legacy pointer). */
    private function employee($id): User
    {
        $bid = $this->businessId();
        $isMember = \App\Models\BusinessMembership::where('businessid', $bid)->where('user_id', $id)->exists()
            || Employee::forCurrentBusiness()->whereKey($id)->exists();
        abort_unless($isMember, 404);

        return User::findOrFail($id);
    }

    private function attempt(callable $fn, string $ok)
    {
        try {
            $fn();
        } catch (AuthorizationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $ok);
    }
}
