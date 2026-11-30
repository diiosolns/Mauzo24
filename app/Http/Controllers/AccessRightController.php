<?php

namespace App\Http\Controllers;

use App\Models\AccessRight;
use App\Models\Employee;

/**
 * Access-rights management UI is NOT implemented yet (no view exists).
 * Routes are referenced from backend/employee/show.blade.php, so they redirect
 * back to the employee page instead of rendering a blank response.
 * Scoped to the current business (previously these routes had no auth at all).
 */
class AccessRightController extends Controller
{
    public function create($userid)
    {
        $employee = Employee::forCurrentBusiness()->findOrFail($userid);

        return redirect()->route('employee.show', $employee->id)
            ->with('error', 'Editing access rights is not available yet.');
    }

    public function edit($id)
    {
        $rights = AccessRight::forCurrentBusiness()->findOrFail($id);

        return redirect()->route('employee.show', $rights->userid)
            ->with('error', 'Editing access rights is not available yet.');
    }
}
