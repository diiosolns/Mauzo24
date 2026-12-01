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
     * There is no item-family screen; families are managed from the product pages.
     */
    public function index()
    {
        return redirect()->route('product.index');
    }

    public function create()
    {
        return redirect()->route('product.add');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //dd($request);
        // Step 1: Validate the input data
        $request->validate([
            'type' => 'required|string|max:200',
        ]);

        // Step 2: Begin database transaction for atomicity
        DB::beginTransaction();

        try {
            // Step 3: Create the Transaction
            $itemFamily = ItemFamily::create([
                'businessid' => $this->businessId(),
                'userid' => auth()->user()->id,
                'type' => $request->input('type'),
                'cat' => 'Product',
            ]);

            // Step 5: Commit the transaction
            DB::commit();

            // Step 6: Redirect with success message
            return redirect()->route('product.index')->with('success', __('Item category added successfully!'));

        } catch (\Exception $e) {
            // Rollback the transaction in case of any failure
            DB::rollBack();
            //dd($e->getMessage());
            // Return back with the error message
            return $this->failed($e);
        }
    }




    public function destroy($id)
    {
        $family = ItemFamily::forCurrentBusiness()->findOrFail($id);
        $family->delete();

        return redirect()->route('product.index')->with('success', __('Item category deleted.'));
    }
}
