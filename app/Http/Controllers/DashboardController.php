<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Customer;
use App\Models\Dropdown;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WakalaTrans;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth; // Import Carbon for date handling

class DashboardController extends Controller
{
    //
    public function index()
    {
        if ($redirect = $this->platformRedirect()) {
            return $redirect;
        }
        if (! $this->can('dashboard.view')) {
            return $this->landingRedirect();
        }
        // Phase 4: owners, managers and anyone with analytics.view get the analytics dashboard.
        if ($this->can('analytics.view')) {
            return app(BusinessDashboardController::class)->page(request());
        }

        //Get business details
        $business = session('business');
        $period = 'Current month';
        // Get the logged-in user's businessid
        $businessId = $this->dashboardBusinessId();
        $role = $this->dashboardRole();

        //dd($business);

        /// WAKALA
        $totalWakalaAmountCurrentMonth = WakalaTrans::countable()->where('businessid', $businessId)
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->sum('amount');
        $wakalaAmount = WakalaTrans::countable()->where('businessid', $businessId)
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->selectRaw('DATE(created_at) as date, SUM(amount) as amount')
            ->groupBy('date')
            ->get();
        $totalWakalaAmount = $wakalaAmount->sum('amount');
        $totalWakalaAmountToday = WakalaTrans::countable()->where('businessid', $businessId)
            ->whereDate('created_at', Carbon::today())
            ->sum('amount');

        /// TRANSACTIONS (SALES &INCOME)
        $totalSalesAmountCurrentMonth = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Income')
            ->whereMonth('transdate', Carbon::now()->month)
            ->whereYear('transdate', Carbon::now()->year)
            ->sum('amounttotal');
        $salesAmount = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Income')
            ->whereMonth('transdate', Carbon::now()->month)
            ->whereYear('transdate', Carbon::now()->year)
            ->selectRaw('DATE(transdate) as date, SUM(amounttotal) as amounttotal')
            ->groupBy('date')
            ->get();
        $totalSalesAmount = $salesAmount->sum('amounttotal');
        $totalSalesAmountToday = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Income')
            ->whereDate('transdate', Carbon::today())
            ->sum('amounttotal');

        /// PURCHASES
        $totalPurchasesAmountCurrentMonth = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Purchase')
            ->whereMonth('transdate', Carbon::now()->month)
            ->whereYear('transdate', Carbon::now()->year)
            ->sum('amounttotal');
        $purchasesAmount = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Purchase')
            ->whereMonth('transdate', Carbon::now()->month)
            ->whereYear('transdate', Carbon::now()->year)
            ->selectRaw('DATE(transdate) as date, SUM(amounttotal) as amounttotal')
            ->groupBy('date')
            ->get();
        $totalPurchasesAmount = $purchasesAmount->sum('amounttotal');
        $totalPurchasesAmountToday = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Purchase')
            ->whereDate('transdate', Carbon::today())
            ->sum('amounttotal');

        /// EXPENSES
        $totalExpensesAmountCurrentMonth = Expense::countable()->where('businessid', $businessId)
            ->whereMonth('expdate', Carbon::now()->month)
            ->whereYear('expdate', Carbon::now()->year)
            ->sum('amount');
        $expensesAmount = Expense::countable()->where('businessid', $businessId)
            ->whereMonth('expdate', Carbon::now()->month)
            ->whereYear('expdate', Carbon::now()->year)
            ->selectRaw('DATE(expdate) as date, SUM(amount) as amount')
            ->groupBy('date')
            ->get();
        $totalExpensesAmount = $expensesAmount->sum('amount');
        $totalExpensesAmountToday = Expense::countable()->where('businessid', $businessId)
            ->whereDate('expdate', Carbon::today())
            ->sum('amount');

        // Get employees
        $Employees = User::where('businessid', $businessId)
            ->get();

        // Calculate the percentage of the month completed
        $currentDay = date('j');
        $totalDaysInMonth = date('t');
        $percentageOfMonth = round(($currentDay / $totalDaysInMonth) * 100, 0);

        // Retrieve categories and items for dropdowns
        $Dropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Reason'])
            ->where('keyword', 'LIKE', '%KWD01%')
            ->orderBy('keyword', 'asc')
            ->get();

        $ServiceDropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Source'])
            ->where('keyword', 'LIKE', '%KWD01%')
            ->orderBy('keyword', 'asc')
            ->get();

        // Get active products
        $Products = Product::where('businessid', $businessId)
            ->whereIn('status', ['Closed'])
            ->where('name', 'LIKE', '%PRD01%')
            ->orderBy('name', 'asc')
            ->get();

        $lastSupplierId = Customer::where('businessid', $businessId)
            ->whereIn('type', ['Supplier'])
            ->whereIn('status', ['Active'])
            ->latest('id')
            ->value('id');

        $lastCustomerId = Customer::where('businessid', $businessId)
            ->whereIn('type', ['Customer'])
            ->whereIn('status', ['Active'])
            ->latest('id')
            ->value('id');

        if ($role === 'admin') {
            return view('backend.admin.dashboard', [
                'totalWakalaAmountCurrentMonth' => $totalWakalaAmountCurrentMonth,
                'totalSalesAmountCurrentMonth' => $totalSalesAmountCurrentMonth,
                'totalPurchasesAmountCurrentMonth' => $totalPurchasesAmountCurrentMonth,
                'totalExpensesAmountCurrentMonth' => $totalExpensesAmountCurrentMonth,
                'period' => $period,
            ]);
        } elseif ($role === 'Owner') {
            return view('backend.owner.dashboard', [
                'totalWakalaAmountCurrentMonth' => $totalWakalaAmountCurrentMonth,
                'totalSalesAmountCurrentMonth' => $totalSalesAmountCurrentMonth,
                'totalPurchasesAmountCurrentMonth' => $totalPurchasesAmountCurrentMonth,
                'totalExpensesAmountCurrentMonth' => $totalExpensesAmountCurrentMonth,
                'Employees' => $Employees,
                'percentageOfMonth' => $percentageOfMonth,
                'period' => $period,

                /*'wakalaAmount' => $wakalaAmount,
                'totalWakalaAmount' => $totalWakalaAmount,
                'salesAmount' => $salesAmount,
                'totalSalesAmount' => $totalSalesAmount,
                'purchasesAmount' => $purchasesAmount,
                'totalPurchasesAmount' => $totalPurchasesAmount,
                'expensesAmount' => $expensesAmount,
                'totalExpensesAmount' => $totalExpensesAmount,*/
            ]);
        } elseif ($role === 'Worker') {
            return view('backend.worker.dashboard', [
                'totalWakalaAmountToday' => $totalWakalaAmountToday,
                'totalSalesAmountToday' => $totalSalesAmountToday,
                'totalPurchasesAmountToday' => $totalPurchasesAmountToday,
                'totalExpensesAmountToday' => $totalExpensesAmountToday,
                'percentageOfMonth' => $percentageOfMonth,
                'period' => $period,
            ]);
        } elseif ($role === 'Worker2') {
            return view('backend.worker2.dashboard', [
                'totalWakalaAmountToday' => $totalWakalaAmountToday,
                'totalSalesAmountToday' => $totalSalesAmountToday,
                'totalPurchasesAmountToday' => $totalPurchasesAmountToday,
                'totalExpensesAmountToday' => $totalExpensesAmountToday,
                'totalSalesAmountCurrentMonth' => $totalSalesAmountCurrentMonth,
                'totalPurchasesAmountCurrentMonth' => $totalPurchasesAmountCurrentMonth,
                'totalExpensesAmountCurrentMonth' => $totalExpensesAmountCurrentMonth,
                'percentageOfMonth' => $percentageOfMonth,
                'period' => $period,
                'Dropdowns' => $Dropdowns,
                'Products' => $Products,
                'lastSupplierId' => $lastSupplierId,
                'lastCustomerId' => $lastCustomerId,
                'ServiceDropdowns' => $ServiceDropdowns,
                'salesAmount' => $salesAmount,
                'purchasesAmount' => $purchasesAmount,
                'expensesAmount' => $expensesAmount,
            ]);
        } else {
            // Unknown/legacy role values previously rendered a blank page.
            return view('backend.worker.dashboard', [
                'totalWakalaAmountToday' => $totalWakalaAmountToday,
                'totalSalesAmountToday' => $totalSalesAmountToday,
                'totalPurchasesAmountToday' => $totalPurchasesAmountToday,
                'totalExpensesAmountToday' => $totalExpensesAmountToday,
                'percentageOfMonth' => $percentageOfMonth,
                'period' => $period,
            ]);
        }

    }

