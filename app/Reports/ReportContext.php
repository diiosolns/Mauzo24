<?php

namespace App\Reports;

use App\Models\Business;
use App\Models\User;
use App\Services\Analytics\AnalyticsFilter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * The filters a report runs with. The same context drives the screen, the
 * XLSX / PDF / CSV exports and scheduled e-mails, so every output of a report
 * is computed from identical inputs (it is serialised onto report_exports).
 */
final class ReportContext
{
    public const PERIODS = [
        'today' => 'Today', 'yesterday' => 'Yesterday', 'this_week' => 'This week', 'last_7_days' => 'Last 7 days',
        'this_month' => 'This month', 'last_month' => 'Last month', 'last_30_days' => 'Last 30 days', 'this_quarter' => 'This quarter',
        'last_90_days' => 'Last 90 days', 'this_year' => 'This year', 'last_year' => 'Last year', 'custom' => 'Custom range',
    ];

    public const GRANULARITIES = ['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly', 'year' => 'Annual'];

    /** Filter keys a report may declare (validated as plain strings / ints). */
    public const FILTER_KEYS = ['category', 'status', 'customer', 'supplier', 'employee', 'account', 'method', 'type', 'product', 'business_filter'];

    public function __construct(
        public readonly string $scope,
        public readonly ?string $businessid,
        public readonly User $user,
        public readonly string $period,
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly string $granularity,
        public readonly array $filters,
        public readonly string $search,
        public readonly ?string $sort,
        public readonly string $dir,
    ) {}

    public static function fromRequest(Request $request, Report $report, User $user, ?string $businessid): self
    {
        return self::fromArray([
            'period' => $request->input('period'), 'from' => $request->input('from'), 'to' => $request->input('to'),
            'granularity' => $request->input('granularity'), 'search' => $request->input('q'),
            'sort' => $request->input('sort'), 'dir' => $request->input('dir'),
            'filters' => collect(self::FILTER_KEYS)->mapWithKeys(fn ($k) => [$k => $request->input($k)])->all(),
        ], $report, $user, $businessid);
    }

    /** Rebuild (exports, schedules). A relative period (last_month…) is evaluated against $now. */
    public static function fromArray(array $a, Report $report, User $user, ?string $businessid, ?CarbonImmutable $now = null): self
    {
        $now ??= CarbonImmutable::now();
        $period = array_key_exists((string) ($a['period'] ?? ''), self::PERIODS) ? $a['period'] : $report->defaultPeriod;
        [$from, $to] = AnalyticsFilter::range($period, $now, $a['from'] ?? null, $a['to'] ?? null);
        if (! $from || ! $to) {
            $period = $report->defaultPeriod;
            [$from, $to] = AnalyticsFilter::range($period, $now);
        }
        $granularity = array_key_exists((string) ($a['granularity'] ?? ''), self::GRANULARITIES) ? $a['granularity'] : $report->defaultGranularity($from, $to);
        $filters = [];
        foreach (self::FILTER_KEYS as $k) {
            $v = $a['filters'][$k] ?? null;
            if ($v !== null && $v !== '' && in_array($k, $report->filters, true) && is_scalar($v)) {
                $filters[$k] = mb_substr((string) $v, 0, 100);
            }
        }
        $columns = collect($report->columns(new self($report->scope, $businessid, $user, $period, $from, $to, $granularity, $filters, '', null, 'asc')));
        $sort = $columns->first(fn (Column $c) => $c->key === ($a['sort'] ?? null) && $c->sortable)?->key;

        return new self($report->scope, $businessid, $user, $period, $from, $to, $granularity, $filters,
            mb_substr(trim((string) ($a['search'] ?? '')), 0, 100), $sort, ($a['dir'] ?? null) === 'asc' ? 'asc' : (($a['dir'] ?? null) === 'desc' ? 'desc' : $report->defaultDir));
    }

    public function toArray(): array
    {
        return ['period' => $this->period, 'from' => $this->from->toDateString(), 'to' => $this->to->toDateString(), 'granularity' => $this->granularity,
            'filters' => $this->filters, 'search' => $this->search, 'sort' => $this->sort, 'dir' => $this->dir];
    }

    /** Query-string for links (sorting, pagination, exports). */
    public function query(array $override = []): array
    {
        $q = ['period' => $this->period, 'granularity' => $this->granularity, 'q' => $this->search ?: null, 'sort' => $this->sort, 'dir' => $this->sort ? $this->dir : null]
            + $this->filters;
        if ($this->period === 'custom') {
            $q += ['from' => $this->from->toDateString(), 'to' => $this->to->toDateString()];
        }

        return array_filter(array_merge($q, $override), fn ($v) => $v !== null && $v !== '');
    }

    public function filter(string $key, mixed $default = null): mixed
    {
        return $this->filters[$key] ?? $default;
    }

    public function intFilter(string $key): ?int
    {
        $v = $this->filters[$key] ?? null;

        return $v !== null && ctype_digit((string) $v) ? (int) $v : null;
    }

    public function periodLabel(): string
    {
        return $this->from->format('d M Y').' – '.$this->to->format('d M Y');
    }

    public function analytics(array $overrides = []): AnalyticsFilter
    {
        return new AnalyticsFilter(...array_merge([
            'businessid' => (string) $this->businessid, 'from' => $this->from, 'to' => $this->to, 'period' => $this->period,
            'granularity' => in_array($this->granularity, ['day', 'week', 'month'], true) ? $this->granularity : 'month',
            'category' => $this->filters['category'] ?? null,
        ], $overrides));
    }

    public function business(): ?Business
    {
        return $this->businessid ? Business::where('businessid', $this->businessid)->first() : null;
    }

    public function currency(): string
    {
        return $this->businessid ? (string) app(\App\Services\Operations\BusinessSettings::class)->get($this->businessid, 'documents.currency', 'TZS') : 'TZS';
    }

    /** Escaped LIKE pattern for the search term. */
    public function like(): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $this->search).'%';
    }
}
