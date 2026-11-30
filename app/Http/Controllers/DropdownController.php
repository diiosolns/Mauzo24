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

class DropdownController extends Controller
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
        $dropdowns = Dropdown::where('businessid', $businessid)
            ->get();

        return view('backend.dropdown.index', [
            'dropdowns' => $dropdowns,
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
            'keyword' => 'required|string',
            'rate' => 'required|numeric',
        ]);

        // Step 2: Begin database transaction for atomicity
        DB::beginTransaction();



        try {
            // Step 3: Create the Transaction
            $dropdown = Dropdown::create([
                'businessid' => auth()->user()->businessid,
                'userid' => auth()->user()->id,
                'keyword' => $request->input('keyword'),
                'cat' => $request->input('cat'),
                'rate' => $request->input('rate'),
                'remarks' => $request->input('remarks'),
            ]);

            // Step 5: Commit the transaction
            DB::commit();

            // Step 6: Redirect with success message
            return redirect()->route('dropdown.index')->with('success', 'Record added successfully!');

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
    public function show(Dropdown $dropdown)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Dropdown $dropdown)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Dropdown $dropdown)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        // Get logged-in user's businessid
        $businessid = Auth::user()->businessid;

        // Find record belonging to this business
        $dropdown = Dropdown::where('id', $id)
            ->where('businessid', $businessid)
            ->firstOrFail();

        // Delete record
        $dropdown->delete();

        // Redirect back with success message
        return redirect()
            ->route('dropdown.index')
            ->with('success', 'Record deleted successfully.');
    }


}
