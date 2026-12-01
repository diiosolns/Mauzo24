<?php

namespace App\Reports\Sales;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

/**
 * Cash part of a sale = what was paid on the day of the sale (recorded
 * payments; legacy sales without payment records use their amount paid).
 * Credit part = the rest, collected later or still owed.
 */
class CashVsCredit extends BusinessReport
{
    public string $key = 'cash-vs-credit';

    public string $title = 'Cash versus credit sales';

    public string $group = 'sales';

    public string $description = 'How much of each period’s sales was paid on the day versus sold on credit.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period', 'granularity'];

    public string $defaultDir = 'asc';

    public ?string $note = 'Cash = paid on the day of the sale (any method: cash, mobile money, bank, card). Credit = the remainder. Returns are excluded.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('period', 'Period', false), Column::int('sales', 'Sales'), Column::int('credit_sales', 'Credit sales'), Column::money('total', 'Total sales'),
            Column::money('cash', 'Paid on the day'), Column::money('credit', 'On credit'), Column::percent('credit_share', 'Credit share')];
    }

    private array $memo = [];

    public function rows(ReportContext $c): iterable
    {
        return $this->memo[spl_object_id($c)] ??= (function () use ($c) {
            $sameDay = DB::table('transaction_payments as tp')
                ->join('transactions as hx', fn ($j) => $j->on('hx.transid', '=', 'tp.transid')->on('hx.businessid', '=', 'tp.businessid'))
                ->where('tp.businessid', $c->businessid)->where('tp.status', 'active')->where('tp.direction', 'in')->where('tp.method', '!=', 'credit_note')
                ->whereRaw('DATE(tp.paid_at) = DATE(hx.transdate)')->groupBy('tp.transid')->selectRaw('tp.transid AS transid, SUM(tp.amount) AS amt');
            $any = DB::table('transaction_payments')->where('businessid', $c->businessid)->groupBy('transid')->selectRaw('transid, COUNT(*) AS n');
            $b = $this->bucket('h.transdate', $c);
            $paid = 'CASE WHEN ap.n IS NULL THEN h.amountpaid ELSE COALESCE(sd.amt, 0) END';
            $cash = "CASE WHEN ($paid) < 0 THEN 0 WHEN ($paid) > h.amounttotal THEN h.amounttotal ELSE ($paid) END";
            $data = $this->analytics()->saleHeaders($c->analytics())->where(fn ($w) => $w->whereNull('h.category')->orWhere('h.category', '!=', 'Return'))
                ->leftJoinSub($sameDay, 'sd', 'sd.transid', '=', 'h.transid')->leftJoinSub($any, 'ap', 'ap.transid', '=', 'h.transid')
                ->selectRaw("$b AS b, COUNT(*) AS n, COALESCE(SUM(h.amounttotal), 0) AS total, COALESCE(SUM($cash), 0) AS cash,
                    COUNT(CASE WHEN h.amounttotal - ($cash) > 0.009 THEN 1 END) AS credit_n")
                ->groupByRaw($b)->get()->keyBy('b');
            $rows = [];
            foreach ($this->bucketKeys($c) as $k) {
                $r = $data[$k] ?? null;
                $total = round((float) ($r->total ?? 0), 2);
                $cashAmt = round((float) ($r->cash ?? 0), 2);
                $rows[] = ['period' => $this->bucketLabel($k, $c), 'sales' => (int) ($r->n ?? 0), 'credit_sales' => (int) ($r->credit_n ?? 0), 'total' => $total,
                    'cash' => $cashAmt, 'credit' => round($total - $cashAmt, 2), 'credit_share' => $this->pct($total - $cashAmt, $total)];
            }

            return $rows;
        })();
    }

    public function summary(ReportContext $c): array
    {
        $rows = collect($this->rows($c));
        $total = $rows->sum('total');

        return [
            ['label' => 'Total sales', 'value' => $total, 'type' => 'money'],
            ['label' => 'Paid on the day', 'value' => $rows->sum('cash'), 'type' => 'money'],
            ['label' => 'On credit', 'value' => $rows->sum('credit'), 'type' => 'money', 'hint' => $total ? round($rows->sum('credit') / $total * 100, 1).'% of sales' : null],
            ['label' => 'Credit sales', 'value' => $rows->sum('credit_sales'), 'type' => 'int'],
        ];
    }

    public function chart(ReportContext $c): ?array
    {
        $rows = collect($this->rows($c));

        return ['type' => 'bar', 'stacked' => true, 'labels' => $rows->pluck('period')->all(), 'datasets' => [
            ['label' => 'Paid on the day', 'data' => $rows->pluck('cash')->all()], ['label' => 'On credit', 'data' => $rows->pluck('credit')->all()]]];
    }
}
