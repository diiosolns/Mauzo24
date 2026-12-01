<?php

namespace App\Http\Controllers;

use App\Models\WakalaInfo;
use App\Http\Requests\Finance\WakalaAgentRequest;
use App\Http\Requests\Finance\WakalaCapitalRequest;
use App\Services\Audit\AuditLogger;
use App\Support\Legacy\LegacyMoney;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon; // Import Carbon for date handling

class WakalaInfoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();

        // Fetch wakala info 
        $wakalainfos = WakalaInfo::where('businessid', $businessId)
            ->get();

        // Calculate total 
        $Capital = $wakalainfos->sum('capital');
        $TotalFloat = $wakalainfos->sum('balance');

        return view('backend.wakala.details', [
            'wakalainfos' => $wakalainfos,
            'Capital' => $Capital,
            'TotalFloat' => $TotalFloat,
        ]);
    }


    /**
     * Store a newly created resource in storage.
     */
     public function store(WakalaAgentRequest $request)
    {
        // Validate the request data

        // Create a new WakalaInfo
        WakalaInfo::create([
            'businessid' => $this->businessId(), // Get the logged-in user's businessid
            'userid' => Auth::id(), // Get the logged-in user's id
            'operator' => $request->operator,
            'agentno' => $request->agentno,
            'agentname' => $request->agentname,
            'capital' => $request->capital,
            'balance' => $request->balance,
            'service' => $request->service,
            'remarks' => $request->remarks,
            'status' => 'Active',
        ]);

        return redirect()->back()->with('success', __('Agent added successfully.'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $wakalaInfo = WakalaInfo::forCurrentBusiness()->find($id); // was unscoped

        if (!$wakalaInfo) {
            return redirect()->back()->with('error', __('Agent not found.'));
        }

        //return view('backend.wakala.edit', compact('wakalaInfo'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(WakalaAgentRequest $request, $id)
    {
        // Validate the request data

        $wakalaInfo = WakalaInfo::forCurrentBusiness()->find($id); // was unscoped

        if (!$wakalaInfo) {
            return redirect()->back()->with('error', __('Agent not found.'));
        }

        // Update the existing WakalaInfo record
        $old = $wakalaInfo->only(['operator', 'agentno', 'agentname', 'capital', 'balance', 'service']);

        $wakalaInfo->update([
            'operator' => $request->operator,
            'agentno' => $request->agentno,
            'agentname' => $request->agentname,
            'capital' => $request->capital,
            'balance' => $request->balance,
            'service' => $request->service,
            'remarks' => $request->remarks,
        ]);

        app(AuditLogger::class)->log('wakala.agent_updated', $wakalaInfo, $old, $wakalaInfo->only(array_keys($old)));

        return redirect()->back()->with('success', __('Agent updated successfully.'));
    }


    /**
     * Increase / reduce an agent's capital (and float balance when type = Float).
     * Fixed: null dereference before the "not found" check, unscoped lookup,
     * and the read-modify-write race (row is now locked).
     */
    public function capital(WakalaCapitalRequest $request, $id)
    {
        $businessid = $this->businessId();

        $result = DB::transaction(function () use ($request, $id, $businessid) {
            $wakalaInfo = WakalaInfo::forBusiness($businessid)->whereKey($id)->lockForUpdate()->first();
            if (! $wakalaInfo) {
                return null;
            }

            $old = $wakalaInfo->only(['capital', 'balance']);
            $capital = (float) $wakalaInfo->capital;
            $balance = (float) $wakalaInfo->balance;
            $amount = (float) $request->amount;

            if ($request->action == 'increment') {
                $capital += $amount;
                if ($request->type == 'Float') { $balance += $amount; }
            } elseif ($request->action == 'reduce') {
                $capital -= $amount;
                if ($request->type == 'Float') { $balance -= $amount; }
            }

            $wakalaInfo->update([
                'capital' => $capital,
                'balance' => LegacyMoney::round($balance),
            ]);

            return [$wakalaInfo, $old];
        });

        if ($result === null) {
            return redirect()->back()->with('error', __('Agent not found.'));
        }

        [$wakalaInfo, $old] = $result;
        app(AuditLogger::class)->log('wakala.capital_changed', $wakalaInfo, $old, $wakalaInfo->only(['capital', 'balance']), ['action' => $request->action, 'type' => $request->type, 'amount' => $request->amount]);

        return redirect()->back()->with('success', __('Agent capital updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $wakalaInfo = WakalaInfo::forCurrentBusiness()->find($id); // was unscoped

        if (!$wakalaInfo) {
            return redirect()->back()->with('error', __('Agent not found.'));
        }

        $wakalaInfo->delete();
        app(AuditLogger::class)->log('wakala.agent_deleted', $wakalaInfo, $wakalaInfo->toArray());

        return redirect()->route('wakala.info')->with('success', __('Agent deleted successfully.'));
    }
}
