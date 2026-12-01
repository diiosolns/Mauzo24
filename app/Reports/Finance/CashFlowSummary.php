<?php

namespace App\Reports\Finance;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use App\Services\Finance\BankingOperations;

class CashFlowSummary extends BusinessReport
{
    public string $key = 'cash-flow';

    public string $title = 'Cash flow summary';

    public string $group = 'finance';

    public string $description = 'Money in and out of cash, bank and mobile-money accounts by category, with opening and closing balances.';

    public array $permissions = ['reports.view', 'banking.view'];

    public array $filters = ['period'];

    public ?string $defaultSort = 'inflow';

    public ?string $note = 'Based on movements recorded in cash, bank and mobile-money accounts. Sales or expenses saved without choosing an account are not included.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('category', 'Category'), Column::money('inflow', 'Money in'), Column::money('outflow', 'Money out'), Column::money('net', 'Net')];
    }

    private array $memo = [];

    private function data(ReportContext $c): array
    {
        return $this->memo[spl_object_id($c)] ??= app(BankingOperations::class)->cashFlow((string) $c->businessid, $c->from->toDateString(), $c->to->toDateString());
    }

    public function rows(ReportContext $c): iterable
    {
        return collect($this->data($c)['categories'])->map(fn ($v, $k) => ['category' => ucfirst(str_replace('_', ' ', $k)), 'inflow' => round($v['inflow'], 2),
            'outflow' => round($v['outflow'], 2), 'net' => round($v['inflow'] - $v['outflow'], 2)])->values()->all();
    }

    public function summary(ReportContext $c): array
    {
        $d = $this->data($c);

        return [['label' => 'Opening balance', 'value' => $d['opening'], 'type' => 'money'], ['label' => 'Money in', 'value' => $d['inflow'], 'type' => 'money'],
            ['label' => 'Money out', 'value' => $d['outflow'], 'type' => 'money'], ['label' => 'Closing balance', 'value' => $d['closing'], 'type' => 'money']];
    }

    public function chart(ReportContext $c): ?array
    {
        $r = collect($this->rows($c));

        return $r->isEmpty() ? null : ['type' => 'bar', 'labels' => $r->pluck('category')->all(), 'datasets' => [['label' => 'Money in', 'data' => $r->pluck('inflow')->all()],
            ['label' => 'Money out', 'data' => $r->pluck('outflow')->all()]]];
    }
}
