<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Dropdown;
use App\Models\Product;
use App\Models\ItemFamily;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon; // Import Carbon for date handling

class ItemFamilyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
            'type' => 'required|string',
        ]);

        // Step 2: Begin database transaction for atomicity
        DB::beginTransaction();

        try {
            // Step 3: Create the Transaction
            $itemFamily = ItemFamily::create([
                'businessid' => auth()->user()->businessid,
                'userid' => auth()->user()->id,
                'type' => $request->input('type'),
                'cat' => 'Product',
            ]);

            // Step 5: Commit the transaction
            DB::commit();

            // Step 6: Redirect with success message
            return redirect()->route('product.index')->with('success', 'Item category added successfully!');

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
    public function show(ItemFamily $itemFamily)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ItemFamily $itemFamily)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ItemFamily $itemFamily)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ItemFamily $itemFamily)
    {
        //
    }
}
