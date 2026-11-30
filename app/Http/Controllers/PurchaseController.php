<?php

namespace App\Http\Controllers;

use App\Http\Requests\Purchases\StorePurchaseRequest;
use App\Http\Requests\Sales\StoreEasySaleRequest;
use App\Http\Requests\Sales\UpdateTransactionRequest;
use App\Models\Customer;
use App\Models\Dropdown;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\TransactionNumber;
use App\Services\Inventory\StockService;
use App\Support\Legacy\TransactionTypes;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB; // Import Carbon for date handling

class PurchaseController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $period = 'Today';
        // Get the logged-in user's businessid
        $businessId = $this->businessId();

        // Fetch transactions created today for the logged-in user's businessid
        $transactions = Transaction::where('businessid', $businessId)
            ->whereIn('type', ['Purchase'])
            ->whereDate('transdate', Carbon::today())
            ->with('transactionDetails.product')  // Eager load the related details and products
            ->get();

        // Calculate total Purchases
        $totalPurchasesPaid = $transactions->where('type', 'Purchase')->sum('amountpaid');

        // Extract transaction details from the transactions
        $transactionDetails = $transactions->flatMap->transactionDetails;

        // Calculate total Purchases
        $totalPurchases = $transactionDetails->where('type', 'Purchase')->sum('total_amount');

        return view('backend.purchase.index', [
            'transactions' => $transactions,
            'transactionDetails' => $transactionDetails,
            'totalpurchases' => $totalPurchases,
            'totalpurchasesPaid' => $totalPurchasesPaid,
            'period' => $period,
        ]);
    }

    public function analytics() {}

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();

        // Get active Suppliers
        $Suppliers = Customer::where('businessid', $businessId)
            ->whereIn('type', ['Supplier'])
            ->whereIn('status', ['Active'])
            ->orderBy('name', 'asc')
            ->get();
        $supplierCount = $Suppliers->count(); // Count Suppliers

        // Get dropdowns for 'Reason' category
        $Dropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Reason'])
            ->orderBy('keyword', 'asc')
            ->get();
        $dropdownCount = $Dropdowns->count(); // Count dropdowns

        // Get active products
        $Products = Product::where('businessid', $businessId)
            ->whereIn('status', ['Closed'])
            ->orderBy('name', 'asc')
            ->get();
        $productCount = $Products->count(); // Count products

        // Pass the counts along with the data to the view
        return view('backend.purchase.add', [
            'Suppliers' => $Suppliers,
            'Dropdowns' => $Dropdowns,
            'Products' => $Products,
            'supplierCount' => $supplierCount,
            'dropdownCount' => $dropdownCount,
            'productCount' => $productCount,
        ]);
    }

    /**
     * Record a purchase (stock in) atomically. Products and supplier are
     * validated against the current business; product rows are locked.
     */
    public function store(StorePurchaseRequest $request, StockService $stock)
    {
        $businessid = $this->businessId();
        $userid = Auth::id();
        $transdate = Carbon::parse($request->input('transdate'));

        try {
            $transaction = DB::transaction(function () use ($request, $stock, $businessid, $userid, $transdate) {
                $transaction = Transaction::create([
                    'businessid' => $businessid,
                    'transid' => TransactionNumber::PLACEHOLDER,
                    'transname' => 'Purchases',
                    'qnty' => 0,
                    'unit' => '',
                    'amounttotal' => $request->input('amounttotal'),
                    'amountpaid' => $request->input('amountpaid'),
                    'payment_method' => $request->input('payment_method'),
                    'tax' => 0,
                    'itemid' => 0,
                    'productid' => 0,
                    'customerid' => $request->input('customerid'),
                    'duedate' => $request->input('duedate'),
                    'delivery' => $request->input('delivery'),
                    'remarks' => $request->input('remarks'),
                    'type' => TransactionTypes::PURCHASE,
                    'category' => 'Bill',
                    'payment' => 'Paid',
                    'approval' => 'Accepted',
                    'status' => 'Closed',
                    'userid' => $userid,
                    'transdate' => $transdate,
                ]);
                TransactionNumber::assign($transaction, 'transid');

                foreach ($request->input('items') as $item) {
                    $qnty = (float) $item['qnty'];
                    $product = $stock->lockProduct($businessid, $item['itemid']);

                    TransactionDetail::create([
                        'businessid' => $businessid,
                        'userid' => $userid,
                        'transid' => $transaction->transid,
                        'itemid' => $product->id,
                        'name' => $product->name,
                        'qnty' => $qnty,
                        'unit_cost' => $item['total_amount'] / $qnty,
                        'total_amount' => $item['total_amount'],
                        'material_cost' => $qnty * (float) $product->unitprice,
                        'profit_bex' => 0,
                        'type' => TransactionTypes::DETAIL_PURCHASE,
                        'status' => 'Active',
                        'transdate' => $transdate,
                    ]);

                    $stock->addForPurchase($product, $qnty, (float) $item['total_amount']);
                }

                return $transaction;
            });
        } catch (\Throwable $e) {
            return $this->failed($e);
        }

        $this->audit->log('purchase.created', $transaction, new: $transaction->only(['transid', 'amounttotal', 'amountpaid', 'customerid']));

        return redirect()->route('purchases.index')->with('success', 'Transaction recorded successfully!');
    }

    /**
     * Quick single-line purchase (Worker2). Legacy behaviour kept: stock is NOT
     * updated (the original code had the stock update commented out).
     */
    public function store_easy(StoreEasySaleRequest $request)
    {
        $businessid = $this->businessId();
        $userid = Auth::id();
        $transdate = Carbon::parse($request->input('transdate'));
        $amount = (float) $request->input('amounttotal');

        try {
            $transaction = DB::transaction(function () use ($request, $businessid, $userid, $transdate, $amount) {
                $product = Product::forBusiness($businessid)->findOrFail($request->input('itemid'));

                $transaction = Transaction::create([
                    'businessid' => $businessid,
                    'transid' => TransactionNumber::PLACEHOLDER,
                    'transname' => 'Purchases',
                    'qnty' => 0,
                    'unit' => '',
                    'amounttotal' => $amount,
                    'amountpaid' => $amount,
                    'tax' => 0,
                    'itemid' => 0,
                    'productid' => 0,
                    'customerid' => $request->input('customerid'),
                    'duedate' => $transdate,
                    'delivery' => 'Done',
                    'remarks' => '',
                    'type' => TransactionTypes::PURCHASE,
                    'category' => 'Bill',
                    'payment' => 'Paid',
                    'approval' => 'Accepted',
                    'status' => 'Closed',
                    'userid' => $userid,
                    'transdate' => $transdate,
                ]);
                TransactionNumber::assign($transaction, 'transid');

                TransactionDetail::create([
                    'businessid' => $businessid,
                    'userid' => $userid,
                    'transid' => $transaction->transid,
                    'itemid' => $product->id,
                    'name' => $product->name,
                    'qnty' => 1,
                    'unit_cost' => $amount,
                    'total_amount' => $amount,
                    'material_cost' => (float) $product->unitprice,
                    'profit_bex' => 0,
                    'type' => TransactionTypes::DETAIL_PURCHASE,
                    'status' => 'Active',
                    'transdate' => $transdate,
                ]);

                return $transaction;
            });
        } catch (\Throwable $e) {
            return $this->failed($e);
        }

        $this->audit->log('purchase.created', $transaction, new: $transaction->only(['transid', 'amounttotal']) + ['mode' => 'easy']);

        return redirect()->back()->with('success', 'Transaction recorded successfully!');
    }

    /**
     * Display one purchase. Fixed: view name was 'backend.Purchase.index'
     * (fails on case-sensitive Linux file systems) and totals compared the type
     * with 'Purchases' (never stored), so they were always 0.
     */
    public function show($id)
    {
        $businessId = $this->businessId();

        $transaction = Transaction::where('businessid', $businessId)
            ->where('transid', $id)
            ->with('transactionDetails.product')
            ->firstOrFail();

        $isPurchase = TransactionTypes::normalise($transaction->type) === 'purchase';

        return view('backend.purchase.index', [
            'transactions' => collect([$transaction]),
            'transactionDetails' => $transaction->transactionDetails,
            'totalpurchases' => $isPurchase ? $transaction->amounttotal : 0,
            'totalpurchasesPaid' => $isPurchase ? $transaction->amountpaid : 0,
            'period' => $id,
        ]);
    }

    /**
     * Purchases share the generic transaction editor (was an empty method).
     */
    public function edit($id)
    {
        Transaction::forBusiness($this->businessId())->where('transid', $id)->firstOrFail();

        return redirect()->route('transaction.edit', $id);
    }

    /**
     * Delegates to the shared transaction update (was an empty method).
     */
    public function update(UpdateTransactionRequest $request, $id)
    {
        return app(TransactionController::class)->update($request, $id);
    }

    /**
     * Delegates to the shared, business-scoped transaction delete (was empty).
     */
    public function destroy($id)
    {
        return app(TransactionController::class)->destroy($id);
    }

    /**
     * Filter a listing of the resource.
     */
    public function filter(Request $request)
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();
        $period = 'Today';

        if ($request->has('period')) {
            $key = $request->input('period');
            //dd($key);

            $today = Carbon::today();
            $query = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Purchase'])
                ->with('transactionDetails.product');  // Eager load related details and products

            switch ($key) {
                case 'TD': // Today
                    $query->whereDate('transdate', $today);
                    $period = 'Today';
                    break;
                case 'LD': // Yesterday
                    $query->whereDate('transdate', $today->copy()->subDay());
                    $period = 'Yesterday';
                    break;
                case 'CW': // Current Week
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek(),
                    ]);
                    $period = 'Current Week';
                    break;
                case 'LW': // Last Week
                    $query->whereBetween('transdate', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek(),
                    ]);
                    $period = 'Last Week';
                    break;
                case 'CM': // Current Month
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth(),
                    ]);
                    $period = 'Current Month';
                    break;
                case 'LM': // Last Month
                    $query->whereBetween('transdate', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth(),
                    ]);
                    $period = 'Last Month';
                    break;
                case 'CY': // Current Year
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear(),
                    ]);
                    $period = 'Current Year';
                    break;
                case 'LY': // Last Year
                    $query->whereBetween('transdate', [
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

            $transactions = $query->get();

        } elseif ($request->has('stdate') && $request->has('endate')) {
            $stdate = $request->input('stdate');
            $endate = $request->input('endate');
            $period = 'From '.$stdate.' To '.$endate;
            $startDate = Carbon::parse($request->input('stdate'))->startOfDay();
            $endDate = Carbon::parse($request->input('endate'))->endOfDay();

            // Fetch transactions created today for the logged-in user's businessid
            $transactions = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Purchase'])
                ->whereBetween('transdate', [$startDate, $endDate])
                ->with('transactionDetails.product')  // Eager load the related details and products
                ->get();

        } elseif ($request->has('transdate')) {
            $transdate = $request->input('transdate');
            $period = 'As of '.$transdate;
            $Date = Carbon::parse($request->input('transdate'))->startOfDay();

            // Fetch transactions created today for the logged-in user's businessid
            $transactions = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Purchase'])
                ->whereDate('transdate', $Date)
                ->with('transactionDetails.product')  // Eager load the related details and products
                ->get();

        } else {
            // Fetch transactions created today for the logged-in user's businessid
            $transactions = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Purchase'])
                ->whereDate('transdate', Carbon::today())
                ->with('transactionDetails.product')  // Eager load the related details and products
                ->get();
        }

        // Calculate total Purchases
        $totalPurchasesPaid = $transactions->where('type', 'Purchase')->sum('amountpaid');

        // Extract transaction details from the transactions
        $transactionDetails = $transactions->flatMap->transactionDetails;

        // Calculate total Purchases
        $totalPurchases = $transactionDetails->where('type', 'Purchase')->sum('total_amount');

        return view('backend.purchase.index', [
            'transactions' => $transactions,
            'transactionDetails' => $transactionDetails,
            'totalpurchases' => $totalPurchases,
            'totalpurchasesPaid' => $totalPurchasesPaid,
            'period' => $period,
        ]);
    }
}
