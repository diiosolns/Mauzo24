<?php

namespace App\Http\Controllers;

use App\Models\BankTrans;
use App\Models\BankInfo;
use App\Http\Requests\Finance\BankTransactionRequest;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\BalanceService;
use App\Services\Finance\InsufficientBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon; // Import Carbon for date handling

class BankTransController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $period = "Today";
        // Get the logged-in user's businessid
        $businessId = $this->businessId();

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
     * Deposit / withdraw. Phase 1: the account must belong to the current
     * business (previously ANY account id was accepted), the balance row is
     * locked, and balance + ledger row are written atomically.
     */
    public function store(BankTransactionRequest $request, BalanceService $balances)
    {
        $businessid = $this->businessId();
        $amount = (float) $request->input('amount');

        try {
            $trans = DB::transaction(function () use ($request, $balances, $businessid, $amount) {
                $account = $balances->lockBankAccount($businessid, $request->input('accid'));

                if ($request->input('type') === 'Withdraw') {
                    $balances->debit($account, $amount, 'Transaction amount exceeds the account balance.');
                } else {
                    $balances->credit($account, $amount);
                }

                return BankTrans::create([
                    'businessid' => $businessid,
                    'userid' => Auth::id(),
                    'accid' => $account->id,
                    'amount' => $amount,
                    'type' => $request->input('type'),
                    'remarks' => $request->input('remarks'),
                    'status' => 'Active',
                    'transdate' => $request->input('transdate'), // legacy varchar format kept as submitted (validated date)
                ]);
            });
        } catch (InsufficientBalance $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return $this->failed($e);
        }

        $this->audit->log('bank.transaction_created', $trans, new: $trans->only(['accid', 'amount', 'type']));

        return redirect()->route('banking.index')->with('success', 'Transaction added successfully');
    }






    /**
     * Reverse and delete a bank transaction.
     * Fixed: the route parameter name did not match the type-hinted model, so a
     * blank model was injected and the call crashed; it then redirected to a
     * route ('banking.transactions') that does not exist.
     */
    public function destroy($id, BalanceService $balances)
    {
        $businessid = $this->businessId();

        try {
            $trans = DB::transaction(function () use ($id, $balances, $businessid) {
                $trans = BankTrans::forBusiness($businessid)->lockForUpdate()->findOrFail($id);
                $account = $balances->lockBankAccount($businessid, $trans->accid);

                if ($trans->type === 'Withdraw') {
                    $balances->credit($account, (float) $trans->amount);
                } elseif ($trans->type === 'Deposite') {
                    $balances->debit($account, (float) $trans->amount, 'Insufficient balance to undo the deposite transaction.');
                }

                $trans->delete();

                return $trans;
            });
        } catch (InsufficientBalance $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404);
        } catch (\Throwable $e) {
            return $this->failed($e);
        }

        $this->audit->log('bank.transaction_deleted', $trans, $trans->toArray());

        return redirect()->route('banking.index')->with('success', 'Transaction deleted successfully.');
    }


    /**
     * Filter a listing of the resource.
     */
    public function filter(Request $request)
    {
         // Get the logged-in user's businessid
        $businessId = $this->businessId();
        $period = "Today";

        $BankInfos = BankInfo::where('businessid', $businessId)
            ->get();

        if ($request->has('period')) {
            $key = $request->input('period');
            //dd($key);

            $today = Carbon::today();
            $query = BankTrans::where('businessid', $businessId)
                        ->with('account') /* relation 'BankInfo' does not exist */ ; // Eager load the BankInfo relation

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
                ->with('account') /* relation 'BankInfo' does not exist */  // Eager load the BankInfo relation
                ->get();
        } else if ($request->has('transdate')) {
            $transdate = $request->input('transdate');
            $period = "As of ".$transdate;
            $Date = Carbon::parse($request->input('transdate'))->startOfDay();

            // Fetch transactions created today for the logged-in user's businessid
            $transactions = BankTrans::where('businessid', $businessId)
                ->whereDate('created_at', $Date)
                ->with('account') /* relation 'BankInfo' does not exist */  // Eager load the BankInfo relation
                ->get();
        } else {
            // Fetch transactions created today for the logged-in user's businessid
            $transactions = BankTrans::where('businessid', $businessId)
                ->whereDate('created_at', Carbon::today())
                ->with('account') /* relation 'BankInfo' does not exist */  // Eager load the BankInfo relation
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
