<?php

namespace App\Http\Controllers;

use App\Models\AccessRight;

/**
 * Legacy access-rights links (backend/employee/show.blade.php) now lead to the
 * Phase 3 role & permission page for that employee.
 */
class AccessRightController extends Controller
{
    /** Phase 3: legacy access-rights links open the employee's role & permission page. */
    public function edit($id)
    {
        $rights = AccessRight::forCurrentBusiness()->findOrFail($id);

        return redirect()->route('employee.access', $rights->userid);
    }
}
