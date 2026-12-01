<?php

namespace App\Http\Controllers;

use App\Models\BankInfo;
use App\Http\Requests\Finance\BankAccountRequest;
use App\Services\Audit\AuditLogger;
use App\Support\Legacy\LegacyMoney;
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
        $businessId = $this->businessId();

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
     * Store a newly created resource in storage.
     */
     public function store(BankAccountRequest $request)
    {
        // Validate the request data

        // Create a new BankInfo
        BankInfo::create([
            'businessid' => $this->businessId(), // Get the logged-in user's businessid
            'userid' => Auth::id(), // Get the logged-in user's id
            'bank' => $request->bank,
            'accno' => $request->accno,
            'accname' => $request->accname,
            'balance' => LegacyMoney::round($request->balance),
            'acctype' => $request->acctype,
            'remarks' => $request->remarks,
            'status' => 'Active',
        ]);

        return redirect()->back()->with('success', __('Bank account added successfully.'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $BankInfo = BankInfo::forCurrentBusiness()->find($id); // was unscoped: any business's account

        if (!$BankInfo) {
            return redirect()->back()->with('error', __('Bank account not found.'));
        }

        //return view('backend.banking.edit', compact('BankInfo'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(BankAccountRequest $request, $id)
    {
        // Validate the request data
        
        //dd($request);

        $BankInfo = BankInfo::forCurrentBusiness()->find($id); // was unscoped: any business's account

        if (!$BankInfo) {
            return redirect()->back()->with('error', __('Bank account not found.'));
        }

        // Update the existing BankInfo record
        $old = $BankInfo->only(['bank', 'accno', 'accname', 'balance', 'acctype']);

        $BankInfo->update([
            'bank' => $request->bank,
            'accno' => $request->accno,
            'accname' => $request->accname,
            'balance' => $request->balance,
            'acctype' => $request->acctype,
            'remarks' => $request->remarks,
        ]);

        // Direct balance edits bypass the ledger, so they are always audited.
        app(AuditLogger::class)->log('bank.account_updated', $BankInfo, $old, $BankInfo->only(array_keys($old)));

        return redirect()->back()->with('success', __('Bank account updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $BankInfo = BankInfo::forCurrentBusiness()->find($id); // was unscoped: any business's account

        if (!$BankInfo) {
            return redirect()->back()->with('error', __('Bank account not found.'));
        }

        $BankInfo->delete();
        app(AuditLogger::class)->log('bank.account_deleted', $BankInfo, $BankInfo->toArray());

        return redirect()->route('banking.info')->with('success', __('Bank account deleted successfully.'));
    }
}
