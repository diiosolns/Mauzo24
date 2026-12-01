<?php

namespace App\Reports\Finance;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;

class TaxSummary extends BusinessReport
{
    public string $key = 'tax-summary';

    public string $title = 'Tax summary';

    public string $group = 'finance';

    public string $description = 'Tax charged on sales (less credit notes) and tax recorded on purchases, period by period.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period', 'granularity'];

    public string $defaultDir = 'asc';

    public ?string $note = 'Simplified summary of the tax recorded on sales and supplier bills in Mauzo24. It is not a TRA VAT return and does not replace EFD/VFD records.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('period', 'Period', false), Column::money('taxable_sales', 'Sales excl. tax'), Column::money('output_tax', 'Tax on sales'),
            Column::money('credit_tax', 'Tax on credit notes'), Column::money('input_tax', 'Tax on purchases'), Column::money('net_tax', 'Net tax')];
    }

    private array $memo = [];

    public function rows(ReportContext $c): iterable
    {
        return $this->memo[spl_object_id($c)] ??= (function () use ($c) {
            $f = $c->analytics(['category' => null]);
            $b = $this->bucket('h.transdate', $c);
            $sales = $this->analytics()->saleHeaders($f)->selectRaw("$b AS b,
                COALESCE(SUM(CASE WHEN h.category = 'Return' THEN 0 ELSE h.amounttotal - COALESCE(h.tax, 0) END), 0) AS net,
                COALESCE(SUM(CASE WHEN h.category = 'Return' THEN 0 ELSE COALESCE(h.tax, 0) END), 0) AS output,
                COALESCE(SUM(CASE WHEN h.category = 'Return' THEN COALESCE(h.tax, 0) ELSE 0 END), 0) AS credit")->groupByRaw($b)->get()->keyBy('b');
            $purchases = $this->analytics()->purchaseHeaders($f)->selectRaw("$b AS b, COALESCE(SUM(COALESCE(h.tax, 0)), 0) AS input")->groupByRaw($b)->get()->keyBy('b');

            return array_map(function ($k) use ($sales, $purchases, $c) {
                $s = $sales[$k] ?? null;
                $out = round((float) ($s->output ?? 0), 2);
                $credit = round((float) ($s->credit ?? 0), 2);   // negative on credit notes
                $in = round((float) ($purchases[$k]->input ?? 0), 2);

                return ['period' => $this->bucketLabel($k, $c), 'taxable_sales' => round((float) ($s->net ?? 0), 2), 'output_tax' => $out, 'credit_tax' => $credit,
                    'input_tax' => $in, 'net_tax' => round($out + $credit - $in, 2)];
            }, $this->bucketKeys($c));
        })();
    }

    public function summary(ReportContext $c): array
    {
        $r = collect($this->rows($c));
        $s = app(\App\Services\Operations\BusinessSettings::class)->all((string) $c->businessid);

        return [['label' => 'Tax on sales', 'value' => $r->sum('output_tax') + $r->sum('credit_tax'), 'type' => 'money'], ['label' => 'Tax on purchases', 'value' => $r->sum('input_tax'), 'type' => 'money'],
            ['label' => 'Net tax', 'value' => $r->sum('net_tax'), 'type' => 'money'],
            ['label' => 'Tax setting', 'value' => $s['tax.enabled'] ? $s['tax.name'].' '.$s['tax.rate'].'%' : 'Tax off', 'type' => 'text']];
    }
}
