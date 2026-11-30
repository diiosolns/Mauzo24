<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\AccessRight;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon; // Import Carbon for date handling


class EmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $period = "Today";
        // Get the logged-in user's businessid
        $businessid = Auth::user()->businessid;

        // Fetch assets created today for the logged-in user's businessid
        $employees = Employee::where('businessid', $businessid)
            ->with('business','user')  // Eager load the relation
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
        $businessid = Auth::user()->businessid;

        // Fetch assets created today for the logged-in user's businessid
        $employees = Employee::where('businessid', $businessid)
            ->with('business','user')  // Eager load the relation
            ->get();

        return view('backend.employee.add', [
            'Employees' => $employees,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Get logged-in user's businessid
        $businessid = Auth::user()->businessid;

        // Default values
        $online = 0;
        $userimg = "def.png";

        // Validate request
        $request->validate([
            'name'  => 'required|string|max:255',
            'phone' => 'required|string|max:20|unique:users,phone',
            'email' => 'nullable|email|unique:users,email',
            'password' => 'required|min:8',
            'role' => 'required'
        ]);

        // Create Employee
        $employee = Employee::create([
            'businessid' => $businessid,
            'name'       => $request->name,
            'phone'      => $request->phone,
            'email'      => $request->email,
            'username'   => $request->phone,
            'password'   => Hash::make($request->password),
            'role'       => $request->role,
            'userimg'    => $userimg,
            'online'     => $online,
            'expdate'    => $request->expdate
        ]);

        // CREATE DEFAULT ACCESS RIGHTS (View Only = 1)
        AccessRight::create([
            'businessid' => $businessid,
            'userid'     => $employee->id,
            'store'      => 1,
            'production' => 1,
            'sales'      => 1,
            'expenses'   => 1,
            'banking'    => 1,
            'assets'     => 1,
            'settings'   => 1,
            'dashboard'  => 1,
            'wakala'     => 1,
            'income'     => 1,
        ]);

        // Redirect back
        return redirect()
            ->route('employee.index')
            ->with('success', 'Employee created successfully with default access rights.');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $businessid = Auth::user()->businessid;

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
        $businessid = Auth::user()->businessid;

        // Find employee belonging to this business
        $employee = Employee::where('id', $id)
            ->where('businessid', $businessid)
            ->with('business', 'user')
            ->firstOrFail();

        // Fetch assets created today for the logged-in user's businessid
        $employees = Employee::where('businessid', $businessid)
            ->with('business','user')  // Eager load the relation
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
    public function update(Request $request, $id)
    {
        // Get logged-in user's businessid
        $businessid = Auth::user()->businessid;

        // Find employee
        $employee = Employee::where('id', $id)
            ->where('businessid', $businessid)
            ->firstOrFail();

        // Validate input
        $request->validate([
            'name'  => 'required|string|max:255',
            'phone' => 'required|string|max:20|unique:users,phone,' . $employee->id,
            'email' => 'nullable|email|unique:users,email,' . $employee->id,
            'role'  => 'required'
        ]);

        // Update data
        $employee->name  = $request->name;
        $employee->phone = $request->phone;
        $employee->email = $request->email;
        $employee->username = $request->phone; // keep username same as phone
        $employee->role  = $request->role;

        // Update password only if provided
        if ($request->filled('password')) {
            $employee->password = Hash::make($request->password);
        }

        // Optional expdate update
        if ($request->filled('expdate')) {
            $employee->expdate = $request->expdate;
        }

        $employee->save();

        // Redirect after update
        return redirect()
            ->route('employee.index')
            ->with('success', 'Employee updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        // Get logged-in user's businessid
        $businessid = Auth::user()->businessid;

        // Find employee belonging to this business
        $employee = Employee::where('id', $id)
            ->where('businessid', $businessid)
            ->firstOrFail();

        // Prevent deleting yourself (recommended safety)
        if ($employee->id == Auth::id()) {
            return redirect()
                ->route('employee.index')
                ->with('error', 'You cannot delete your own account.');
        }

        // Delete employee
        $employee->delete();

        return redirect()
            ->route('employee.index')
            ->with('success', 'Employee deleted successfully.');
    }
}
