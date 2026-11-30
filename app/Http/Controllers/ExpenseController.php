<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Dropdown;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon; // Import Carbon for date handling

class ExpenseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $period = "Current month";
        $businessId = Auth::user()->businessid;

        // Retrieve all expenses for the logged-in user's business
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        $expenses = Expense::where('businessid', $businessId)
                    ->whereMonth('expdate', $currentMonth)
                    ->whereYear('expdate', $currentYear)
                    ->orderBy('expdate', 'desc')
                    ->get();

        // Get dropdowns for 'Reason' category
        $Dropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Reason'])
            ->orderBy('keyword', 'asc')
            ->get();
        $dropdownCount = $Dropdowns->count(); // Count dropdowns

        return view('backend.expense.index', [
            'expenses' => $expenses,
            'Dropdowns' => $Dropdowns,
            'dropdownCount' => $dropdownCount,
            'period' => $period,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $businessId = Auth::user()->businessid;

        // Retrieve categories and items for dropdowns
        $Dropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Reason'])
            ->orderBy('keyword', 'asc')
            ->get();
        $dropdownCount = $Dropdowns->count(); // Count dropdowns

        return view('backend.expense.add', [
            'Dropdowns' => $Dropdowns,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validate incoming request data
        $validatedData = $request->validate([
            'category' => 'required|integer|min:1',
            'expensename' => 'required|string|max:255',
            'qnty' => 'required|integer|min:1',
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date',
            'remarks' => 'nullable|string|max:1000',
        ]);

        //dd($request);

        // Step 2: Begin database transaction for atomicity
        DB::beginTransaction();

        //Get transaction ID
        $orderno = '00000000';

        try {
             // Create a new expense record
            $expense = Expense::create(array_merge($validatedData, [
                'businessid' => Auth::user()->businessid,
                'userid' => Auth::id(),
                'category' => $request->input('category'),
                'orderno' => $orderno,
                'itemid' => $request->input('category'),
                'expensename' => $request->input('expensename'),
                'qnty' => $request->input('qnty'),
                'unit' => '',
                'amount' => $request->input('amount'),
                'remarks' => $request->input('remarks'),
                'approval' => 'Accepted', 
                'status' => 'Clpsed', 
                'expdate' => Carbon::parse($request->input('date')), // Store transdate in created_at
            ]));

            // Generate businessid in the format MB + 6-digit user ID
            $expense->orderno = '24' . str_pad($expense->id, 6, '0', STR_PAD_LEFT);
            $expense->save();  // Save the updated businessid

            // Step 5: Commit the transaction
            DB::commit();

            // Step 6: Redirect with success message
            return redirect()->route('expense.index')->with('success', 'Expense recorded successfully!');

        } catch (\Exception $e) {
            // Rollback the transaction in case of any failure
            DB::rollBack();
            //dd($e->getMessage());
            // Return back with the error message
            return back()->withErrors(['error' => 'An error occurred: ' . $e->getMessage()]);
        }
    }

    public function store_easy(Request $request)
    {
        // Validate incoming request data
        $validatedData = $request->validate([
            'expensename' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date',
        ]);

        //dd($request);

        // Step 2: Begin database transaction for atomicity
        DB::beginTransaction();

        //Get transaction ID
        $orderno = '00000000';

        try {
             // Create a new expense record
            $expense = Expense::create(array_merge($validatedData, [
                'businessid' => Auth::user()->businessid,
                'userid' => Auth::id(),
                'category' => 1,
                'orderno' => $orderno,
                'itemid' => 1,
                'expensename' => $request->input('expensename'),
                'qnty' => 1,
                'unit' => '',
                'amount' => $request->input('amount'),
                'remarks' => null,
                'approval' => 'Accepted', 
                'status' => 'Clpsed', 
                'expdate' => Carbon::parse($request->input('date')), // Store transdate in created_at
            ]));

            // Generate businessid in the format MB + 6-digit user ID
            $expense->orderno = '24' . str_pad($expense->id, 6, '0', STR_PAD_LEFT);
            $expense->save();  // Save the updated businessid

            // Step 5: Commit the transaction
            DB::commit();

            // Step 6: Redirect with success message
            return redirect()->back()->with('success', 'Expense recorded successfully!');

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
    public function show(Expense $expense)
    {
        $this->authorize('view', $expense);

        return view('backend.expense.show', compact('expense'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        //$this->authorize('update', $expense);

        $businessId = Auth::user()->businessid;

        // Get product details
        $expenses = Expense::where('businessid', $businessId)
            ->where('id', $id)
            ->first();

       // Get dropdowns for 'Reason' category
        $Dropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Reason'])
            ->orderBy('keyword', 'asc')
            ->get();
        $dropdownCount = $Dropdowns->count(); // Count dropdowns

        return view('backend.expense.edit', [
            'expenses' => $expenses,
            'Dropdowns' => $Dropdowns,
            'dropdownCount' => $dropdownCount,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update($id, Request $request)
    {
        //$this->authorize('update', $expense);

        // Validate incoming request data
        $validatedData = $request->validate([
            'category' => 'required|string|max:255',
            'expensename' => 'required|string|max:255',
            'qnty' => 'required|integer|min:1',
            'amount' => 'required|numeric|min:0',
            'remarks' => 'nullable|string|max:1000',
        ]);

        // Find the expense by ID and check if it belongs to the user's business
        $expense = Expense::where('id', $id)
            ->where('businessid', Auth::user()->businessid)
            ->firstOrFail();

        // Update the expense with the request data
        $expense->update([
            'category' => $request->input('category'),
            'expensename' => $request->input('expensename'),
            'qnty' => $request->input('qnty'),
            'amount' => $request->input('amount'),
            'remarks' => $request->input('remarks'),
            'userid' => Auth::id(), // Optionally update the user ID if it represents the last user to modify
        ]);

        return redirect()->route('expense.index')->with('success', 'Expense updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        //$this->authorize('delete', $expense);

         // Find the product by ID and check if it belongs to the user's business
        $expense = Expense::where('id', $id)
            ->where('businessid', Auth::user()->businessid)
            ->firstOrFail();

        // Attempt to delete the product
        $expense->delete();

        return redirect()->route('expense.index')->with('success', 'Expense deleted successfully.');
    }

    /**
     * Filter a listing of the resource.
     */
    public function filter(Request $request)
    {
         // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;
        $period = "Today";

        // Get dropdowns for 'Reason' category
        $Dropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Reason'])
            ->orderBy('keyword', 'asc')
            ->get();
        $dropdownCount = $Dropdowns->count(); // Count dropdowns

        if ($request->has('period')) {
            $key = $request->input('period');
            //dd($key);
            $today = Carbon::today();

            $query = Expense::where('businessid', $businessId)
                    ->orderBy('expdate', 'desc');

            switch ($key) {
                case 'TD': // Today
                    $query->whereDate('expdate', $today);
                    $period = "Today";
                    break;
                case 'LD': // Yesterday
                    $query->whereDate('expdate', $today->copy()->subDay());
                    $period = "Yesterday";
                    break;
                case 'CW': // Current Week
                    $query->whereBetween('expdate', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek()
                    ]);
                    $period = "Current Week";
                    break;
                case 'LW': // Last Week
                    $query->whereBetween('expdate', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek()
                    ]);
                    $period = "Last Week";
                    break;
                case 'CM': // Current Month
                    $query->whereBetween('expdate', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth()
                    ]);
                    $period = "Current Month";
                    break;
                case 'LM': // Last Month
                    $query->whereBetween('expdate', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth()
                    ]);
                    $period = "Last Month";
                    break;
                case 'CY': // Current Year
                    $query->whereBetween('expdate', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear()
                    ]);
                    $period = "Current Year";
                    break;
                case 'LY': // Last Year
                    $query->whereBetween('expdate', [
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

            $expenses = $query->get();

        } else if ($request->has('stdate') && $request->has('endate')) {
            $stdate = $request->input('stdate');
            $endate = $request->input('endate');
            $period = "From ".$stdate." To ".$endate;
            $startDate = Carbon::parse($request->input('stdate'))->startOfDay();
            $endDate = Carbon::parse($request->input('endate'))->endOfDay();

            // Fetch expenses created today for the logged-in user's businessid
            $expenses = Expense::where('businessid', $businessId)
                ->whereBetween('expdate', [$startDate, $endDate])
                ->get();

        } else if ($request->has('transdate')) {
            $transdate = $request->input('transdate');
            $period = "As of ".$transdate;
            $Date = Carbon::parse($request->input('transdate'))->startOfDay();

            // Fetch expenses created today for the logged-in user's businessid
            $expenses = Expense::where('businessid', $businessId)
                ->whereDate('transdate', $Date)
                ->get();
        } else {
            // Fetch expenses created today for the logged-in user's businessid
             $expenses = Expense::where('businessid', $businessId)
                 ->whereDate('transdate', Carbon::today())
                ->get();
        }

        
        return view('backend.expense.index', [
            'expenses' => $expenses,
            'Dropdowns' => $Dropdowns,
            'dropdownCount' => $dropdownCount,
            'period' => $period,
        ]);
    }
}
