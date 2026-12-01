<?php

namespace App\Http\Controllers;

use App\Http\Requests\Finance\ExpenseRequest;
use App\Models\Dropdown;
use App\Models\Expense;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\TransactionNumber;
use App\Support\Legacy\LegacyStatus;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB; // Import Carbon for date handling

class ExpenseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $period = 'Current month';
        $businessId = $this->businessId();

        // Retrieve all expenses for the logged-in user's business
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        $expenses = Expense::countable()->where('businessid', $businessId)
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
        $businessId = $this->businessId();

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
     * Store a newly created expense.
     * Fixed: status was written as the typo 'Clpsed'; raw exception text was shown.
     */
    public function store(ExpenseRequest $request)
    {
        try {
            $expense = DB::transaction(function () use ($request) {
                $expense = Expense::create([
                    'businessid' => $this->businessId(),
                    'userid' => Auth::id(),
                    'category' => $request->input('category'),
                    'orderno' => TransactionNumber::PLACEHOLDER,
                    'itemid' => $request->input('category'),
                    'expensename' => $request->input('expensename'),
                    'qnty' => $request->input('qnty'),
                    'unit' => '',
                    'amount' => $request->input('amount'),
                    'remarks' => $request->input('remarks'),
                    // Phase 3: self-approved only when the recorder may approve expenses.
                    'approval' => $this->can('expenses.approve') ? 'Accepted' : 'Pending',
                    'status' => LegacyStatus::CLOSED,
                    'expdate' => Carbon::parse($request->input('date')),
                ]);
                TransactionNumber::assign($expense, 'orderno');
                if ($request->filled('account_id')) {
                    app(\App\Services\Finance\ExpenseOperations::class)->postToAccount($expense, (int) $request->input('account_id'));
                }

                return $expense;
            });
        } catch (\App\Services\Finance\InsufficientBalance $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return $this->failed($e);
        }

        app(AuditLogger::class)->log('expense.created', $expense, new: $expense->only(['orderno', 'expensename', 'amount', 'account_id']));

        return redirect()->route('expense.index')->with('success', __('Expense recorded successfully!'));
    }

    public function store_easy(Request $request)
    {
        $request->validate([
            'expensename' => 'required|string|max:100',
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date',
        ]);

        try {
            $expense = DB::transaction(function () use ($request) {
                $expense = Expense::create([
                    'businessid' => $this->businessId(),
                    'userid' => Auth::id(),
                    'category' => 1,
                    'orderno' => TransactionNumber::PLACEHOLDER,
                    'itemid' => 1,
                    'expensename' => $request->input('expensename'),
                    'qnty' => 1,
                    'unit' => '',
                    'amount' => $request->input('amount'),
                    'remarks' => null,
                    // Phase 3: self-approved only when the recorder may approve expenses.
                    'approval' => $this->can('expenses.approve') ? 'Accepted' : 'Pending',
                    'status' => LegacyStatus::CLOSED,
                    'expdate' => Carbon::parse($request->input('date')),
                ]);
                TransactionNumber::assign($expense, 'orderno');

                return $expense;
            });
        } catch (\Throwable $e) {
            return $this->failed($e);
        }

        app(AuditLogger::class)->log('expense.created', $expense, new: $expense->only(['orderno', 'expensename', 'amount']) + ['mode' => 'easy']);

        return redirect()->back()->with('success', __('Expense recorded successfully!'));
    }

    /**
     * There is no expense detail view; the old code called an undefined policy
     * (always 403/500) and a missing view. Redirect to the editor instead.
     */
    public function show($id)
    {
        $expense = Expense::forCurrentBusiness()->findOrFail($id);

        return redirect()->route('expense.edit', $expense->id);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        //$this->authorize('update', $expense);

        $businessId = $this->businessId();

        // Get product details
        $expenses = Expense::countable()->where('businessid', $businessId)
            ->where('id', $id)
            ->firstOrFail();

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
    public function update(ExpenseRequest $request, $id)
    {
        $expense = Expense::forCurrentBusiness()->findOrFail($id);
        $old = $expense->only(['category', 'expensename', 'qnty', 'amount', 'remarks']);

        $expense->update([
            'category' => $request->input('category'),
            'expensename' => $request->input('expensename'),
            'qnty' => $request->input('qnty'),
            'amount' => $request->input('amount'),
            'remarks' => $request->input('remarks'),
            'userid' => Auth::id(), // last user to modify (legacy behaviour)
        ]);

        app(AuditLogger::class)->log('expense.updated', $expense, $old, $expense->only(array_keys($old)));

        return redirect()->route('expense.index')->with('success', __('Expense updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    /** Phase 5: deleting an expense reverses it (row kept with status Reversed; account payment returned). */
    public function destroy(Request $request, $id)
    {
        $expense = Expense::forCurrentBusiness()->findOrFail($id);
        try {
            app(\App\Services\Finance\ExpenseOperations::class)->reverse($expense, $request->user(), trim((string) $request->input('reason')) ?: 'Deleted from the expenses list');
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('expense.index')->with('success', __('Expense reversed; it is kept for audit and no longer counted.'));
    }

    /**
     * Filter a listing of the resource.
     */
    public function filter(Request $request)
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();
        $period = 'Today';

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

            $query = Expense::countable()->where('businessid', $businessId)
                ->orderBy('expdate', 'desc');

            switch ($key) {
                case 'TD': // Today
                    $query->whereDate('expdate', $today);
                    $period = 'Today';
                    break;
                case 'LD': // Yesterday
                    $query->whereDate('expdate', $today->copy()->subDay());
                    $period = 'Yesterday';
                    break;
                case 'CW': // Current Week
                    $query->whereBetween('expdate', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek(),
                    ]);
                    $period = 'Current Week';
                    break;
                case 'LW': // Last Week
                    $query->whereBetween('expdate', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek(),
                    ]);
                    $period = 'Last Week';
                    break;
                case 'CM': // Current Month
                    $query->whereBetween('expdate', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth(),
                    ]);
                    $period = 'Current Month';
                    break;
                case 'LM': // Last Month
                    $query->whereBetween('expdate', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth(),
                    ]);
                    $period = 'Last Month';
                    break;
                case 'CY': // Current Year
                    $query->whereBetween('expdate', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear(),
                    ]);
                    $period = 'Current Year';
                    break;
                case 'LY': // Last Year
                    $query->whereBetween('expdate', [
                        $today->copy()->subYear()->startOfYear(),
                        $today->copy()->subYear()->endOfYear(),
                    ]);
                    $period = 'Last Year';
                    break;
                case 'LT': // Life Time (all records)
                    // No date filter needed, returns all records
                    $period = 'Life Time (all records)';
                    break;
            }

            $expenses = $query->get();

        } elseif ($request->has('stdate') && $request->has('endate')) {
            $stdate = $request->input('stdate');
            $endate = $request->input('endate');
            $period = 'From '.$stdate.' To '.$endate;
            $startDate = Carbon::parse($request->input('stdate'))->startOfDay();
            $endDate = Carbon::parse($request->input('endate'))->endOfDay();

            // Fetch expenses created today for the logged-in user's businessid
            $expenses = Expense::countable()->where('businessid', $businessId)
                ->whereBetween('expdate', [$startDate, $endDate])
                ->get();

        } elseif ($request->has('transdate')) {
            $transdate = $request->input('transdate');
            $period = 'As of '.$transdate;
            $Date = Carbon::parse($request->input('transdate'))->startOfDay();

            // Fetch expenses created today for the logged-in user's businessid
            $expenses = Expense::countable()->where('businessid', $businessId)
                ->whereDate('expdate', /* was non-existent column transdate */ $Date)
                ->get();
        } else {
            // Fetch expenses created today for the logged-in user's businessid
            $expenses = Expense::countable()->where('businessid', $businessId)
                ->whereDate('expdate', /* was non-existent column transdate */ Carbon::today())
                ->get();
        }

        return view('backend.expense.index', [
            'expenses' => $expenses,
            'Dropdowns' => $Dropdowns,
            'dropdownCount' => $dropdownCount,
            'period' => $period,
        ]);
    }

    /**
     * Phase 3: approve an expense recorded by someone without expenses.approve.
     */
    public function approve($id)
    {
        $expense = Expense::forCurrentBusiness()->findOrFail($id);
        if ($expense->approval === 'Accepted') {
            return back()->with('success', __('Expense was already approved.'));
        }
        if ((int) $expense->userid === (int) Auth::id()) {
            return back()->with('error', __('You cannot approve an expense you recorded yourself.'));
        }

        $old = $expense->approval;
        $expense->update(['approval' => 'Accepted']);
        app(AuditLogger::class)->log('expense.approved', $expense, ['approval' => $old], ['approval' => 'Accepted']);

        return back()->with('success', __('Expense approved.'));
    }
}
