<?php

namespace App\Http\Controllers;

use App\Http\Requests\Finance\WakalaTransactionRequest;
use App\Models\WakalaInfo;
use App\Models\WakalaTrans;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\BalanceService;
use App\Services\Finance\InsufficientBalance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB; // Import Carbon for date handling

class WakalaTransController extends Controller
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
        $transactions = WakalaTrans::countable()->where('businessid', $businessId)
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
     * Cash-In (customer deposits cash, agent float decreases) /
     * Cash-Out (customer withdraws cash, agent float increases).
     * Phase 1: agent must belong to the current business, row locked, atomic.
     */
    public function store(WakalaTransactionRequest $request, BalanceService $balances)
    {
        $businessid = $this->businessId();
        $amount = (float) $request->input('amount');

        try {
            $trans = DB::transaction(function () use ($request, $balances, $businessid, $amount) {
                $wakalaInfo = $balances->lockAgent($businessid, $request->input('agentid'));

                if ($request->input('type') === 'Cash-In') {
                    $balances->debit($wakalaInfo, $amount, 'Transaction amount exceeds the agent balance.');
                } else {
                    $balances->credit($wakalaInfo, $amount);
                }

                return WakalaTrans::create([
                    'businessid' => $businessid,
                    'userid' => Auth::id(),
                    'agentid' => $wakalaInfo->id,
                    'phone' => $request->input('phone'),
                    'service' => $wakalaInfo->service,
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

        $this->audit->log('wakala.transaction_created', $trans, new: $trans->only(['agentid', 'amount', 'type']));

        return redirect()->route('wakala.transactions')->with('success', __('Transaction added successfully'));
    }

    /**
     * Reverse and delete a wakala transaction (was unscoped: any business's
     * transaction could be deleted and its agent balance altered).
     */
    public function destroy($id, BalanceService $balances)
    {
        $businessid = $this->businessId();

        try {
            $trans = DB::transaction(function () use ($id, $balances, $businessid) {
                $wakalaTrans = WakalaTrans::forBusiness($businessid)->lockForUpdate()->findOrFail($id);
                if ($wakalaTrans->status === 'Reversed') {
                    throw new \RuntimeException(__('This transaction has already been reversed.'));
                }
                $wakalaInfo = $balances->lockAgent($businessid, $wakalaTrans->agentid);

                if ($wakalaTrans->type === 'Cash-In') {
                    $balances->credit($wakalaInfo, (float) $wakalaTrans->amount);
                } elseif ($wakalaTrans->type === 'Cash-Out') {
                    $balances->debit($wakalaInfo, (float) $wakalaTrans->amount, 'Insufficient balance to undo the Cash-Out transaction.');
                }

                // Phase 5: keep the row (status Reversed) instead of deleting it.
                $wakalaTrans->forceFill(['status' => 'Reversed', 'reversed_by' => auth()->id(), 'reversed_at' => now()])->save();

                return $wakalaTrans;
            });
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404);   // must come first: it is also a RuntimeException
        } catch (InsufficientBalance|\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return $this->failed($e);
        }

        $this->audit->log('wakala.transaction_reversed', $trans, ['status' => 'Active'], ['status' => 'Reversed']);

        return redirect()->route('wakala.transactions')->with('success', __('Transaction reversed; the float was restored and the entry kept for audit.'));
    }

    /**
     * Filter a listing of the resource.
     */
    public function filter(Request $request)
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();
        $period = 'Today';

        $wakalainfos = WakalaInfo::where('businessid', $businessId)
            ->get();

        if ($request->has('period')) {
            $key = $request->input('period');
            //dd($key);

            $today = Carbon::today();
            $query = WakalaTrans::countable()->where('businessid', $businessId)
                ->with('wakalainfo'); // Eager load the WakalaInfo relation

            switch ($key) {
                case 'TD': // Today
                    $query->whereDate('created_at', $today);
                    $period = 'Today';
                    break;
                case 'LD': // Yesterday
                    $query->whereDate('created_at', $today->copy()->subDay());
                    $period = 'Yesterday';
                    break;
                case 'CW': // Current Week
                    $query->whereBetween('created_at', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek(),
                    ]);
                    $period = 'Current Week';
                    break;
                case 'LW': // Last Week
                    $query->whereBetween('created_at', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek(),
                    ]);
                    $period = 'Last Week';
                    break;
                case 'CM': // Current Month
                    $query->whereBetween('created_at', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth(),
                    ]);
                    $period = 'Current Month';
                    break;
                case 'LM': // Last Month
                    $query->whereBetween('created_at', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth(),
                    ]);
                    $period = 'Last Month';
                    break;
                case 'CY': // Current Year
                    $query->whereBetween('created_at', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear(),
                    ]);
                    $period = 'Current Year';
                    break;
                case 'LY': // Last Year
                    $query->whereBetween('created_at', [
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
            $transactions = WakalaTrans::countable()->where('businessid', $businessId)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->with('wakalainfo')  // Eager load the WakalaInfo relation
                ->get();
        } elseif ($request->has('transdate')) {
            $transdate = $request->input('transdate');
            $period = 'As of '.$transdate;
            $Date = Carbon::parse($request->input('transdate'))->startOfDay();

            // Fetch transactions created today for the logged-in user's businessid
            $transactions = WakalaTrans::countable()->where('businessid', $businessId)
                ->whereDate('created_at', $Date)
                ->with('wakalainfo')  // Eager load the WakalaInfo relation
                ->get();
        } else {
            // Fetch transactions created today for the logged-in user's businessid
            $transactions = WakalaTrans::countable()->where('businessid', $businessId)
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