    /**
     * Switch the active business.
     *
     * Previously ANY authenticated user could switch to ANY businessid and then
     * read/write that tenant's data. Membership/ownership is now verified by
     * BusinessContext and every attempt is audited.
     */
    public function switch_business(Request $request, $id)
    {
        try {
            $this->context()->switchTo((string) $id);
        } catch (AuthorizationException $e) {
            abort(403, __('You are not authorised to access this business.'));
        }

        return redirect()->route('dashboard')->with('success', __('Business switched successfully.'));
    }

    /**
     * Show the trends.
     */
    public function analytics($year = null)
    {
        //Get business details
        $business = session('business');
        $period = 'Current Year';
        // Get the logged-in user's businessid
        $businessId = $this->dashboardBusinessId();
        $role = $this->dashboardRole();
        $year = $year ?? Carbon::now()->year;

        //Transaction Years
        $TransYears = Transaction::countable()->where('businessid', $businessId)
            ->selectRaw('DISTINCT YEAR(transdate) as year')
            ->orderBy('year', 'desc')
            ->get();

        //Monthly Amounts
        $salesAmount = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Income')
            ->whereYear('transdate', $year)
            ->selectRaw("DATE_FORMAT(transdate, '%Y-%m') as month, SUM(amounttotal) as amounttotal")
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $PurchasesAmount = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Purchase')
            ->whereYear('transdate', $year)
            ->selectRaw("DATE_FORMAT(transdate, '%Y-%m') as month, SUM(amounttotal) as amounttotal")
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $expensesAmount = Expense::countable()->where('businessid', $businessId)
            ->whereYear('expdate', $year)
            ->selectRaw("DATE_FORMAT(expdate, '%Y-%m') as month, SUM(amount) as amounttotal")
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return view('backend.owner.analytics', [
            'period' => $year,
            'salesAmount' => $salesAmount,
            'PurchasesAmount' => $PurchasesAmount,
            'expensesAmount' => $expensesAmount,
            'TransYears' => $TransYears,
        ]);
    }

