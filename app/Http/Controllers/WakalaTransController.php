<?php

namespace App\Http\Controllers;

use App\Models\WakalaTrans;
use App\Models\WakalaInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon; // Import Carbon for date handling

class WakalaTransController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $period = "Today";
        // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;

        // Fetch transactions created today for the logged-in user's businessid
        $transactions = WakalaTrans::where('businessid', $businessId)
            ->whereDate('created_at', Carbon::today())
            ->with('wakalainfo')  // Eager load the WakalaInfo relation
            ->get();

        $wakalainfos = WakalaInfo::where('businessid', $businessId)
            ->get();

        //$transactions = WakalaTrans::with('wakalainfo')->get();
        //$wakalainfos = WakalaInfo::All();

        // Calculate total cash-in and cash-out
        $totalCashIn = $transactions->where('type', 'Cash-In')->sum('amount');
        $totalCashOut = $transactions->where('type', 'Cash-Out')->sum('amount');
        $Capital = $wakalainfos->sum('capital');
        $TotalFloat = $wakalainfos->sum('balance');

        return view('backend.wakala.transactions', [
            'transactions' => $transactions,
            'totalCashIn' => $totalCashIn,
            'totalCashOut' => $totalCashOut,
            'wakalainfos' => $wakalainfos,
            'Capital' => $Capital,
            'TotalFloat' => $TotalFloat,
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
            'transdate' => 'required|date',
            'agentid' => 'required|integer',
            'phone' => 'nullable|string|max:20',
            'amount' => 'required|numeric',
            'type' => 'required|string|in:Cash-In,Cash-Out',
            'remarks' => 'nullable|string',
        ]);

        // Get the agent's balance from wakala_info
        $wakalaInfo = WakalaInfo::find($request->input('agentid'));

        // Check if it's a Cash-In transaction and validate the balance
        if ($request->input('type') === 'Cash-In') {
            if ($wakalaInfo->balance < $request->input('amount')) {
                // If balance is insufficient, redirect back with an error
                return redirect()->back()->with('error', 'Transaction amount exceeds the agent balance.');
            }

            // Update agent's balance for Cash-In (subtract amount)
            $wakalaInfo->balance -= $request->input('amount');
        }

        // If it's a Cash-Out transaction, increase the agent's balance
        if ($request->input('type') === 'Cash-Out') {
            // Update agent's balance for Cash-Out (add amount)
            $wakalaInfo->balance += $request->input('amount');
        }

        // Save the updated balance
        $wakalaInfo->save();

        // Proceed to create the transaction
        WakalaTrans::create([
            'businessid' => Auth::user()->businessid, // Get the logged-in user's businessid
            'userid' => Auth::id(), // Get the logged-in user's id
            'agentid' => $request->input('agentid'),
            'phone' => $request->input('phone'),
            'service' => $wakalaInfo->service, // Get service from wakala_info
            'amount' => $request->input('amount'),
            'type' => $request->input('type'),
            'remarks' => $request->input('remarks'),
            'status' => 'Active',
            'transdate' => $request->input('transdate'),
        ]);

        // Redirect back with success message
        return redirect()->route('wakala.transactions')->with('success', 'Transaction added successfully');
    }



    /**
     * Display the specified resource.
     */
    public function show(WakalaTrans $wakalaTrans)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(WakalaTrans $wakalaTrans)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, WakalaTrans $wakalaTrans)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(WakalaTrans $wakalaTrans)
    {
        // Retrieve the agent's information
        $wakalaInfo = WakalaInfo::find($wakalaTrans->agentid);

        // Check the type of transaction and update the balance accordingly
        if ($wakalaTrans->type === 'Cash-In') {
            // If it's a Cash-In transaction, add the amount back to the agent's balance
            $wakalaInfo->balance += $wakalaTrans->amount;
        }

        if ($wakalaTrans->type === 'Cash-Out') {
            // If it's a Cash-Out transaction, subtract the amount from the agent's balance
            if ($wakalaInfo->balance >= $wakalaTrans->amount) {
                $wakalaInfo->balance -= $wakalaTrans->amount;
            } else {
                // If for some reason the balance is insufficient to subtract, give an error (optional)
                return redirect()->back()->with('error', 'Insufficient balance to undo the Cash-Out transaction.');
            }
        }

        // Save the updated agent balance
        $wakalaInfo->save();

        // Now delete the transaction
        $wakalaTrans->delete();

        // Redirect with a success message
        return redirect()->route('wakala.transactions')->with('success', 'Transaction deleted successfully.');
    }


    /**
     * Filter a listing of the resource.
     */
    public function filter(Request $request)
    {
         // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;
        $period = "Today";

        $wakalainfos = WakalaInfo::where('businessid', $businessId)
            ->get();

        if ($request->has('period')) {
            $key = $request->input('period');
            //dd($key);

            $today = Carbon::today();
            $query = WakalaTrans::where('businessid', $businessId)
                        ->with('wakalainfo') ; // Eager load the WakalaInfo relation

            switch ($key) {
                case 'TD': // Today
                    $query->whereDate('created_at', $today);
                    $period = "Today";
                    break;
                case 'LD': // Yesterday
                    $query->whereDate('created_at', $today->copy()->subDay());
                    $period = "Yesterday";
                    break;
                case 'CW': // Current Week
                    $query->whereBetween('created_at', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek()
                    ]);
                    $period = "Current Week";
                    break;
                case 'LW': // Last Week
                    $query->whereBetween('created_at', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek()
                    ]);
                    $period = "Last Week";
                    break;
                case 'CM': // Current Month
                    $query->whereBetween('created_at', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth()
                    ]);
                    $period = "Current Month";
                    break;
                case 'LM': // Last Month
                    $query->whereBetween('created_at', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth()
                    ]);
                    $period = "Last Month";
                    break;
                case 'CY': // Current Year
                    $query->whereBetween('created_at', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear()
                    ]);
                    $period = "Current Year";
                    break;
                case 'LY': // Last Year
                    $query->whereBetween('created_at', [
                        $today->copy()->subYear()->startOfYear(),
                        $today->copy()->subYear()->endOfYear()
                    ]);
                    $period = "Last Year";
                    break;
                case 'LT': // Life Time (all records)
                    // No date filter needed, returns all records
                    $period = "Life Time (all records)";
                    break;
            }

            $transactions = $query->get();

        } else if ($request->has('stdate') && $request->has('endate')) {
            $stdate = $request->input('stdate');
            $endate = $request->input('endate');
            $period = "From ".$stdate." To ".$endate;
            $startDate = Carbon::parse($request->input('stdate'))->startOfDay();
            $endDate = Carbon::parse($request->input('endate'))->endOfDay();

            // Fetch transactions created today for the logged-in user's businessid
            $transactions = WakalaTrans::where('businessid', $businessId)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->with('wakalainfo')  // Eager load the WakalaInfo relation
                ->get();
        } else if ($request->has('transdate')) {
            $transdate = $request->input('transdate');
            $period = "As of ".$transdate;
            $Date = Carbon::parse($request->input('transdate'))->startOfDay();

            // Fetch transactions created today for the logged-in user's businessid
            $transactions = WakalaTrans::where('businessid', $businessId)
                ->whereDate('created_at', $Date)
                ->with('wakalainfo')  // Eager load the WakalaInfo relation
                ->get();
        } else {
            // Fetch transactions created today for the logged-in user's businessid
            $transactions = WakalaTrans::where('businessid', $businessId)
                ->whereDate('created_at', Carbon::today())
                ->with('wakalainfo')  // Eager load the WakalaInfo relation
                ->get();
        }

        // Calculate total cash-in and cash-out
        $totalCashIn = $transactions->where('type', 'Cash-In')->sum('amount');
        $totalCashOut = $transactions->where('type', 'Cash-Out')->sum('amount');
        $Capital = $wakalainfos->sum('capital');
        $TotalFloat = $wakalainfos->sum('balance');

        return view('backend.wakala.transactions', [
            'transactions' => $transactions,
            'totalCashIn' => $totalCashIn,
            'totalCashOut' => $totalCashOut,
            'wakalainfos' => $wakalainfos,
            'Capital' => $Capital,
            'TotalFloat' => $TotalFloat,
            'period' => $period,
        ]);
    }

}
