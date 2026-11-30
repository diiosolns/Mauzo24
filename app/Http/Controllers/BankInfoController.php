<?php

namespace App\Http\Controllers;

use App\Models\BankInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon; // Import Carbon for date handling

class BankInfoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;

        // Fetch banking info 
        $BankInfos = BankInfo::where('businessid', $businessId)
            ->get();

        // Calculate total 
        $Balance = $BankInfos->sum('balance');

        return view('backend.banking.details', [
            'BankInfos' => $BankInfos,
            'Balance' => $Balance,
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
            'bank' => 'required|string|max:255',
            'accno' => 'required|string|max:255',
            'accname' => 'required|string|max:255',
            'balance' => 'required|numeric',
            'acctype' => 'required|string|max:255',
            'remarks' => 'nullable|string',
        ]);

        // Create a new BankInfo
        BankInfo::create([
            'businessid' => Auth::user()->businessid, // Get the logged-in user's businessid
            'userid' => Auth::id(), // Get the logged-in user's id
            'bank' => $request->bank,
            'accno' => $request->accno,
            'accname' => $request->accname,
            'balance' => $request->balance,
            'acctype' => $request->acctype,
            'remarks' => $request->remarks,
            'status' => 'Active',
        ]);

        return redirect()->back()->with('success', 'Bank account added successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $BankInfo = BankInfo::find($id);

        if (!$BankInfo) {
            return redirect()->back()->with('error', 'Bank account not found.');
        }

        //return view('backend.banking.edit', compact('BankInfo'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        // Validate the request data
        $request->validate([
            'bank' => 'required|string|max:255',
            'accno' => 'required|string|max:255',
            'accname' => 'required|string|max:255',
            'balance' => 'required|numeric',
            'acctype' => 'required|string|max:255',
            'remarks' => 'nullable|string',
        ]);
        
        //dd($request);

        $BankInfo = BankInfo::find($id);

        if (!$BankInfo) {
            return redirect()->back()->with('error', 'Bank account not found.');
        }

        // Update the existing BankInfo record
        $BankInfo->update([
            'bank' => $request->bank,
            'accno' => $request->accno,
            'accname' => $request->accname,
            'balance' => $request->balance,
            'acctype' => $request->acctype,
            'remarks' => $request->remarks,
        ]);

        return redirect()->back()->with('success', 'Bank account updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $BankInfo = BankInfo::find($id);

        if (!$BankInfo) {
            return redirect()->back()->with('error', 'Bank account not found.');
        }

        $BankInfo->delete();

        return redirect()->route('banking.info')->with('success', 'Bank account deleted successfully.');
    }
}
