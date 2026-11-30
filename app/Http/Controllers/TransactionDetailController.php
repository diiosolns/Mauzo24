<?php

namespace App\Http\Controllers;

use App\Models\TransactionDetail;
use Illuminate\Support\Facades\Auth;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionDetailController extends Controller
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
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(TransactionDetail $transactionDetail)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TransactionDetail $transactionDetail)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TransactionDetail $transactionDetail)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        // Get logged-in businessid
        $businessid = Auth::user()->businessid;

        // Find the detail record
        $detail = TransactionDetail::where('id', $id)
            ->where('businessid', $businessid)
            ->firstOrFail();

        // Get transaction id before deleting
        $transid = $detail->transid;

        // Delete the item
        $detail->delete();

        // Recalculate new total
        $newTotal = TransactionDetail::where('transid', $transid)
            ->where('businessid', $businessid)
            ->sum('total_amount');

        // Update transaction total
        Transaction::where('transid', $transid)
            ->where('businessid', $businessid)
            ->update([
                'amounttotal' => $newTotal,
                'amountpaid' => $newTotal
            ]);

        // Redirect back
        return redirect()
            ->back()
            ->with('success', 'Item deleted and total updated successfully.');
    }


}
