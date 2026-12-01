<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeRequest;
use App\Models\AccessRight;
use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Employee;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash; // Import Carbon for date handling

class EmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $period = 'Today';
        // Get the logged-in user's businessid
        $businessid = $this->businessId();

        // Fetch assets created today for the logged-in user's businessid
        $employees = Employee::where('businessid', $businessid)
            ->with('business', 'user')  // Eager load the relation
            ->get();

        return view('backend.employee.index', [
            'Employees' => $employees,
            'period' => $period,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Get the logged-in user's businessid
        $businessid = $this->businessId();

        // Fetch assets created today for the logged-in user's businessid
        $employees = Employee::where('businessid', $businessid)
            ->with('business', 'user')  // Eager load the relation
            ->get();

        return view('backend.employee.add', [
            'Employees' => $employees,
            'accessRoles' => $this->assignableRoles($businessid),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(EmployeeRequest $request)
    {
        $businessid = $this->businessId();
        $owner = Auth::user();

        // Phase 3: the legacy 'Owner' position maps to Business Administrator — only the owner may grant it.
        if ($request->role === 'Owner' && ! $this->context()->isOwner($businessid)) {
            return back()->withInput()->withErrors(['role' => __('Only the business owner can create Administrator (Owner) employees.')]);
        }
        if ($request->filled('access_role_id') && ! $this->can('roles.manage')) {
            return back()->withInput()->withErrors(['access_role_id' => __('You are not allowed to assign roles.')]);
        }

        // Phase 2: plan limit on users per business
        $members = \App\Models\BusinessMembership::where('businessid', $businessid)->where('status', 'Active')->count();
        if (! app(\App\Services\Subscriptions\FeatureGate::class)->canAdd($businessid, 'limit.users', $members)) {
            return back()->withInput()->with('error', __('Your plan allows :v1 user(s). Upgrade the subscription to add more employees.', ['v1' => app(\App\Services\Subscriptions\FeatureGate::class)->limit($businessid,'limit.users')]));
        }

        $employee = DB::transaction(function () use ($request, $businessid, $owner) {
            $employee = Employee::create([
                'businessid' => $businessid,
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'username' => $request->phone,
                'password' => Hash::make($request->password),
                'role' => $request->role,
                'userimg' => 'def.png',
                'online' => 0,
                // users.expdate is NOT NULL; the old code inserted NULL when the field was empty.
                'expdate' => $request->filled('expdate') ? $request->expdate : $owner->expdate,
            ]);

            // CREATE DEFAULT ACCESS RIGHTS (View Only = 1)
            AccessRight::create([
                'businessid' => $businessid,
                'userid' => $employee->id,
                'store' => 1,
                'production' => 1,
                'sales' => 1,
                'expenses' => 1,
                'banking' => 1,
                'assets' => 1,
                'settings' => 1,
                'dashboard' => 1,
                'wakala' => 1,
                'income' => 1,
            ]);

            BusinessMembership::updateOrCreate(
                ['businessid' => $businessid, 'user_id' => $employee->id],
                ['role' => $request->role, 'status' => BusinessMembership::STATUS_ACTIVE, 'source' => 'created'],
            );

            return $employee;
        });

        app(AuditLogger::class)->log('employee.created', $employee, new: $employee->only(['name', 'phone', 'role', 'businessid']));

        if ($request->filled('access_role_id')) {
            try {
                app(\App\Services\Rbac\RoleManager::class)->assign($businessid, User::findOrFail($employee->id),
                    \App\Models\Rbac\Role::availableToBusiness($businessid)->findOrFail($request->access_role_id), Auth::user());
            } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
                return redirect()->route('employee.access', $employee->id)->with('error', __('Employee created, but the role was not assigned: :v1', ['v1' => $e->getMessage()]));
            }
        }

        return redirect()
            ->route('employee.index')
            ->with('success', __('Employee created successfully with default access rights.'));
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $businessid = $this->businessId();

        $employee = Employee::where('id', $id)
            ->where('businessid', $businessid)
            ->with('business', 'user')
            ->firstOrFail();

        $access_rights = AccessRight::where('userid', $id)
            ->where('businessid', $businessid)
            ->with('business', 'user')
            ->first();

        return view('backend.employee.show', [
            'employee' => $employee,
            'access_rights' => $access_rights,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        // Get logged-in user's businessid
        $businessid = $this->businessId();

        // Find employee belonging to this business
        $employee = Employee::where('id', $id)
            ->where('businessid', $businessid)
            ->with('business', 'user')
            ->firstOrFail();

        // Fetch assets created today for the logged-in user's businessid
        $employees = Employee::where('businessid', $businessid)
            ->with('business', 'user')  // Eager load the relation
            ->get();

        // Return edit view
        return view('backend.employee.edit', [
            'employee' => $employee,
            'Employees' => $employees,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(EmployeeRequest $request, $id)
    {
        $businessid = $this->businessId();

        $employee = Employee::where('id', $id)
            ->where('businessid', $businessid)
            ->firstOrFail();
        $this->assertNotMorePowerful($employee->id, $businessid);

        $isBusinessOwner = Business::where('businessid', $businessid)->where('userid', $employee->id)->exists();

        // Phase 3: no self-escalation through the legacy position field.
        $actorIsOwner = $this->context()->isOwner($businessid);
        if ($request->role !== $employee->role && ! $actorIsOwner
            && ($request->role === 'Owner' || $employee->role === 'Owner' || $employee->id === Auth::id())) {
            return back()->withInput()->withErrors(['role' => __('Only the business owner can change this position.')]);
        }
        if ($isBusinessOwner && $request->role !== 'Owner') {
            return back()->withErrors(['role' => __('The business owner\'s role cannot be changed.')])->withInput();
        }

        $old = $employee->only(['name', 'phone', 'email', 'role', 'expdate']);

        $employee->name = $request->name;
        $employee->phone = $request->phone;
        $employee->email = $request->email;
        $employee->username = $request->phone; // keep username same as phone
        $employee->role = $request->role;

        if ($request->filled('password')) {
            $employee->password = Hash::make($request->password);
        }

        if ($request->filled('expdate')) {
            $employee->expdate = $request->expdate;
        }

        DB::transaction(function () use ($employee, $businessid, $request) {
            $employee->save();
            BusinessMembership::where('businessid', $businessid)->where('user_id', $employee->id)
                ->update(['role' => $request->role]);
        });

        app(AuditLogger::class)->log('employee.updated', $employee, $old, $employee->only(array_keys($old)) + [
            'password_changed' => $request->filled('password'),
        ]);

        return redirect()
            ->route('employee.index')
            ->with('success', __('Employee updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        // Get logged-in user's businessid
        $businessid = $this->businessId();

        // Find employee belonging to this business
        $employee = Employee::where('id', $id)
            ->where('businessid', $businessid)
            ->firstOrFail();
        $this->assertNotMorePowerful($employee->id, $businessid);

        // Prevent deleting yourself (recommended safety)
        if ($employee->id == Auth::id()) {
            return redirect()
                ->route('employee.index')
                ->with('error', __('You cannot delete your own account.'));
        }

        if (Business::where('businessid', $businessid)->where('userid', $employee->id)->exists()) {
            return redirect()
                ->route('employee.index')
                ->with('error', __('The business owner cannot be deleted.'));
        }

        // Delete employee
        DB::transaction(function () use ($employee, $businessid) {
            BusinessMembership::where('businessid', $businessid)->where('user_id', $employee->id)->delete();
            \App\Models\Rbac\BusinessRoleAssignment::where('businessid', $businessid)->where('user_id', $employee->id)->delete();
            $employee->delete();
        });

        app(AuditLogger::class)->log('employee.deleted', $employee, $employee->only(['name', 'phone', 'role', 'businessid']));

        return redirect()
            ->route('employee.index')
            ->with('success', __('Employee deleted successfully.'));
    }

    /** Roles the current user may hand out (active, available to the business, within their own permissions). */
    private function assignableRoles(string $businessid)
    {
        $mine = app(\App\Services\Rbac\BusinessAuthorizer::class)->effective(Auth::user(), $businessid)->keys;

        return \App\Models\Rbac\Role::availableToBusiness($businessid)->where('is_active', true)->with('permissions')
            ->where('key', '!=', \App\Models\Rbac\Role::OWNER_KEY)->orderByDesc('is_system')->orderBy('name')->get()
            ->filter(fn ($r) => array_diff($r->permissionKeys(), $mine) === [])->values();
    }

    /** Phase 3: a non-owner may not modify someone holding permissions they lack themselves. */
    private function assertNotMorePowerful(int $targetId, string $businessid): void
    {
        if ($this->context()->isOwner($businessid) || $targetId === Auth::id()) {
            return;
        }
        $authorizer = app(\App\Services\Rbac\BusinessAuthorizer::class);
        $target = User::find($targetId);
        if ($target && array_diff($authorizer->effective($target, $businessid)->keys, $authorizer->effective(Auth::user(), $businessid)->keys)) {
            abort(403, __('This employee has permissions you do not hold; only someone with at least the same access can change them.'));
        }
    }
}
