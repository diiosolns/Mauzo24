<?php

namespace App\Reports\Other;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

class WakalaBalances extends BusinessReport
{
    public string $key = 'wakala-balances';

    public string $title = 'Wakala balances';

    public string $group = 'other';

    public string $description = 'Float balance of every agent line with the period’s deposits, withdrawals and commission.';

    public array $permissions = ['reports.view', 'wakala.view'];

    public array $filters = ['period'];

    public ?string $defaultSort = 'balance';

    public ?string $note = 'Balance is the current float recorded on each agent line.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('agent', 'Agent line'), Column::text('service', 'Service'), Column::money('capital', 'Capital'), Column::money('deposits', 'Deposits (period)'),
            Column::money('withdrawals', 'Withdrawals (period)'), Column::money('commission', 'Commission (period)'), Column::money('balance', 'Current balance')];
    }

    private array $memo = [];

    public function rows(ReportContext $c): iterable
    {
        return $this->memo[spl_object_id($c)] ??= (function () use ($c) {
            $moves = DB::table('wakala_trans')->where('businessid', $c->businessid)->whereBetween(DB::raw('DATE(COALESCE(transdate, created_at))'), [$c->from->toDateString(), $c->to->toDateString()])
                ->where(fn ($w) => $w->whereNull('status')->orWhereNotIn('status', $this->voidStatuses()))
                ->groupBy('agentid')->selectRaw("agentid, SUM(CASE WHEN type LIKE 'Dep%' THEN amount ELSE 0 END) AS dep,
                    SUM(CASE WHEN type LIKE 'Dep%' THEN 0 ELSE amount END) AS wd, SUM(COALESCE(commission, 0)) AS com")->get()->keyBy('agentid');

            return DB::table('wakala_info')->where('businessid', $c->businessid)->orderBy('operator')->get()->map(fn ($a) => [
                'agent' => trim($a->operator.' '.$a->agentno.' '.$a->agentname), 'service' => $a->service, 'capital' => round((float) $a->capital, 2),
                'deposits' => round((float) ($moves[$a->id]->dep ?? 0), 2), 'withdrawals' => round((float) ($moves[$a->id]->wd ?? 0), 2),
                'commission' => round((float) ($moves[$a->id]->com ?? 0), 2), 'balance' => round((float) $a->balance, 2)])->all();
        })();
    }

    public function summary(ReportContext $c): array
    {
        $r = collect($this->rows($c));

        return [['label' => 'Total float', 'value' => $r->sum('balance'), 'type' => 'money'], ['label' => 'Commission (period)', 'value' => $r->sum('commission'), 'type' => 'money'],
            ['label' => 'Agent lines', 'value' => $r->count(), 'type' => 'int']];
    }
}
