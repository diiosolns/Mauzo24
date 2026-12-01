<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\WakalaInfo;
use App\Models\WakalaTrans;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Wakala (mobile-money agency) summary per agent line: float, cash in / out, commission. */
class WakalaSummaryController extends Controller
{
    public function index(Request $request)
    {
        $bid = $this->businessId();
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $agents = WakalaInfo::where('businessid', $bid)->orderBy('agentname')->get();
        $totals = WakalaTrans::where('businessid', $bid)->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'Reversed'))
            ->whereBetween(DB::raw('DATE(COALESCE(transdate, created_at))'), [$from, $to])
            ->selectRaw("agentid, SUM(CASE WHEN type = 'Cash-In' THEN amount ELSE 0 END) AS cash_in, SUM(CASE WHEN type = 'Cash-Out' THEN amount ELSE 0 END) AS cash_out,
                COUNT(*) AS n, COALESCE(SUM(commission), 0) AS commission")->groupBy('agentid')->get()->keyBy('agentid');
        $rows = $agents->map(fn ($a) => ['agent' => $a, 'cash_in' => (float) ($totals[$a->id]->cash_in ?? 0), 'cash_out' => (float) ($totals[$a->id]->cash_out ?? 0),
            'count' => (int) ($totals[$a->id]->n ?? 0), 'commission' => (float) ($totals[$a->id]->commission ?? 0), 'float' => (float) $a->balance, 'capital' => (float) $a->capital]);

        return view('operations.wakala.summary', ['rows' => $rows, 'from' => $from, 'to' => $to]);
    }
}
