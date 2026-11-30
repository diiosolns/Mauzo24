<?php

namespace App\Http\Controllers;

use App\Models\BankTrans;
use App\Models\BankInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon; // Import Carbon for date handling

class BankTransController extends Controller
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
        $transactions = BankTrans::where('businessid', $businessId)
            ->whereDate('created_at', Carbon::today())
            ->with('account')  // Eager load the BankInfo relation
            ->get();

        $BankInfos = BankInfo::where('businessid', $businessId)
            ->get();

        //$transactions = BankTrans::with('BankInfo')->get();
        //$BankInfos = BankInfo::All();

        // Calculate total cash-in and cash-out
        $totalWithdraw = $transactions->where('type', 'Withdraw')->sum('amount');
        $totalDeposite = $transactions->where('type', 'Deposite')->sum('amount');
        $TotalBalance = $BankInfos->sum('balance');

        return view('backend.banking.index', [
            'transactions' => $transactions,
            'totalWithdraw' => $totalWithdraw,
            'totalDeposite' => $totalDeposite,
            'BankInfos' => $BankInfos,
            'TotalBalance' => $TotalBalance,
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
            'accid' => 'required|integer',
            'amount' => 'required|numeric',
            'type' => 'required|string|in:Deposite,Withdraw',
            'remarks' => 'nullable|string',
        ]);

        //dd($request);

        // Get the agent's balance from banking_info
        $BankInfo = BankInfo::find($request->input('accid'));

        // Check if it's a Cash-In transaction and validate the balance
        if ($request->input('type') === 'Withdraw') {
            if ($BankInfo->balance < $request->input('amount')) {
                // If balance is insufficient, redirect back with an error
                return redirect()->back()->with('error', 'Transaction amount exceeds the account balance.');
            }

            // Update agent's balance for Cash-In (subtract amount)
            $BankInfo->balance -= $request->input('amount');
        }

        // If it's a Cash-Out transaction, increase the agent's balance
        if ($request->input('type') === 'Deposite') {
            // Update agent's balance for Cash-Out (add amount)
            $BankInfo->balance += $request->input('amount');
        }

        // Save the updated balance
        $BankInfo->save();

        // Proceed to create the transaction
        BankTrans::create([
            'businessid' => Auth::user()->businessid, // Get the logged-in user's businessid
            'userid' => Auth::id(), // Get the logged-in user's id
            'accid' => $request->input('accid'),
            'amount' => $request->input('amount'),
            'type' => $request->input('type'),
            'remarks' => $request->input('remarks'),
            'status' => 'Active',
            'transdate' => $request->input('transdate'),
        ]);

        // Redirect back with success message
        return redirect()->route('banking.index')->with('success', 'Transaction added successfully');
    }



    /**
     * Display the specified resource.
     */
    public function show(BankTrans $BankTrans)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(BankTrans $BankTrans)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, BankTrans $BankTrans)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BankTrans $BankTrans)
    {
        //dd($BankTrans);
        // Retrieve the agent's information
        $BankInfo = BankInfo::find($BankTrans->accid);
//dd($BankTrans->accid);
        // Check the type of transaction and update the balance accordingly
        if ($BankTrans->type === 'Withdraw') {
            // If it's a Cash-In transaction, add the amount back to the agent's balance
            $BankInfo->balance += $BankTrans->amount;
        }

        if ($BankTrans->type === 'Deposite') {
            // If it's a Cash-Out transaction, subtract the amount from the agent's balance
            if ($BankInfo->balance >= $BankTrans->amount) {
                $BankInfo->balance -= $BankTrans->amount;
            } else {
                // If for some reason the balance is insufficient to subtract, give an error (optional)
                return redirect()->back()->with('error', 'Insufficient balance to undo the deposite transaction.');
            }
        }

        // Save the updated agent balance
        $BankInfo->save();

        // Now delete the transaction
        $BankTrans->delete();

        // Redirect with a success message
        return redirect()->route('banking.transactions')->with('success', 'Transaction deleted successfully.');
    }


    /**
     * Filter a listing of the resource.
     */
    public function filter(Request $request)
    {
         // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;
        $period = "Today";

        $BankInfos = BankInfo::where('businessid', $businessId)
            ->get();

        if ($request->has('period')) {
            $key = $request->input('period');
            //dd($key);

            $today = Carbon::today();
            $query = BankTrans::where('businessid', $businessId)
                        ->with('BankInfo') ; // Eager load the BankInfo relation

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
            $transactions = BankTrans::where('businessid', $businessId)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->with('BankInfo')  // Eager load the BankInfo relation
                ->get();
        } else if ($request->has('transdate')) {
            $transdate = $request->input('transdate');
            $period = "As of ".$transdate;
            $Date = Carbon::parse($request->input('transdate'))->startOfDay();

            // Fetch transactions created today for the logged-in user's businessid
            $transactions = BankTrans::where('businessid', $businessId)
                ->whereDate('created_at', $Date)
                ->with('BankInfo')  // Eager load the BankInfo relation
                ->get();
        } else {
            // Fetch transactions created today for the logged-in user's businessid
            $transactions = BankTrans::where('businessid', $businessId)
                ->whereDate('created_at', Carbon::today())
                ->with('BankInfo')  // Eager load the BankInfo relation
                ->get();
        }

        // Calculate total cash-in and cash-out
        $totalWithdraw = $transactions->where('type', 'Withdraw')->sum('amount');
        $totalDeposite = $transactions->where('type', 'Deposite')->sum('amount');
        $TotalBalance = $BankInfos->sum('balance');

        return view('backend.banking.index', [
            'transactions' => $transactions,
            'totalWithdraw' => $totalWithdraw,
            'totalDeposite' => $totalDeposite,
            'BankInfos' => $BankInfos,
            'TotalBalance' => $TotalBalance,
            'period' => $period,
        ]);
    }
}
