<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\BusinessType;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon; // Import Carbon for date handling


class BusinessController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $period = "Today";
        // Get the logged-in user's userid
        $userid = Auth::user()->id;

        // Fetch assets created today for the logged-in user's userid
        $businesses = Business::where('userid', $userid)
            ->with('products','transactions')  // Eager load the products relation
            ->get();

        //dd($businesses);

        $types = BusinessType::where('status', "Active")
            ->get();
        $countries = Country::get();

        // Calculate total 
        //$stock = $businesses->sum('products.totalprice');
        //$revenue = $businesses->where('transactions.category', 'Income')->sum('transactions.amounttotal');
        //$purchases = $businesses->where('transactions.category', 'Purchase')->sum('transactions.amounttotal');
        //$expenses = $businesses->sum('expenses.amount');

        return view('backend.business.index', [
            'businesses' => $businesses,
            'types' => $types,
            'countries' => $countries,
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
        // Validate the request data
        $request->validate([
            'name' => 'required|string',
            'country' =>  'required|string',
            'city' => 'required|string',
            'street' => 'required|string',
            'currency' => 'required|string',
        ]);

        $businessid = "MB250000";

        // Proceed to create the business
        $business = Business::create([
            'businessid' => $businessid,
            'userid' => Auth::user()->id,
            'name' => $request->input('name'),
            'country' => $request->input('country'),
            'city' => $request->input('city'),
            'street' => $request->input('street'),
            'website' => "",
            'currency' => $request->input('currency'),
            'type' => $request->input('type'),
            'phone' => $request->input('phone'),
            'email' => $request->input('email'),
            'img' => "def.png",
            'status' => "Active",
            'expdate' => Auth::user()->expdate, //now()->addDays(30), // Set expdate to 30 days from now
        ]);

        $business->businessid = 'MB25' . str_pad($business->id, 4, '0', STR_PAD_LEFT);
        $business->save();  // Save the updated businessid

        // Step 5: Commit the business
        DB::commit();

        // Redirect back with success message
        return redirect()->route('business.index')->with('success', 'Business added successfully');
    }


    /**
     * Display the specified resource.
     */
    public function show(Business $business)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Business $business)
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
            'country' =>  'required|string',
            'city' => 'required|string',
            'street' => 'required|string',
            'currency' => 'required|string',
        ]);

        $business = Business::find($id);

        if (!$business) {
            return redirect()->back()->with('error', 'Business not found.');
        }

        // Update the existing business record
        $business->update([
            'name' => $request->input('name'),
            'country' => $request->input('country'),
            'city' => $request->input('city'),
            'street' => $request->input('street'),
            'website' => "",
            'currency' => $request->input('currency'),
            'type' => $request->input('type'),
            'phone' => $request->input('phone'),
            'email' => $request->input('email'),
        ]);

        return redirect()->back()->with('success', 'Business updated successfully.');
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Business $business)
    {
        // Now delete an business
        $business->delete();

        // Redirect with a success message
        return redirect()->route('business.index')->with('success', 'Business deleted successfully.');
    }
}
