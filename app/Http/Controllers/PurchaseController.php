<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Dropdown;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon; // Import Carbon for date handling

class PurchaseController extends Controller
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
            'totalpurchasesPaid'  => $totalPurchasesPaid,
            'period' => $period,
        ]);
    }

    public function analytics()
    {
        
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;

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
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $businessid = Auth::user()->businessid;
        $userid = Auth::user()->id;

        //dd($request);
        // Step 1: Validate the input data
        $request->validate([
            'transdate' => 'required|date', // Validate transdate
            'customerid' => 'required|exists:customer,id',
            'duedate' => 'required|date',
            'delivery' => 'required|string',
            'remarks' => 'nullable|string',
            'amounttotal' => 'required|numeric|min:0',
            'amountpaid' => 'required|numeric|min:0',

            // Validate each item in the "items" array
            'items.*.itemid' => 'required|exists:product,id',
            'items.*.qnty' => 'required|integer|min:1',
            'items.*.total_amount' => 'required|numeric|min:0',
        ]);

        // Step 2: Begin database transaction for atomicity
        DB::beginTransaction();

        //Get transaction ID
        $transid = '00000000';

        try {
            // Step 3: Create the Transaction
            $transaction = Transaction::create([
                'businessid' => $businessid,
                'transid' => $transid,
                'transname' => 'Purchases',
                'qnty' => 0,
                'unit' => '',
                'amounttotal' => $request->input('amounttotal'),
                'amountpaid' => $request->input('amountpaid'),
                'tax' => 0,
                'itemid' => 0,
                'productid' => 0,
                'customerid' => $request->input('customerid'),
                'duedate' => $request->input('duedate'),
                'delivery' => $request->input('delivery'),
                'remarks' => $request->input('remarks'),
                'type' => 'Purchase',
                'category' => 'Bill', 
                'payment' => 'Paid', 
                'approval' => 'Accepted',
                'status' => 'Closed',
                'userid' => $userid,
                'transdate' => Carbon::parse($request->input('transdate')), // Store transdate in created_at
            ]);

            // Generate businessid in the format MB + 6-digit user ID
            $transaction->transid = '24' . str_pad($transaction->id, 6, '0', STR_PAD_LEFT);
            $transaction->save();  // Save the updated businessid

            // Step 4: Process Sold Items (items array)
            foreach ($request->items as $item) {
                // Check if quantity exceeds the available stock in Product
                $product = Product::find($item['itemid']);

                if ($item['qnty'] == 0) {
                    throw new \Exception("Quantity can not be zero: " . $product->name);
                }

                // Insert the transaction details for sold items
                TransactionDetail::create([
                    'businessid' => $businessid,
                    'userid' => $userid,
                    'transid' => $transaction->transid,
                    'itemid' => $item['itemid'],
                    'name' => $product->name,
                    'qnty' => $item['qnty'],
                    'unit_cost' => $item['total_amount']/$item['qnty'],
                    'total_amount' => $item['total_amount'],
                    'material_cost' => ($item['qnty']*$product->unitprice),
                    'profit_bex' => 0,
                    'type' => 'Purchase',
                    'status' => 'Active',
                    'transdate' => Carbon::parse($request->input('transdate')), // Store transdate in created_at
                ]);

                // Update product stock after the Purchase
                $product->qnty += $item['qnty'];
                $product->totalprice += $item['total_amount'];
                $product->save();
            }

            //dd($request);

            // Step 5: Commit the transaction
            DB::commit();

            // Step 6: Redirect with success message
            return redirect()->route('purchases.index')->with('success', 'Transaction recorded successfully!');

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
        //dd($request);
        // Step 1: Validate the input data
        $request->validate([
            'transdate' => 'required|date', // Validate transdate
            'customerid' => 'required|exists:customer,id',
            'amounttotal' => 'required|numeric|min:0',
            'itemid' => 'required|exists:product,id',
        ]);

        // Step 2: Begin database transaction for atomicity
        DB::beginTransaction();

        //Get transaction ID
        $transid = '00000000';
        $businessid = Auth::user()->businessid;
        $userid = Auth::user()->id;

        try {
            // Step 3: Create the Transaction
            $transaction = Transaction::create([
                'businessid' => $businessid,
                'transid' => $transid,
                'transname' => 'Purchases',
                'qnty' => 0,
                'unit' => '',
                'amounttotal' => $request->input('amounttotal'),
                'amountpaid' => $request->input('amounttotal'),
                'tax' => 0,
                'itemid' => 0,
                'productid' => 0,
                'customerid' => $request->input('customerid'),
                'duedate' => $request->input('transdate'),
                'delivery' => 'Done',
                'remarks' => '',
                'type' => 'Purchase',
                'category' => 'Bill', 
                'payment' => 'Paid', 
                'approval' => 'Accepted',
                'status' => 'Closed',
                'userid' => $userid,
                'transdate' => Carbon::parse($request->input('transdate')), // Store transdate in created_at
            ]);

            // Generate businessid in the format MB + 6-digit user ID
            $transaction->transid = '24' . str_pad($transaction->id, 6, '0', STR_PAD_LEFT);
            $transaction->save();  // Save the updated businessid

            // Step 4: Process Sold Items (items array)
             // Check if quantity exceeds the available stock in Product
                $product = Product::find($request->input('itemid'));

                // Insert the transaction details for sold items
                TransactionDetail::create([
                    'businessid' => $businessid,
                    'userid' => $userid,
                    'transid' => $transaction->transid,
                    'itemid' => $request->input('itemid'),
                    'name' => $product->name,
                    'qnty' => 1,
                    'unit_cost' => $request->input('amounttotal'),
                    'total_amount' => $request->input('amounttotal'),
                    'material_cost' => ($product->unitprice),
                    'profit_bex' => 0,
                    'type' => 'Purchase',
                    'status' => 'Active',
                    'transdate' => Carbon::parse($request->input('transdate')), // Store transdate in created_at
                ]);

                // Update product stock after the Purchase
                //$product->qnty += $item['qnty'];
                //$product->totalprice += $item['total_amount'];
                //$product->save();

            //dd($request);

            // Step 5: Commit the transaction
            DB::commit();

            // Step 6: Redirect with success message
            return redirect()->back()->with('success', 'Transaction recorded successfully!');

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
    public function show($id)
    {
        // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;

        // Fetch the specific transaction by id for the logged-in user's businessid
        $transactions = Transaction::where('businessid', $businessId)
            ->where('transid', $id)
            ->with('transactionDetails.product')  // Eager load transaction details and related products
            ->firstOrFail();  // Retrieve the first record or fail if not found

        // Calculate total amounts for the transaction
        $totalPurchases = $transactions->type == 'Purchases' ? $transactions->amounttotal : 0;
        $totalPurchasesPaid = $transactions->type == 'Purchases' ? $transactions->amountpaid : 0;

        // Get the related transaction details
        $transactionDetails = $transactions->transactionDetails;

        return view('backend.Purchase.index', [
            'transactions' => $transactions,
            'transactionDetails' => $transactionDetails,
            'totalpurchases' => $totalPurchases,
            'totalpurchasesPaid' => $totalPurchasesPaid,
        ]);
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Transaction $transaction)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Transaction $transaction)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Transaction $transaction)
    {
        //
    }

    /**
     * Filter a listing of the resource.
     */
    public function filter(Request $request)
    {
         // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;
        $period = "Today";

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
                    $period = "Today";
                    break;
                case 'LD': // Yesterday
                    $query->whereDate('transdate', $today->copy()->subDay());
                    $period = "Yesterday";
                    break;
                case 'CW': // Current Week
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek()
                    ]);
                    $period = "Current Week";
                    break;
                case 'LW': // Last Week
                    $query->whereBetween('transdate', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek()
                    ]);
                    $period = "Last Week";
                    break;
                case 'CM': // Current Month
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth()
                    ]);
                    $period = "Current Month";
                    break;
                case 'LM': // Last Month
                    $query->whereBetween('transdate', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth()
                    ]);
                    $period = "Last Month";
                    break;
                case 'CY': // Current Year
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear()
                    ]);
                    $period = "Current Year";
                    break;
                case 'LY': // Last Year
                    $query->whereBetween('transdate', [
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
            $transactions = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Purchase'])
                ->whereBetween('transdate', [$startDate, $endDate])
                ->with('transactionDetails.product')  // Eager load the related details and products
                ->get();

        } else if ($request->has('transdate')) {
            $transdate = $request->input('transdate');
            $period = "As of ".$transdate;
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
            'totalpurchasesPaid'  => $totalPurchasesPaid,
            'period' => $period,
        ]);
    }
}
