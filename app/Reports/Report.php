<?php

namespace App\Reports;

use App\Models\User;
use App\Services\Platform\PlatformAccess;
use App\Services\Rbac\BusinessAuthorizer;
use Carbon\CarbonImmutable;

/**
 * One report. Detail rows come either from `query()` (a database query that
 * is paginated on screen and streamed in chunks for exports) or from
 * `rows()` (small computed sets such as a profit and loss statement).
 * Totals are always computed over the whole filtered set, never one page.
 */
abstract class Report
{
    public string $key;

    public string $title;

    public string $group;          // sales | inventory | finance | other | platform

    public string $description = '';

    public string $scope = 'business';

    /** All required (business permissions, or platform abilities for scope=platform). */
    public array $permissions = ['reports.view'];

    /** Filter controls shown: period, granularity, search + any of ReportContext::FILTER_KEYS. */
    public array $filters = ['period', 'search'];

    public string $defaultPeriod = 'this_month';

    public string $defaultDir = 'desc';

    public ?string $defaultSort = null;

    public string $orientation = 'portrait';

    /** Shown on screen and in exports, e.g. for simplified management reports. */
    public ?string $note = null;

    /** Search is applied to these SQL expressions (query-based reports). */
    public array $searchColumns = [];

    /**
     * Grouped reports with few rows (one per product, customer, employee…):
     * run the query once and page / sort / total in memory instead of
     * scanning the transactions several times.
     */
    public bool $inMemory = false;

    /** A filter the report cannot run without (e.g. customer for a statement). */
    public ?string $requires = null;

    /** @return array<int, Column> */
    abstract public function columns(ReportContext $c): array;

    /** @return \Illuminate\Database\Query\Builder|\Illuminate\Database\Eloquent\Builder|null */
    public function query(ReportContext $c)
    {
        return null;
    }

    /** @return iterable<int, array|object> */
    public function rows(ReportContext $c): iterable
    {
        return [];
    }

    /** Row → [column key => raw value]. */
    public function map(object|array $row, ReportContext $c): array
    {
        return is_array($row) ? $row : (array) $row;
    }

    /** KPI cards: [['label' => …, 'value' => …, 'type' => money|int|percent|qty|text, 'hint' => ?]]. */
    public function summary(ReportContext $c): array
    {
        return [];
    }

    /** ['type' => bar|line|doughnut, 'labels' => [...], 'datasets' => [['label' => …, 'data' => [...]]]] or null. */
    public function chart(ReportContext $c): ?array
    {
        return null;
    }

    /** Column key to print subtotals by in Excel / PDF (rows must be sorted by it). */
    public function subtotalBy(ReportContext $c): ?string
    {
        return null;
    }

    /** Options for select filters: filter key => [value => label]. */
    public function options(ReportContext $c): array
    {
        return [];
    }

    public function defaultGranularity(CarbonImmutable $from, CarbonImmutable $to): string
    {
        $days = $from->diffInDays($to) + 1;

        return $days <= 45 ? 'day' : ($days <= 400 ? 'month' : 'year');
    }

    public function allowedFor(User $user, ?string $businessid): bool
    {
        if ($this->scope === 'platform') {
            $access = app(PlatformAccess::class);

            return collect($this->permissions)->every(fn ($p) => $access->can($user, $p));
        }
        $auth = app(BusinessAuthorizer::class);

        return $businessid !== null && collect($this->permissions)->every(fn ($p) => $auth->has($user, $p, $businessid));
    }

    /** Human-readable applied filters for report headers. */
    public function describe(ReportContext $c): array
    {
        $out = in_array('period', $this->filters, true) ? ['Period' => $c->periodLabel()] : ['As of' => now()->format('d M Y H:i')];
        if (in_array('granularity', $this->filters, true)) {
            $out['Grouped'] = ReportContext::GRANULARITIES[$c->granularity] ?? $c->granularity;
        }
        $options = $this->options($c);
        foreach ($c->filters as $k => $v) {
            $out[ucfirst(str_replace('_', ' ', $k))] = $options[$k][$v] ?? $v;
        }
        if ($c->search !== '') {
            $out['Search'] = '"'.$c->search.'"';
        }

        return $out;
    }
}
