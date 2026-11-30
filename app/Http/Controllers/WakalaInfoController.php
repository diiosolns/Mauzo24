<?php

namespace App\Http\Controllers;

use App\Models\WakalaInfo;
use Illuminate\Http\Request;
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
        $businessId = Auth::user()->businessid;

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
            'operator' => 'required|string|max:255',
            'agentno' => 'required|string|max:255',
            'agentname' => 'required|string|max:255',
            'capital' => 'required|numeric',
            'balance' => 'required|numeric',
            'service' => 'required|string|max:255',
            'remarks' => 'nullable|string',
        ]);

        // Create a new WakalaInfo
        WakalaInfo::create([
            'businessid' => Auth::user()->businessid, // Get the logged-in user's businessid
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

        return redirect()->back()->with('success', 'Agent added successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $wakalaInfo = WakalaInfo::find($id);

        if (!$wakalaInfo) {
            return redirect()->back()->with('error', 'Agent not found.');
        }

        //return view('backend.wakala.edit', compact('wakalaInfo'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        // Validate the request data
        $request->validate([
            'operator' => 'required|string|max:255',
            'agentno' => 'required|string|max:255',
            'agentname' => 'required|string|max:255',
            'capital' => 'required|numeric',
            'balance' => 'required|numeric',
            'service' => 'required|string|max:255',
            'remarks' => 'nullable|string',
        ]);

        $wakalaInfo = WakalaInfo::find($id);

        if (!$wakalaInfo) {
            return redirect()->back()->with('error', 'Agent not found.');
        }

        // Update the existing WakalaInfo record
        $wakalaInfo->update([
            'operator' => $request->operator,
            'agentno' => $request->agentno,
            'agentname' => $request->agentname,
            'capital' => $request->capital,
            'balance' => $request->balance,
            'service' => $request->service,
            'remarks' => $request->remarks,
        ]);

        return redirect()->back()->with('success', 'Agent updated successfully.');
    }


    /**
     * Update Capital the specified resource in storage.
     */
    public function capital(Request $request, $id)
    {

        // Validate the request data
        $request->validate([
            'type' => 'required|string|max:255',
            'amount' => 'required|numeric',
            'action' => 'required|string|max:255',
        ]);
        //dd($request);

        $wakalaInfo = WakalaInfo::find($id);
        $capital =  $wakalaInfo->capital;
        $balance =  $wakalaInfo->balance;

        if (!$wakalaInfo) {
            return redirect()->back()->with('error', 'Agent not found.');
        }

        if($request->action == "increment") {
            $capital += $request->amount;
            if($request->type == "Float") { $balance += $request->amount; } 
        } else if($request->action == "reduce") {
            $capital -= $request->amount;
            if($request->type == "Float") { $balance -= $request->amount; } 
        }

        // Update the capital and balance
        $wakalaInfo->update([
            'capital' => $capital,
            'balance' => $balance,
        ]);

        return redirect()->back()->with('success', 'Agent capital updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $wakalaInfo = WakalaInfo::find($id);

        if (!$wakalaInfo) {
            return redirect()->back()->with('error', 'Agent not found.');
        }

        $wakalaInfo->delete();

        return redirect()->route('wakala.info')->with('success', 'Agent deleted successfully.');
    }
}
