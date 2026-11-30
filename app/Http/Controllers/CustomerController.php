<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Dropdown;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon; // Import Carbon for date handling

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $period = "Today";
        // Get the logged-in user's userid
        $businessid = Auth::user()->businessid;

        // Fetch assets created today for the logged-in user's userid
        $customers = Customer::where('businessid', $businessid)
            ->with('business','user')  // Eager load the products relation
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
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //dd($request);
        // Step 1: Validate the input data
        $request->validate([
            'name' => 'required|string',
        ]);

        // Step 2: Begin database transaction for atomicity
        DB::beginTransaction();

        try {
            // Step 3: Create the Transaction
            $itemFamily = Customer::create([
                'businessid' => auth()->user()->businessid,
                'userid' => auth()->user()->id,
                'name' => $request->input('name'),
                'phone' => $request->input('phone'),
                'email' => $request->input('email'),
                'type' => $request->input('type'),
                'location' => $request->input('location'),
                'status' => "Active",
            ]);

            // Step 5: Commit the transaction
            DB::commit();

            // Step 6: Redirect with success message
            return redirect()->route('customer.index')->with('success', 'Customer added successfully!');

        } catch (\Exception $e) {
            // Rollback the transaction in case of any failure
            DB::rollBack();
            //dd($e->getMessage());
            // Return back with the error message
            return back()->withErrors(['error' => 'An error occurred: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show( $id)
    {
        // Get the logged-in user's userid
        $businessid = Auth::user()->businessid;

        // Fetch assets created today for the logged-in user's userid
        $customer = Customer::where('id', $id)
            ->with('transactions')  // Eager load the transactions relation
            ->first();

        if (!$customer) {
            // Handle case where customer is not found
            return response()->json(['message' => 'Customer not found'], 404);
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
     * Show the form for editing the specified resource.
     */
    public function edit(Customer $customer)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        // Validate the request data
        $request->validate([
            'name' => 'required|string',
        ]);

        $customer = Customer::find($id);

        if (!$customer) {
            return redirect()->back()->with('error', 'Account not found.');
        }

        // Update the existing customer/ supplier record
        $customer->update([
            'name' => $request->input('name'),
            'phone' => $request->input('phone'),
            'email' => $request->input('email'),
            'type' => $request->input('type'),
            'location' => $request->input('location'),
        ]);

        return redirect()->back()->with('success', 'Record updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Customer $customer)
    {
        // Now delete an customer
        $customer->delete();

        // Redirect with a success message
        return redirect()->route('customer.index')->with('success', 'Record deleted successfully.');
    }
}