    /**
     * Show the second dashboard - Dash 2.
     */
    public function dash2()
    {
        if ($redirect = $this->platformRedirect()) {
            return $redirect;
        }

        //Get business details
        $business = session('business');
        $period = 'Current month';
        // Get the logged-in user's businessid
        $businessId = $this->dashboardBusinessId();
        $role = $this->dashboardRole();

        //dd($business);

        /// WAKALA
        $totalWakalaAmountCurrentMonth = WakalaTrans::countable()->where('businessid', $businessId)
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->sum('amount');
        $wakalaAmount = WakalaTrans::countable()->where('businessid', $businessId)
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->selectRaw('DATE(created_at) as date, SUM(amount) as amount')
            ->groupBy('date')
            ->get();
        $totalWakalaAmount = $wakalaAmount->sum('amount');
        $totalWakalaAmountToday = WakalaTrans::countable()->where('businessid', $businessId)
            ->whereDate('created_at', Carbon::today())
            ->sum('amount');

        /// TRANSACTIONS (SALES &INCOME)
        $totalSalesAmountCurrentMonth = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Income')
            ->whereMonth('transdate', Carbon::now()->month)
            ->whereYear('transdate', Carbon::now()->year)
            ->sum('amounttotal');
        $salesAmount = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Income')
            ->whereMonth('transdate', Carbon::now()->month)
            ->whereYear('transdate', Carbon::now()->year)
            ->selectRaw('DATE(transdate) as date, SUM(amounttotal) as amounttotal')
            ->groupBy('date')
            ->get();
        $totalSalesAmount = $salesAmount->sum('amounttotal');
        $totalSalesAmountToday = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Income')
            ->whereDate('transdate', Carbon::today())
            ->sum('amounttotal');

        /// PURCHASES
        $totalPurchasesAmountCurrentMonth = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Purchase')
            ->whereMonth('transdate', Carbon::now()->month)
            ->whereYear('transdate', Carbon::now()->year)
            ->sum('amounttotal');
        $purchasesAmount = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Purchase')
            ->whereMonth('transdate', Carbon::now()->month)
            ->whereYear('transdate', Carbon::now()->year)
            ->selectRaw('DATE(transdate) as date, SUM(amounttotal) as amounttotal')
            ->groupBy('date')
            ->get();
        $totalPurchasesAmount = $purchasesAmount->sum('amounttotal');
        $totalPurchasesAmountToday = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Purchase')
            ->whereDate('transdate', Carbon::today())
            ->sum('amounttotal');

        /// EXPENSES
        $totalExpensesAmountCurrentMonth = Expense::countable()->where('businessid', $businessId)
            ->whereMonth('expdate', Carbon::now()->month)
            ->whereYear('expdate', Carbon::now()->year)
            ->sum('amount');
        $expensesAmount = Expense::countable()->where('businessid', $businessId)
            ->whereMonth('expdate', Carbon::now()->month)
            ->whereYear('expdate', Carbon::now()->year)
            ->selectRaw('DATE(expdate) as date, SUM(amount) as amount')
            ->groupBy('date')
            ->get();
        $totalExpensesAmount = $expensesAmount->sum('amount');
        $totalExpensesAmountToday = Expense::countable()->where('businessid', $businessId)
            ->whereDate('expdate', Carbon::today())
            ->sum('amount');

        // Get employees
        $Employees = User::where('businessid', $businessId)
            ->get();

        // Calculate the percentage of the month completed
        $currentDay = date('j');
        $totalDaysInMonth = date('t');
        $percentageOfMonth = round(($currentDay / $totalDaysInMonth) * 100, 0);

        // Retrieve categories and items for dropdowns
        $Dropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Reason'])
            ->where('keyword', 'LIKE', '%KWD01%')
            ->orderBy('keyword', 'asc')
            ->get();

        $ServiceDropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Source'])
            ->where('keyword', 'LIKE', '%KWD01%')
            ->orderBy('keyword', 'asc')
            ->get();

        // Get active products
        $Products = Product::where('businessid', $businessId)
            ->whereIn('status', ['Closed'])
            ->where('name', 'LIKE', '%PRD01%')
            ->orderBy('name', 'asc')
            ->get();

        $lastSupplierId = Customer::where('businessid', $businessId)
            ->whereIn('type', ['Supplier'])
            ->whereIn('status', ['Active'])
            ->latest('id')
            ->value('id');

        $lastCustomerId = Customer::where('businessid', $businessId)
            ->whereIn('type', ['Customer'])
            ->whereIn('status', ['Active'])
            ->latest('id')
            ->value('id');

        if ($role === 'admin') {
            return view('backend.admin.dashboard', [
                'totalWakalaAmountCurrentMonth' => $totalWakalaAmountCurrentMonth,
                'totalSalesAmountCurrentMonth' => $totalSalesAmountCurrentMonth,
                'totalPurchasesAmountCurrentMonth' => $totalPurchasesAmountCurrentMonth,
                'totalExpensesAmountCurrentMonth' => $totalExpensesAmountCurrentMonth,
                'period' => $period,
            ]);
        } elseif ($role === 'Worker') {
            return view('backend.worker.dashboard', [
                'totalWakalaAmountToday' => $totalWakalaAmountToday,
                'totalSalesAmountToday' => $totalSalesAmountToday,
                'totalPurchasesAmountToday' => $totalPurchasesAmountToday,
                'totalExpensesAmountToday' => $totalExpensesAmountToday,
                'percentageOfMonth' => $percentageOfMonth,
                'period' => $period,
            ]);
        } elseif ($role === 'Owner') {
            return view('backend.owner.dash2', [
                'totalWakalaAmountToday' => $totalWakalaAmountToday,
                'totalSalesAmountToday' => $totalSalesAmountToday,
                'totalPurchasesAmountToday' => $totalPurchasesAmountToday,
                'totalExpensesAmountToday' => $totalExpensesAmountToday,
                'totalSalesAmountCurrentMonth' => $totalSalesAmountCurrentMonth,
                'totalPurchasesAmountCurrentMonth' => $totalPurchasesAmountCurrentMonth,
                'totalExpensesAmountCurrentMonth' => $totalExpensesAmountCurrentMonth,
                'percentageOfMonth' => $percentageOfMonth,
                'period' => $period,
                'Dropdowns' => $Dropdowns,
                'Products' => $Products,
                'lastSupplierId' => $lastSupplierId,
                'lastCustomerId' => $lastCustomerId,
                'ServiceDropdowns' => $ServiceDropdowns,
                'salesAmount' => $salesAmount,
                'purchasesAmount' => $purchasesAmount,
                'expensesAmount' => $expensesAmount,
            ]);
        } else {
            //
        }
    }

