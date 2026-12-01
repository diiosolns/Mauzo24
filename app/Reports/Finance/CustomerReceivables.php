<?php

namespace App\Reports\Finance;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;

/** Receivables aging per customer as at the end of the period. */
class CustomerReceivables extends BusinessReport
{
    public string $key = 'customer-receivables';

    public string $title = 'Customer receivables (aging)';

    public string $group = 'finance';

    public string $description = 'What each customer owes, split by how long it is overdue, less unused credit notes.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period', 'status', 'search'];

    public ?string $defaultSort = 'total';

    public string $orientation = 'landscape';

    public array $searchColumns = ["COALESCE(c.name, '')", "COALESCE(c.phone, '')"];

    public ?string $note = 'As at the last day of the period. Aging is counted from the due date (or the sale date when there is none).';

    protected string $kind = 'sale';

    public function columns(ReportContext $c): array
    {
        return [Column::text('party', $this->kind === 'sale' ? 'Customer' : 'Supplier'), Column::text('phone', 'Phone', false), Column::money('current', 'Not yet due'),
            Column::money('d30', '1–30 days'), Column::money('d60', '31–60 days'), Column::money('d90', '61–90 days'), Column::money('over90', 'Over 90 days'),
            Column::money('credits', 'Unused credits'), Column::money('total', 'Balance')];
    }

    public function query(ReportContext $c)
    {
        $days = $this->daysSince('COALESCE(h.duedate, h.transdate)', $c->to->toDateString());
        $balance = \App\Services\Analytics\BusinessAnalytics::balanceSql();
        $bal = "(CASE WHEN h.category = 'Return' THEN 0 WHEN h.amounttotal - h.amountpaid > 0 THEN h.amounttotal - h.amountpaid ELSE 0 END)";
        $f = $c->analytics(['category' => null]);
        $q = ($this->kind === 'sale' ? $this->analytics()->saleHeaders($f, false) : $this->analytics()->purchaseHeaders($f, false))
            ->leftJoin('customer as c', fn ($j) => $j->on('c.id', '=', 'h.customerid')->where('c.businessid', '=', $c->businessid))
            ->selectRaw("h.customerid AS party_id, COALESCE(MAX(c.name), '".($this->kind === 'sale' ? 'Walk-in customers' : 'No supplier recorded')."') AS party, MAX(c.phone) AS phone,
                COALESCE(SUM(CASE WHEN $days <= 0 THEN $bal ELSE 0 END), 0) AS current,
                COALESCE(SUM(CASE WHEN $days BETWEEN 1 AND 30 THEN $bal ELSE 0 END), 0) AS d30,
                COALESCE(SUM(CASE WHEN $days BETWEEN 31 AND 60 THEN $bal ELSE 0 END), 0) AS d60,
                COALESCE(SUM(CASE WHEN $days BETWEEN 61 AND 90 THEN $bal ELSE 0 END), 0) AS d90,
                COALESCE(SUM(CASE WHEN $days > 90 THEN $bal ELSE 0 END), 0) AS over90,
                COALESCE(SUM(CASE WHEN h.category = 'Return' THEN h.amounttotal - h.amountpaid ELSE 0 END), 0) AS credits,
                COALESCE(SUM($balance), 0) AS total")
            ->groupBy('h.customerid')
            ->havingRaw("ABS(SUM($balance)) > 0.009");
        if ($c->filter('status') === 'overdue') {
            $q->havingRaw("SUM(CASE WHEN $days > 0 THEN $bal ELSE 0 END) > 0.009");
        }

        return $q;
    }

    public function summary(ReportContext $c): array
    {
        $t = app(\App\Reports\ReportRunner::class)->totals($this, $c);
        $overdue = ($t['d30'] ?? 0) + ($t['d60'] ?? 0) + ($t['d90'] ?? 0) + ($t['over90'] ?? 0);

        return [['label' => $this->kind === 'sale' ? 'Total receivable' : 'Total payable', 'value' => $t['total'] ?? 0, 'type' => 'money'],
            ['label' => 'Overdue', 'value' => $overdue, 'type' => 'money'], ['label' => 'Over 90 days', 'value' => $t['over90'] ?? 0, 'type' => 'money']];
    }

    public function chart(ReportContext $c): ?array
    {
        $t = app(\App\Reports\ReportRunner::class)->totals($this, $c);

        return ['type' => 'bar', 'labels' => ['Not yet due', '1–30', '31–60', '61–90', '90+'], 'datasets' => [['label' => 'Amount',
            'data' => [$t['current'] ?? 0, $t['d30'] ?? 0, $t['d60'] ?? 0, $t['d90'] ?? 0, $t['over90'] ?? 0]]]];
    }

    public function options(ReportContext $c): array
    {
        return ['status' => ['overdue' => 'With overdue amounts']];
    }
}
