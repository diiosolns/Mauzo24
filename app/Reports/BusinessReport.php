<?php

namespace App\Reports;

use App\Services\Analytics\BusinessAnalytics;
use App\Support\Platform\DateBucket;
use Illuminate\Support\Facades\DB;

/** Helpers shared by business reports (one business, scoped by ReportContext::businessid). */
abstract class BusinessReport extends Report
{
    private array $groupedMemo = [];

    /**
     * All rows of a grouped (dimension) report — one per product, customer,
     * employee… — loaded once per request and reused by KPI cards and charts.
     */
    protected function grouped(ReportContext $c): \Illuminate\Support\Collection
    {
        return $this->groupedMemo[spl_object_id($c)] ??= (function () use ($c) {
            $q = $this->query($c);
            if ($c->search !== '' && $this->searchColumns) {
                $like = $c->like();
                $q->where(function ($w) use ($like) {
                    foreach ($this->searchColumns as $expr) {
                        $w->orWhereRaw("$expr LIKE ?", [$like]);
                    }
                });
            }

            return $q->get();
        })();
    }

    public function rows(ReportContext $c): iterable
    {
        return $this->inMemory ? $this->grouped($c)->map(fn ($r) => (array) $r)->all() : [];
    }

    /** The top $n of the grouped rows by a numeric column. */
    protected function top(ReportContext $c, string $by, int $n = 10): \Illuminate\Support\Collection
    {
        return $this->grouped($c)->sortByDesc(fn ($r) => (float) $r->{$by})->take($n)->values();
    }

    protected function analytics(): BusinessAnalytics
    {
        return app(BusinessAnalytics::class);
    }

    protected function bucket(string $column, ReportContext $c): string
    {
        return DateBucket::sql($column, $c->granularity);
    }

    /** @return array<int, string> bucket keys covering the period */
    protected function bucketKeys(ReportContext $c): array
    {
        return DateBucket::keys($c->from, $c->to, $c->granularity);
    }

    protected function bucketLabel(string $key, ReportContext $c): string
    {
        return BusinessAnalytics::bucketLabel($key, $c->granularity);
    }

    /** Whole days from a date column to a fixed date (portable MySQL / SQLite). */
    protected function daysSince(string $column, string $date): string
    {
        $d = DB::getPdo()->quote($date);

        return DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(julianday($d) - julianday(DATE($column)) AS INTEGER)"
            : "DATEDIFF($d, $column)";
    }

    protected function voidStatuses(): array
    {
        return config('analytics.void_statuses');
    }

    // ── filter options ──

    protected function categoryOptions(ReportContext $c): array
    {
        return DB::table('product')->where('businessid', $c->businessid)->whereNotNull('type')->where('type', '!=', '')
            ->distinct()->orderBy('type')->pluck('type', 'type')->all();
    }

    protected function partyOptions(ReportContext $c, string $type): array
    {
        return DB::table('customer')->where('businessid', $c->businessid)->where('type', $type)->orderBy('name')->pluck('name', 'id')->all();
    }

    protected function employeeOptions(ReportContext $c): array
    {
        $ids = DB::table('business_user')->where('businessid', $c->businessid)->pluck('user_id')
            ->merge(DB::table('business')->where('businessid', $c->businessid)->pluck('userid'))
            ->merge(DB::table('users')->where('businessid', $c->businessid)->pluck('id'));

        return DB::table('users')->whereIn('id', $ids->unique()->all())->orderBy('name')->pluck('name', 'id')->all();
    }

    protected function accountOptions(ReportContext $c): array
    {
        return DB::table('bank_info')->where('businessid', $c->businessid)->orderBy('accname')->get(['id', 'accname', 'bank'])
            ->mapWithKeys(fn ($a) => [$a->id => trim($a->accname.' · '.$a->bank, ' ·')])->all();
    }

    protected function methodOptions(): array
    {
        return config('operations.payment_methods') + ['credit_note' => 'Credit note'];
    }

    protected function pct(float $part, float $whole): ?float
    {
        return abs($whole) > 0.000001 ? round($part / $whole * 100, 1) : null;
    }
}