    /**
     * Filter a listing of the resource.
     */
    public function filter(Request $request)
    {
        if ($redirect = $this->platformRedirect()) {
            return $redirect;
        }

        $role = $this->dashboardRole();
        // Get the logged-in user's businessid
        $businessId = $this->dashboardBusinessId();
        $period = 'Today';

        /// WAKALA
        $totalWakalaAmountCurrentMonth_query = WakalaTrans::countable()->where('businessid', $businessId);
        $totalWakalaAmountToday = WakalaTrans::countable()->where('businessid', $businessId)
            ->whereDate('created_at', Carbon::today())
            ->sum('amount');

        /// TRANSACTIONS (SALES &INCOME)
        $totalSalesAmountCurrentMonth_query = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Income');
        $totalSalesAmountToday = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Income')
            ->whereDate('transdate', Carbon::today())
            ->sum('amounttotal');

        /// PURCHASES
        $totalPurchasesAmountCurrentMonth_query = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Purchase');
        $totalPurchasesAmountToday = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Purchase')
            ->whereDate('transdate', Carbon::today())
            ->sum('amounttotal');

        /// EXPENSES
        $totalExpensesAmountCurrentMonth_query = Expense::countable()->where('businessid', $businessId);
        $totalExpensesAmountToday = Expense::countable()->where('businessid', $businessId)
            ->whereDate('expdate', Carbon::today())
            ->sum('amount');

        // Get employees
        $Employees = User::where('businessid', $businessId)
            ->get();

        if ($request->has('period')) {
            $key = $request->input('period');
            //dd($key);
            $today = Carbon::today();

            switch ($key) {
                case 'TD': // Today
                    $totalSalesAmountCurrentMonth_query->whereDate('transdate', $today);
                    $totalPurchasesAmountCurrentMonth_query->whereDate('transdate', $today);
                    $totalExpensesAmountCurrentMonth_query->whereDate('expdate', $today);
                    $totalWakalaAmountCurrentMonth_query->whereDate('created_at', $today);
                    $period = 'Today';
                    break;
                case 'LD': // Yesterday
                    $totalSalesAmountCurrentMonth_query->whereDate('transdate', $today->copy()->subDay());
                    $totalPurchasesAmountCurrentMonth_query->whereDate('transdate', $today->copy()->subDay());
                    $totalExpensesAmountCurrentMonth_query->whereDate('expdate', $today->copy()->subDay());
                    $totalWakalaAmountCurrentMonth_query->whereDate('created_at', $today->copy()->subDay());
                    $period = 'Yesterday';
                    break;
                case 'CW': // Current Week
                    $totalSalesAmountCurrentMonth_query->whereBetween('transdate', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek(),
                    ]);
                    $totalPurchasesAmountCurrentMonth_query->whereBetween('transdate', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek(),
                    ]);
                    $totalExpensesAmountCurrentMonth_query->whereBetween('expdate', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek(),
                    ]);
                    $totalWakalaAmountCurrentMonth_query->whereBetween('created_at', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek(),
                    ]);
                    $period = 'Current Week';
                    break;
                case 'LW': // Last Week
                    $totalSalesAmountCurrentMonth_query->whereBetween('transdate', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek(),
                    ]);
                    $totalPurchasesAmountCurrentMonth_query->whereBetween('transdate', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek(),
                    ]);
                    $totalExpensesAmountCurrentMonth_query->whereBetween('expdate', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek(),
                    ]);
                    $totalWakalaAmountCurrentMonth_query->whereBetween('created_at', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek(),
                    ]);
                    $period = 'Last Week';
                    break;
                case 'CM': // Current Month
                    $totalSalesAmountCurrentMonth_query->whereBetween('transdate', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth(),
                    ]);
                    $totalPurchasesAmountCurrentMonth_query->whereBetween('transdate', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth(),
                    ]);
                    $totalExpensesAmountCurrentMonth_query->whereBetween('expdate', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth(),
                    ]);
                    $totalWakalaAmountCurrentMonth_query->whereBetween('created_at', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth(),
                    ]);
                    $period = 'Current Month';
                    break;
                case 'LM': // Last Month
                    $totalSalesAmountCurrentMonth_query->whereBetween('transdate', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth(),
                    ]);
                    $totalPurchasesAmountCurrentMonth_query->whereBetween('transdate', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth(),
                    ]);
                    $totalExpensesAmountCurrentMonth_query->whereBetween('expdate', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth(),
                    ]);
                    $totalWakalaAmountCurrentMonth_query->whereBetween('created_at', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth(),
                    ]);
                    $period = 'Last Month';
                    break;
                case 'CY': // Current Year
                    $totalSalesAmountCurrentMonth_query->whereBetween('transdate', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear(),
                    ]);
                    $totalPurchasesAmountCurrentMonth_query->whereBetween('transdate', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear(),
                    ]);
                    $totalExpensesAmountCurrentMonth_query->whereBetween('expdate', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear(),
                    ]);
                    $totalWakalaAmountCurrentMonth_query->whereBetween('created_at', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear(),
                    ]);
                    $period = 'Current Year';
                    break;
                case 'LY': // Last Year
                    $totalSalesAmountCurrentMonth_query->whereBetween('transdate', [
                        $today->copy()->subYear()->startOfYear(),
                        $today->copy()->subYear()->endOfYear(),
                    ]);
                    $totalPurchasesAmountCurrentMonth_query->whereBetween('transdate', [
                        $today->copy()->subYear()->startOfYear(),
                        $today->copy()->subYear()->endOfYear(),
                    ]);
                    $totalExpensesAmountCurrentMonth_query->whereBetween('expdate', [
                        $today->copy()->subYear()->startOfYear(),
                        $today->copy()->subYear()->endOfYear(),
                    ]);
                    $totalWakalaAmountCurrentMonth_query->whereBetween('created_at', [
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

            $totalWakalaAmountCurrentMonth = $totalWakalaAmountCurrentMonth_query->sum('amount');
            $totalSalesAmountCurrentMonth = $totalSalesAmountCurrentMonth_query->sum('amounttotal');
            $totalPurchasesAmountCurrentMonth = $totalPurchasesAmountCurrentMonth_query->sum('amounttotal');
            $totalExpensesAmountCurrentMonth = $totalExpensesAmountCurrentMonth_query->sum('amount');

        } elseif ($request->has('stdate') && $request->has('endate')) {
            $stdate = $request->input('stdate');
            $endate = $request->input('endate');
            $period = 'From '.$stdate.' To '.$endate;
            $startDate = Carbon::parse($request->input('stdate'))->startOfDay();
            $endDate = Carbon::parse($request->input('endate'))->endOfDay();

            // Fetch data for the logged-in user's businessid
            /// WAKALA
            $totalWakalaAmountCurrentMonth = WakalaTrans::countable()->where('businessid', $businessId)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('amount');

            /// TRANSACTIONS (SALES &INCOME)
            $totalSalesAmountCurrentMonth = Transaction::countable()->where('businessid', $businessId)
                ->where('type', 'Income')
                ->whereBetween('transdate', [$startDate, $endDate])
                ->sum('amounttotal');

            /// PURCHASES
            $totalPurchasesAmountCurrentMonth = Transaction::countable()->where('businessid', $businessId)
                ->where('type', 'Purchase')
                ->whereBetween('transdate', [$startDate, $endDate])
                ->sum('amounttotal');

            /// EXPENSES
            $totalExpensesAmountCurrentMonth = Expense::countable()->where('businessid', $businessId)
                ->whereBetween('expdate', [$startDate, $endDate])
                ->sum('amount');

        } elseif ($request->has('transdate')) {
            $transdate = $request->input('transdate');
            $period = 'As of '.$transdate;
            $Date = Carbon::parse($request->input('transdate'))->startOfDay();

            // Fetch data for the logged-in user's businessid
            /// WAKALA
            $totalWakalaAmountCurrentMonth = WakalaTrans::countable()->where('businessid', $businessId)
                ->whereDate('created_at', $Date)
                ->sum('amount');

            /// TRANSACTIONS (SALES &INCOME)
            $totalSalesAmountCurrentMonth = Transaction::countable()->where('businessid', $businessId)
                ->where('type', 'Income')
                ->whereDate('transdate', $Date)
                ->sum('amounttotal');

            /// PURCHASES
            $totalPurchasesAmountCurrentMonth = Transaction::countable()->where('businessid', $businessId)
                ->where('type', 'Purchase')
                ->whereDate('transdate', $Date)
                ->sum('amounttotal');

            /// EXPENSES
            $totalExpensesAmountCurrentMonth = Expense::countable()->where('businessid', $businessId)
                ->whereDate('expdate', $Date)
                ->sum('amount');

        } else {
            // Fetch data for the logged-in user's businessid
            /// WAKALA
            $totalWakalaAmountCurrentMonth = WakalaTrans::countable()->where('businessid', $businessId)
                ->whereDate('created_at', Carbon::today())
                ->sum('amount');

            /// TRANSACTIONS (SALES &INCOME)
            $totalSalesAmountCurrentMonth = Transaction::countable()->where('businessid', $businessId)
                ->where('type', 'Income')
                ->whereDate('transdate', Carbon::today())
                ->sum('amounttotal');

            /// PURCHASES
            $totalPurchasesAmountCurrentMonth = Transaction::countable()->where('businessid', $businessId)
                ->where('type', 'Purchase')
                ->whereDate('transdate', Carbon::today())
                ->sum('amounttotal');

            /// EXPENSES
            $totalExpensesAmountCurrentMonth = Expense::countable()->where('businessid', $businessId)
                ->whereDate('expdate', Carbon::today())
                ->sum('amount');
        }

        // Calculate the percentage of the month completed
        $currentDay = date('j');
        $totalDaysInMonth = date('t');
        $percentageOfMonth = round(($currentDay / $totalDaysInMonth) * 100, 0);

        // Retrieve categories and items for dropdowns
        $Dropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Reason'])
            ->where('keyword', 'LIKE', '%KWD01%')
            ->orderBy('keyword', 'asc')
            ->get();

        $ServiceDropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Source'])
            ->where('keyword', 'LIKE', '%KWD01%')
            ->orderBy('keyword', 'asc')
            ->get();

        // Get active products
        $Products = Product::where('businessid', $businessId)
            ->whereIn('status', ['Closed'])
            ->where('name', 'LIKE', '%PRD01%')
            ->orderBy('name', 'asc')
            ->get();

        $lastSupplierId = Customer::where('businessid', $businessId)
            ->whereIn('type', ['Supplier'])
            ->whereIn('status', ['Active'])
            ->latest('id')
            ->value('id');

        $lastCustomerId = Customer::where('businessid', $businessId)
            ->whereIn('type', ['Customer'])
            ->whereIn('status', ['Active'])
            ->latest('id')
            ->value('id');

        if ($role === 'admin') {
            return view('backend.admin.dashboard', [
                'totalWakalaAmountCurrentMonth' => $totalWakalaAmountCurrentMonth,
                'totalSalesAmountCurrentMonth' => $totalSalesAmountCurrentMonth,
                'totalPurchasesAmountCurrentMonth' => $totalPurchasesAmountCurrentMonth,
                'totalExpensesAmountCurrentMonth' => $totalExpensesAmountCurrentMonth,
                'period' => $period,
            ]);
        } elseif ($role === 'Owner') {
            return view('backend.owner.dashboard', [
                'totalWakalaAmountCurrentMonth' => $totalWakalaAmountCurrentMonth,
                'totalSalesAmountCurrentMonth' => $totalSalesAmountCurrentMonth,
                'totalPurchasesAmountCurrentMonth' => $totalPurchasesAmountCurrentMonth,
                'totalExpensesAmountCurrentMonth' => $totalExpensesAmountCurrentMonth,
                'Employees' => $Employees,
                'percentageOfMonth' => $percentageOfMonth,
                'period' => $period,
            ]);
        } elseif ($role === 'Worker') {
            return view('backend.worker.dashboard', [
                'totalWakalaAmountToday' => $totalWakalaAmountToday,
                'totalSalesAmountToday' => $totalSalesAmountToday,
                'totalPurchasesAmountToday' => $totalPurchasesAmountToday,
                'totalExpensesAmountToday' => $totalExpensesAmountToday,
                'percentageOfMonth' => $percentageOfMonth,
                'period' => $period,
            ]);
        } elseif ($role === 'Worker2') {
            return view('backend.worker2.dashboard', [
                'totalWakalaAmountToday' => $totalWakalaAmountToday,
                'totalSalesAmountToday' => $totalSalesAmountToday,
                'totalPurchasesAmountToday' => $totalPurchasesAmountToday,
                'totalExpensesAmountToday' => $totalExpensesAmountToday,
                'totalSalesAmountCurrentMonth' => $totalSalesAmountCurrentMonth,
                'totalPurchasesAmountCurrentMonth' => $totalPurchasesAmountCurrentMonth,
                'totalExpensesAmountCurrentMonth' => $totalExpensesAmountCurrentMonth,
                'percentageOfMonth' => $percentageOfMonth,
                'period' => $period,
                'Dropdowns' => $Dropdowns,
                'Products' => $Products,
                'lastSupplierId' => $lastSupplierId,
                'lastCustomerId' => $lastCustomerId,
                'ServiceDropdowns' => $ServiceDropdowns,
                'salesAmount' => $salesAmount,
                'purchasesAmount' => $purchasesAmount,
                'expensesAmount' => $expensesAmount,
            ]);
        } else {
            //
        }
    }

    /**
     * Show the second dashboard - Dash 2.
     */
    public function filter2(Request $request)
    {
        if ($redirect = $this->platformRedirect()) {
            return $redirect;
        }

        //Get business details
        $business = session('business');

        // Get the logged-in user's businessid
        $businessId = $this->dashboardBusinessId();
        $role = $this->dashboardRole();

        //dd($business);

        if ($request->has('transmonth')) {
            $date = Carbon::parse($request->input('transmonth'));
            $transmonth = Carbon::parse($request->input('transmonth'))->format('F Y');
            $period = $transmonth;
            $month = $date->month;
            $year = $date->year;
        } else {
            $month = Carbon::now()->month;
            $year = Carbon::now()->year;
            $period = 'Current month';
        }

        /// WAKALA
        $totalWakalaAmountCurrentMonth = WakalaTrans::countable()->where('businessid', $businessId)
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year)
            ->sum('amount');
        $wakalaAmount = WakalaTrans::countable()->where('businessid', $businessId)
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year)
            ->selectRaw('DATE(created_at) as date, SUM(amount) as amount')
            ->groupBy('date')
            ->get();
        $totalWakalaAmount = $wakalaAmount->sum('amount');
        $totalWakalaAmountToday = WakalaTrans::countable()->where('businessid', $businessId)
            ->whereDate('created_at', Carbon::today())
            ->sum('amount');

        /// TRANSACTIONS (SALES &INCOME)
        $totalSalesAmountCurrentMonth = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Income')
            ->whereMonth('transdate', $month)
            ->whereYear('transdate', $year)
            ->sum('amounttotal');
        $salesAmount = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Income')
            ->whereMonth('transdate', $month)
            ->whereYear('transdate', $year)
            ->selectRaw('DATE(transdate) as date, SUM(amounttotal) as amounttotal')
            ->groupBy('date')
            ->get();
        $totalSalesAmount = $salesAmount->sum('amounttotal');
        $totalSalesAmountToday = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Income')
            ->whereDate('transdate', Carbon::today())
            ->sum('amounttotal');

        /// PURCHASES
        $totalPurchasesAmountCurrentMonth = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Purchase')
            ->whereMonth('transdate', $month)
            ->whereYear('transdate', $year)
            ->sum('amounttotal');
        $purchasesAmount = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Purchase')
            ->whereMonth('transdate', $month)
            ->whereYear('transdate', $year)
            ->selectRaw('DATE(transdate) as date, SUM(amounttotal) as amounttotal')
            ->groupBy('date')
            ->get();
        $totalPurchasesAmount = $purchasesAmount->sum('amounttotal');
        $totalPurchasesAmountToday = Transaction::countable()->where('businessid', $businessId)
            ->where('type', 'Purchase')
            ->whereDate('transdate', Carbon::today())
            ->sum('amounttotal');

        /// EXPENSES
        $totalExpensesAmountCurrentMonth = Expense::countable()->where('businessid', $businessId)
            ->whereMonth('expdate', $month)
            ->whereYear('expdate', $year)
            ->sum('amount');
        $expensesAmount = Expense::countable()->where('businessid', $businessId)
            ->whereMonth('expdate', $month)
            ->whereYear('expdate', $year)
            ->selectRaw('DATE(expdate) as date, SUM(amount) as amount')
            ->groupBy('date')
            ->get();
        $totalExpensesAmount = $expensesAmount->sum('amount');
        $totalExpensesAmountToday = Expense::countable()->where('businessid', $businessId)
            ->whereDate('expdate', Carbon::today())
            ->sum('amount');

        // Get employees
        $Employees = User::where('businessid', $businessId)
            ->get();

        // Calculate the percentage of the month completed
        $currentDay = date('j');
        $totalDaysInMonth = date('t');
        $percentageOfMonth = round(($currentDay / $totalDaysInMonth) * 100, 0);

        // Retrieve categories and items for dropdowns
        $Dropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Reason'])
            ->where('keyword', 'LIKE', '%KWD01%')
            ->orderBy('keyword', 'asc')
            ->get();

        $ServiceDropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Source'])
            ->where('keyword', 'LIKE', '%KWD01%')
            ->orderBy('keyword', 'asc')
            ->get();

        // Get active products
        $Products = Product::where('businessid', $businessId)
            ->whereIn('status', ['Closed'])
            ->where('name', 'LIKE', '%PRD01%')
            ->orderBy('name', 'asc')
            ->get();

        $lastSupplierId = Customer::where('businessid', $businessId)
            ->whereIn('type', ['Supplier'])
            ->whereIn('status', ['Active'])
            ->latest('id')
            ->value('id');

        $lastCustomerId = Customer::where('businessid', $businessId)
            ->whereIn('type', ['Customer'])
            ->whereIn('status', ['Active'])
            ->latest('id')
            ->value('id');

        if ($role === 'admin') {
            return view('backend.admin.dashboard', [
                'totalWakalaAmountCurrentMonth' => $totalWakalaAmountCurrentMonth,
                'totalSalesAmountCurrentMonth' => $totalSalesAmountCurrentMonth,
                'totalPurchasesAmountCurrentMonth' => $totalPurchasesAmountCurrentMonth,
                'totalExpensesAmountCurrentMonth' => $totalExpensesAmountCurrentMonth,
                'period' => $period,
            ]);
        } elseif ($role === 'Worker') {
            return view('backend.worker.dashboard', [
                'totalWakalaAmountToday' => $totalWakalaAmountToday,
                'totalSalesAmountToday' => $totalSalesAmountToday,
                'totalPurchasesAmountToday' => $totalPurchasesAmountToday,
                'totalExpensesAmountToday' => $totalExpensesAmountToday,
                'percentageOfMonth' => $percentageOfMonth,
                'period' => $period,
            ]);
        } elseif ($role === 'Worker2') {
            return view('backend.worker2.dashboard', [
                'totalWakalaAmountToday' => $totalWakalaAmountToday,
                'totalSalesAmountToday' => $totalSalesAmountToday,
                'totalPurchasesAmountToday' => $totalPurchasesAmountToday,
                'totalExpensesAmountToday' => $totalExpensesAmountToday,
                'totalSalesAmountCurrentMonth' => $totalSalesAmountCurrentMonth,
                'totalPurchasesAmountCurrentMonth' => $totalPurchasesAmountCurrentMonth,
                'totalExpensesAmountCurrentMonth' => $totalExpensesAmountCurrentMonth,
                'percentageOfMonth' => $percentageOfMonth,
                'period' => $period,
                'Dropdowns' => $Dropdowns,
                'Products' => $Products,
                'lastSupplierId' => $lastSupplierId,
                'lastCustomerId' => $lastCustomerId,
                'ServiceDropdowns' => $ServiceDropdowns,
                'salesAmount' => $salesAmount,
                'purchasesAmount' => $purchasesAmount,
                'expensesAmount' => $expensesAmount,
            ]);
        } elseif ($role === 'Owner') {
            return view('backend.owner.dash2', [
                'totalWakalaAmountToday' => $totalWakalaAmountToday,
                'totalSalesAmountToday' => $totalSalesAmountToday,
                'totalPurchasesAmountToday' => $totalPurchasesAmountToday,
                'totalExpensesAmountToday' => $totalExpensesAmountToday,
                'totalSalesAmountCurrentMonth' => $totalSalesAmountCurrentMonth,
                'totalPurchasesAmountCurrentMonth' => $totalPurchasesAmountCurrentMonth,
                'totalExpensesAmountCurrentMonth' => $totalExpensesAmountCurrentMonth,
                'percentageOfMonth' => $percentageOfMonth,
                'period' => $period,
                'Dropdowns' => $Dropdowns,
                'Products' => $Products,
                'lastSupplierId' => $lastSupplierId,
                'lastCustomerId' => $lastCustomerId,
                'ServiceDropdowns' => $ServiceDropdowns,
                'salesAmount' => $salesAmount,
                'purchasesAmount' => $purchasesAmount,
                'expensesAmount' => $expensesAmount,
            ]);
        } else {
            //
        }
    }

    /**
     * Platform admins keep the admin dashboard; everyone else sees the dashboard
     * for their role INSIDE the active business (a user can be Owner of one
     * business and Worker in another).
     */
    private function dashboardRole(): ?string
    {
        $user = Auth::user();
        if ($this->context()->isPlatformAdmin($user) && ! $this->context()->id()) {
            return 'admin';
        }

        return $this->context()->roleIn() ?? $user->role;
    }

    /** Platform admins may have no tenant; their dashboard then shows zero totals. */
    private function dashboardBusinessId(): string
    {
        if ($this->context()->isPlatformAdmin()) {
            return (string) ($this->context()->id() ?? '');
        }

        return $this->businessId();
    }

    /**
     * Phase 2: platform staff without a business of their own use the platform
     * dashboard (the old backend.admin template only showed placeholder data).
     */
    private function platformRedirect()
    {
        return $this->context()->isPlatformAdmin() && ! $this->context()->id()
            ? redirect()->route('platform.dashboard')
            : null;
    }

    /**
     * Phase 3: a role without dashboard.view lands on the first screen it may open.
     */
    private function landingRedirect()
    {
        foreach ([
            'sales.view' => 'sales.index', 'receipts.manage' => 'transaction.scan', 'purchases.view' => 'purchases.index',
            'inventory.view' => 'product.index', 'expenses.view' => 'expense.index', 'banking.view' => 'banking.index',
            'wakala.view' => 'wakala.transactions', 'assets.view' => 'asset.index', 'customers.manage' => 'customer.index',
            'suppliers.manage' => 'customer.index', 'users.manage' => 'employee.index', 'roles.manage' => 'roles.index',
            'subscriptions.view' => 'billing.index',
        ] as $permission => $route) {
            if ($this->can($permission)) {
                return redirect()->route($route);
            }
        }
        abort(403, __('Your role in this business does not give access to any screen. Please contact the business owner.'));
    }
}
