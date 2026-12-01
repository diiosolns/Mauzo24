<?php

namespace App\Reports\Other;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

class WakalaTransactions extends BusinessReport
{
    public string $key = 'wakala-transactions';

    public string $title = 'Wakala transactions';

    public string $group = 'other';

    public string $description = 'Mobile-money agency deposits and withdrawals with commission, per agent line.';

    public array $permissions = ['reports.view', 'wakala.view'];

    public array $filters = ['period', 'type', 'account', 'search'];

    public ?string $defaultSort = 'date';

    public string $orientation = 'landscape';

    public array $searchColumns = ["COALESCE(w.phone, '')", "COALESCE(w.reference, '')", "COALESCE(w.service, '')"];

    public ?string $note = 'Reversed transactions are excluded.';

    public function columns(ReportContext $c): array
    {
        return [Column::datetime('date', 'Date', 'COALESCE(w.transdate, w.created_at)'), Column::text('agent', 'Agent line'), Column::text('service', 'Service'),
            Column::text('type', 'Type'), Column::text('phone', 'Customer phone', false), Column::money('deposit', 'Deposits'), Column::money('withdrawal', 'Withdrawals'),
            Column::money('commission', 'Commission'), Column::text('reference', 'Reference', false), Column::text('user', 'By', false)];
    }

    public function query(ReportContext $c)
    {
        $q = DB::table('wakala_trans as w')->leftJoin('wakala_info as a', 'a.id', '=', 'w.agentid')->leftJoin('users as u', 'u.id', '=', 'w.userid')
            ->where('w.businessid', $c->businessid)->whereBetween(DB::raw('DATE(COALESCE(w.transdate, w.created_at))'), [$c->from->toDateString(), $c->to->toDateString()])
            ->where(fn ($w) => $w->whereNull('w.status')->orWhereNotIn('w.status', $this->voidStatuses()))
            ->selectRaw("COALESCE(w.transdate, w.created_at) AS date, TRIM(COALESCE(a.operator, '') || ' ' || COALESCE(a.agentno, '')) AS agent, w.service, w.type, w.phone,
                CASE WHEN w.type LIKE 'Dep%' THEN w.amount ELSE 0 END AS deposit, CASE WHEN w.type LIKE 'Dep%' THEN 0 ELSE w.amount END AS withdrawal,
                COALESCE(w.commission, 0) AS commission, w.reference, u.name AS user");
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $q->columns[0] = DB::raw(str_replace("TRIM(COALESCE(a.operator, '') || ' ' || COALESCE(a.agentno, ''))", "TRIM(CONCAT(COALESCE(a.operator, ''), ' ', COALESCE(a.agentno, '')))",
                $q->columns[0]->getValue(DB::connection()->getQueryGrammar())));
        }
        match ($c->filter('type')) {
            'deposit' => $q->where('w.type', 'like', 'Dep%'),
            'withdraw' => $q->where('w.type', 'not like', 'Dep%'),
            default => null,
        };
        if ($a = $c->intFilter('account')) {
            $q->where('w.agentid', $a);
        }

        return $q;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $t = $runner->totals($this, $c);

        return [['label' => 'Deposits', 'value' => $t['deposit'] ?? 0, 'type' => 'money'], ['label' => 'Withdrawals', 'value' => $t['withdrawal'] ?? 0, 'type' => 'money'],
            ['label' => 'Commission', 'value' => $t['commission'] ?? 0, 'type' => 'money'], ['label' => 'Transactions', 'value' => $runner->count($this, $c), 'type' => 'int']];
    }

    public function options(ReportContext $c): array
    {
        return ['type' => ['deposit' => 'Deposits', 'withdraw' => 'Withdrawals'],
            'account' => DB::table('wakala_info')->where('businessid', $c->businessid)->orderBy('operator')->get(['id', 'operator', 'agentno', 'agentname'])
                ->mapWithKeys(fn ($a) => [$a->id => trim($a->operator.' '.$a->agentno.' '.$a->agentname)])->all()];
    }
}
