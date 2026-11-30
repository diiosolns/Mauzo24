<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Services\Audit\AuditLogger;

/** Same rules as the web CustomerController (customer vs supplier permission). */
class CustomerController extends Controller
{
    public function store(CustomerRequest $request, AuditLogger $audit)
    {
        $this->requirePermission($request->input('type') === 'Supplier' ? 'suppliers.manage' : 'customers.manage');

        $customer = Customer::create([
            'businessid' => $this->businessId(),
            'userid' => $request->user()->id,
            'name' => $request->input('name'),
            'phone' => $request->input('phone'),
            'email' => $request->input('email'),
            'type' => $request->input('type'),
            'location' => $request->input('location'),
            'status' => 'Active',
        ]);
        $audit->log('customer.created', $customer, new: $customer->only(['name', 'type']), meta: ['via' => 'api']);

        return response()->json($customer->only(['id', 'name', 'type', 'phone', 'email', 'location']), 201);
    }
}
