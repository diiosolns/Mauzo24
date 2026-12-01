<?php

namespace App\Reports\Finance;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;

class ExpensesByCategory extends BusinessReport
{
    public string $key = 'expenses-by-category';

    public string $title = 'Expenses by category';

    public string $group = 'finance';

    public string $description = 'Operating expenses per category with their share of the total.';

    public array $permissions = ['reports.view', 'expenses.view'];

    public array $filters = ['period'];

    public ?string $defaultSort = 'total';

    public ?string $note = 'Approved and pending expenses; reversed and rejected expenses are excluded (same rule as the dashboard).';

    public function columns(ReportContext $c): array
    {
        return [Column::text('category', 'Category'), Column::int('count', 'Entries'), Column::money('total', 'Amount'), Column::money('pending', 'Awaiting approval'),
            Column::percent('share', 'Share')];
    }

    private array $memo = [];

    public function rows(ReportContext $c): iterable
    {
        return $this->memo[spl_object_id($c)] ??= (function () use ($c) {
            $rows = $this->analytics()->expenses($c->analytics(['category' => null]))->leftJoin('dropdown as dd', 'dd.id', '=', 'e.category')
                ->selectRaw("COALESCE(MAX(dd.keyword), 'Uncategorised') AS category, COUNT(*) AS n, COALESCE(SUM(e.amount), 0) AS total,
                    COALESCE(SUM(CASE WHEN e.approval = 'Pending' THEN e.amount ELSE 0 END), 0) AS pending")->groupBy('e.category')->get();
            $sum = (float) $rows->sum('total');

            return $rows->map(fn ($r) => ['category' => $r->category, 'count' => (int) $r->n, 'total' => round((float) $r->total, 2), 'pending' => round((float) $r->pending, 2),
                'share' => $this->pct((float) $r->total, $sum)])->sortByDesc('total')->values()->all();
        })();
    }

    public function summary(ReportContext $c): array
    {
        $r = collect($this->rows($c));

        return [['label' => 'Total expenses', 'value' => $r->sum('total'), 'type' => 'money'], ['label' => 'Entries', 'value' => $r->sum('count'), 'type' => 'int'],
            ['label' => 'Largest category', 'value' => $r->first()['category'] ?? '—', 'type' => 'text']];
    }

    public function chart(ReportContext $c): ?array
    {
        $r = collect($this->rows($c));

        return $r->isEmpty() ? null : ['type' => 'doughnut', 'labels' => $r->pluck('category')->all(), 'datasets' => [['label' => 'Amount', 'data' => $r->pluck('total')->all()]]];
    }
}
