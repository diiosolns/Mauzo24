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
        $businessid = $this->businessId();

        // Fetch assets created today for the logged-in user's userid
        $dropdowns = Dropdown::where('businessid', $businessid)
            ->get();

        return view('backend.dropdown.index', [
            'dropdowns' => $dropdowns,
            'period' => $period,
        ]);
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //dd($request);
        // Step 1: Validate the input data
       $request->validate([
            'keyword' => 'required|string|max:200',
            'rate' => 'required|numeric|min:0|max:100',
            // dropdown.cat is NOT NULL; values used by the app: Reason, Source (and Service in queries)
            'cat' => 'required|string|in:Reason,Source,Service',
            'remarks' => 'nullable|string|max:2000',
        ]);

        // Step 2: Begin database transaction for atomicity
        DB::beginTransaction();



        try {
            // Step 3: Create the Transaction
            $dropdown = Dropdown::create([
                'businessid' => $this->businessId(),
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
            return $this->failed($e);
        }
    }




    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        // Get logged-in user's businessid
        $businessid = $this->businessId();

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
