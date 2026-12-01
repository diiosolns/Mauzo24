<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Models\Transaction;
use App\Services\Audit\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB; // Import Carbon for date handling

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $period = 'Today';
        // Get the logged-in user's userid
        $businessid = $this->businessId();

        // Fetch assets created today for the logged-in user's userid
        $customers = Customer::where('businessid', $businessid)
            ->with('business', 'user')  // Eager load the products relation
            ->get();

        $totalCustomer = $customers->where('type', 'Customer')->count('id');
        $totalSpplier = $customers->where('type', 'Supplier')->count('id');

        return view('backend.customer.index', [
            'customers' => $customers,
            'totalCustomer' => $totalCustomer,
            'totalSpplier' => $totalSpplier,
            'period' => $period,
        ]);
    }

    /**
     * The add form is a modal on the list page: /customer/add (used by links such as
     * the dashboard's "Add customer") opens the list with that modal already shown.
     * The route existed but this method was missing, so the URL returned HTTP 500.
     */
    public function create()
    {
        return redirect()->route('customer.index', ['add' => 1]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CustomerRequest $request)
    {
        $this->requirePermission($this->permissionFor($request->input('type')));
        //dd($request);
        // Step 1: Validate the input data

        // Step 2: Begin database transaction for atomicity
        DB::beginTransaction();

        try {
            // Step 3: Create the Transaction
            $itemFamily = Customer::create([
                'businessid' => $this->businessId(),
                'userid' => auth()->user()->id,
                'name' => $request->input('name'),
                'phone' => $request->input('phone'),
                'email' => $request->input('email'),
                'type' => $request->input('type'),
                'location' => $request->input('location'),
                'status' => 'Active',
            ]);

            // Step 5: Commit the transaction
            DB::commit();

            // Step 6: Redirect with success message
            return redirect()->route('customer.index')->with('success', __('Customer added successfully!'));

        } catch (\Exception $e) {
            // Rollback the transaction in case of any failure
            DB::rollBack();

            //dd($e->getMessage());
            // Return back with the error message
            return $this->failed($e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        // Get the logged-in user's userid
        $businessid = $this->businessId();

        // Fetch assets created today for the logged-in user's userid
        // Was unscoped: any business's customer (and its totals) could be viewed.
        $customer = Customer::forCurrentBusiness()->where('id', $id)
            ->with('transactions')  // Eager load the transactions relation
            ->first();

        if (! $customer) {
            // Handle case where customer is not found
            return response()->json(['message' => __('Customer not found')], 404);
        }

        // Use the transactions relationship to calculate the totals
        $TotalBuy = $customer->transactions()
            ->where('type', 'Purchase')
            ->sum('amounttotal');

        $TotalSale = $customer->transactions()
            ->where('type', 'Income')
            ->sum('amounttotal');

        $PaidBuy = $customer->transactions()
            ->where('type', 'Purchase')
            ->sum('amountpaid');

        $PaidSale = $customer->transactions()
            ->where('type', 'Income')
            ->sum('amountpaid');

        // Debugging totals (optional)
        //dd($TotalBuy, $TotalSale, $PaidBuy, $PaidSale);

        return view('backend.customer.show', [
            'customer' => $customer,
            'TotalBuy' => $TotalBuy,
            'TotalSale' => $TotalSale,
            'PaidBuy' => $PaidBuy,
            'PaidSale' => $PaidSale,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CustomerRequest $request, $id)
    {
        // Validate the request data

        $customer = Customer::forCurrentBusiness()->find($id); // was unscoped

        if (! $customer) {
            return redirect()->back()->with('error', __('Account not found.'));
        }
        // Phase 3: need the permission for the record's current AND new type.
        $this->requirePermission($this->permissionFor($customer->type));
        $this->requirePermission($this->permissionFor($request->input('type')));

        // Update the existing customer/ supplier record
        $customer->update([
            'name' => $request->input('name'),
            'phone' => $request->input('phone'),
            'email' => $request->input('email'),
            'type' => $request->input('type'),
            'location' => $request->input('location'),
        ]);

        return redirect()->back()->with('success', __('Record updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        // Was route-model-bound without a business check.
        $customer = Customer::forCurrentBusiness()->findOrFail($id);
        $this->requirePermission($this->permissionFor($customer->type));

        // Now delete an customer
        $customer->delete();
        app(AuditLogger::class)->log('customer.deleted', $customer, $customer->toArray());

        // Redirect with a success message
        return redirect()->route('customer.index')->with('success', __('Record deleted successfully.'));
    }

    private function permissionFor(?string $type): string
    {
        return $type === 'Supplier' ? 'suppliers.manage' : 'customers.manage';
    }
}
