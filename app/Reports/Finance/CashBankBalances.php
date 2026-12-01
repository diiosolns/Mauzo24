<?php

namespace App\Reports\Finance;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use App\Services\Finance\BankingOperations;

class CashBankBalances extends BusinessReport
{
    public string $key = 'cash-bank-balances';

    public string $title = 'Cash and bank balances';

    public string $group = 'finance';

    public string $description = 'Opening balance, money in, money out and closing balance of every account for the period.';

    public array $permissions = ['reports.view', 'banking.view'];

    public array $filters = ['period'];

    public ?string $defaultSort = 'closing';

    public function columns(ReportContext $c): array
    {
        return [Column::text('account', 'Account'), Column::text('kind', 'Type'), Column::money('opening', 'Opening'), Column::money('inflow', 'Money in'),
            Column::money('outflow', 'Money out'), Column::money('closing', 'Closing')];
    }

    private array $memo = [];

    public function rows(ReportContext $c): iterable
    {
        return $this->memo[spl_object_id($c)] ??= collect(app(BankingOperations::class)->cashFlow((string) $c->businessid, $c->from->toDateString(), $c->to->toDateString())['accounts'])
            ->map(fn ($a) => ['account' => trim($a['name'].' · '.$a['bank'], ' ·'), 'kind' => config('operations.account_kinds.'.$a['kind'], $a['kind'] ? ucfirst($a['kind']) : 'Bank account'),
                'opening' => round($a['opening'], 2), 'inflow' => $a['inflow'], 'outflow' => $a['outflow'], 'closing' => round($a['closing'], 2)])->all();
    }

    public function summary(ReportContext $c): array
    {
        $r = collect($this->rows($c));
        $by = $r->groupBy('kind')->map->sum('closing');

        return array_merge([['label' => 'Total closing balance', 'value' => $r->sum('closing'), 'type' => 'money']],
            $by->map(fn ($v, $k) => ['label' => $k, 'value' => $v, 'type' => 'money'])->values()->take(3)->all());
    }

    public function chart(ReportContext $c): ?array
    {
        $r = collect($this->rows($c))->filter(fn ($a) => $a['closing'] > 0);

        return $r->isEmpty() ? null : ['type' => 'doughnut', 'labels' => $r->pluck('account')->all(), 'datasets' => [['label' => 'Closing', 'data' => $r->pluck('closing')->values()->all()]]];
    }
}
