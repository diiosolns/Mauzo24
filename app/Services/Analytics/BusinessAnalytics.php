<?php

namespace App\Services\Analytics;

use App\Support\Legacy\TransactionTypes;
use App\Support\Platform\DateBucket;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Database-backed business analytics (Phase 4).
 *
 * Accounting rules (see docs/PHASE_04_REPORT.md):
 *  - Revenue comes from sale LINES (trans_detail.total_amount). Header amounts
 *    are never added to line amounts, so nothing is counted twice. Legacy sale
 *    headers that have no lines at all are counted once at header value
 *    ("unitemised sales").
 *  - Cost of goods sold = trans_detail.material_cost, i.e. quantity × weighted
 *    average stock cost captured at the moment of sale. Service lines carry
 *    their direct cost (100 − service rate %).
 *  - Gross profit = revenue − cost of goods sold − direct service costs.
 *  - Estimated operating profit = gross profit − operating expenses.
 *    Purchases are NOT subtracted: they become inventory, and only their cost
 *    of goods sold reaches profit when the goods are sold.
 *  - Cash received = amounts paid on sale invoices (capped at the invoice total).
 *  - Cancelled / reversed rows (config analytics.void_statuses) are excluded;
 *    deleted lines no longer exist (deleting a line also reduces its header).
 *  - With a product-category filter, invoice-level amounts (cash, balances,
 *    bills) are allocated to the category by its share of each invoice.
 *  - Every query is restricted to one businessid.
 */
class BusinessAnalytics
{
    /** Per-payload memo (enabled only while DashboardData assembles one payload). */
    private ?array $memo = null;

    /** Run $fn with shared scans memoised, so cards, charts and insights reuse the same aggregates. */
    public function remember(callable $fn): mixed
    {
        $outer = $this->memo;
        $this->memo ??= [];
        try {
            return $fn();
        } finally {
            $this->memo = $outer;
        }
    }

    private function cached(string $kind, AnalyticsFilter $f, array $extra, callable $fn): mixed
    {
        if ($this->memo === null) {
            return $fn();
        }
        $key = $kind.'|'.md5(serialize([$f->businessid, $f->from->getTimestamp(), $f->to->getTimestamp(), $f->category, $f->customerid, $f->type, $f->paymentStatus, $extra]));

        return array_key_exists($key, $this->memo) ? $this->memo[$key] : ($this->memo[$key] = $fn());
    }

    // ─────────────────────────── line classification ───────────────────────────

    /** Product sale lines: 'Sale' lines, or 'Income' lines written by scan-to-sell (header category ≠ Invoice). */
    public static function productLineSql(): string
    {
        return "(d.type IN ('Sale','Sales','sale','sales') OR (d.type IN ('Income','income') AND h.category NOT IN ('Invoice','Return')))";
    }

    /** Service income lines: 'Income' lines on a regular sales invoice (or on its credit note). */
    public static function serviceLineSql(): string
    {
        return "(d.type IN ('Income','income') AND h.category IN ('Invoice','Return'))";
    }

    public function notVoid(Builder $q, string $column): Builder
    {
        return $q->where(fn ($w) => $w->whereNull($column)->orWhereNotIn($column, config('analytics.void_statuses')));
    }

    // ─────────────────────────── base queries ───────────────────────────

    /** Sale invoice headers matching the filters (period optional for "as of" measures). */
    public function saleHeaders(AnalyticsFilter $f, bool $period = true): Builder
    {
        $q = DB::table('transactions as h')
            ->where('h.businessid', $f->businessid)
            ->whereIn('h.type', TransactionTypes::SALE_ALIASES);
        $period ? $q->whereBetween('h.transdate', [$f->from, $f->to]) : $q->where('h.transdate', '<=', $f->to);
        $this->notVoid($q, 'h.status');
        $this->headerFilters($q, $f);

        if ($f->category !== null) {
            $q->whereExists(fn ($e) => $this->linesOf($e, $f)->whereRaw(self::productLineSql())
                ->whereIn('d.itemid', $this->categoryProductIds($f)));
        } elseif ($f->type === 'sales') {
            $q->where(fn ($w) => $w->whereExists(fn ($e) => $this->linesOf($e, $f)->whereRaw(self::productLineSql()))
                ->orWhereNotExists(fn ($e) => $this->linesOf($e, $f)));
        } elseif ($f->type === 'services') {
            $q->whereExists(fn ($e) => $this->linesOf($e, $f)->whereRaw(self::serviceLineSql()));
        }

        return $q;
    }

    /** Correlated sub-query: active lines of header h. */
    private function linesOf($e, AnalyticsFilter $f): Builder
    {
        $e->select(DB::raw(1))->from('trans_detail as d')
            ->whereColumn('d.transid', 'h.transid')->whereColumn('d.businessid', 'h.businessid');

        return $this->notVoid($e, 'd.status');
    }

    public function purchaseHeaders(AnalyticsFilter $f, bool $period = true): Builder
    {
        $q = DB::table('transactions as h')
            ->where('h.businessid', $f->businessid)
            ->whereIn('h.type', TransactionTypes::PURCHASE_ALIASES);
        $period ? $q->whereBetween('h.transdate', [$f->from, $f->to]) : $q->where('h.transdate', '<=', $f->to);
        $this->notVoid($q, 'h.status');
        $this->headerFilters($q, $f);
        if ($f->category !== null) {
            $q->whereExists(fn ($e) => $this->linesOf($e, $f)->whereIn('d.type', TransactionTypes::PURCHASE_ALIASES)
                ->whereIn('d.itemid', $this->categoryProductIds($f)));
        }

        return $q;
    }

    private function headerFilters(Builder $q, AnalyticsFilter $f): void
    {
        if ($f->customerid !== null) {
            $q->where('h.customerid', $f->customerid);
        }
        match ($f->paymentStatus) {
            'paid' => $q->whereColumn('h.amountpaid', '>=', 'h.amounttotal'),
            'partial' => $q->where('h.amountpaid', '>', 0)->whereColumn('h.amountpaid', '<', 'h.amounttotal'),
            'unpaid' => $q->where('h.amountpaid', '<=', 0)->where('h.amounttotal', '>', 0),
            default => null,
        };
    }

    /** Sale lines (joined to their header) included by the filters. */
    public function saleLines(AnalyticsFilter $f, bool $period = true): Builder
    {
        $q = DB::table('trans_detail as d')
            ->join('transactions as h', fn ($j) => $j->on('h.transid', '=', 'd.transid')->on('h.businessid', '=', 'd.businessid'))
            ->where('d.businessid', $f->businessid)->where('h.businessid', $f->businessid)
            ->whereIn('h.type', TransactionTypes::SALE_ALIASES);
        $period ? $q->whereBetween('h.transdate', [$f->from, $f->to]) : $q->where('h.transdate', '<=', $f->to);
        $this->notVoid($q, 'h.status');
        $this->notVoid($q, 'd.status');
        $this->headerFilters($q, $f);

        $classes = [];
        if ($f->includesProductSales()) {
            $classes[] = self::productLineSql();
        }
        if ($f->includesServiceIncome()) {
            $classes[] = self::serviceLineSql();
        }
        $classes ? $q->whereRaw('('.implode(' OR ', $classes).')') : $q->whereRaw('1 = 0');
        if ($f->category !== null) {
            $q->whereIn('d.itemid', $this->categoryProductIds($f));
        }

        return $q;
    }

    public function purchaseLines(AnalyticsFilter $f): Builder
    {
        $q = DB::table('trans_detail as d')
            ->join('transactions as h', fn ($j) => $j->on('h.transid', '=', 'd.transid')->on('h.businessid', '=', 'd.businessid'))
            ->where('d.businessid', $f->businessid)->where('h.businessid', $f->businessid)
            ->whereIn('h.type', TransactionTypes::PURCHASE_ALIASES)
            ->whereIn('d.type', TransactionTypes::PURCHASE_ALIASES)
            ->whereBetween('h.transdate', [$f->from, $f->to]);
        $this->notVoid($q, 'h.status');
        $this->notVoid($q, 'd.status');
        $this->headerFilters($q, $f);
        if ($f->category !== null) {
            $q->whereIn('d.itemid', $this->categoryProductIds($f));
        }

        return $q;
    }

    public function expenses(AnalyticsFilter $f): Builder
    {
        $q = DB::table('expenses as e')
            ->where('e.businessid', $f->businessid)
            ->whereBetween('e.expdate', [$f->from, $f->to])
            ->where(fn ($w) => $w->whereNull('e.approval')->orWhereNotIn('e.approval', config('analytics.excluded_expense_approvals')));
        $this->notVoid($q, 'e.status');
        if (! $f->includesExpenses()) {
            $q->whereRaw('1 = 0');
        }

        return $q;
    }

    private function categoryProductIds(AnalyticsFilter $f): Builder
    {
        return DB::table('product')->select('id')->where('businessid', $f->businessid)->where('type', $f->category);
    }

    private function products(AnalyticsFilter $f): Builder
    {
        $q = DB::table('product as p')->where('p.businessid', $f->businessid)
            ->where(fn ($w) => $w->whereNull('p.cat')->orWhere('p.cat', '<>', 'Service'));
        $this->notVoid($q, 'p.status');
        if ($f->category !== null) {
            $q->where('p.type', $f->category);
        }

        return $q;
    }

    // ─────────────────────────── KPIs ───────────────────────────

    /**
     * Sale-line aggregates per time bucket (one grouped scan, reused by the
     * KPI totals, the trend chart and inventory movement).
     *
     * @return array<string, array<string, float>> bucket key => measures
     */
    public function lineBuckets(AnalyticsFilter $f, string $g): array
    {
        return $this->cached('lines', $f, [$g], function () use ($f, $g) {
            $keys = DateBucket::keys($f->from, $f->to, $g);
            $zero = ['product_revenue' => 0.0, 'cogs' => 0.0, 'units' => 0.0, 'service_income' => 0.0, 'service_cost' => 0.0];
            $out = array_fill_keys($keys, $zero);
            if (! $f->includesSales()) {
                return $out;
            }
            $b = DateBucket::sql('h.transdate', $g);
            $p = self::productLineSql();
            $sv = self::serviceLineSql();
            foreach ($this->saleLines($f)->selectRaw("$b AS b,
                COALESCE(SUM(CASE WHEN $p THEN d.total_amount ELSE 0 END), 0) AS product_revenue,
                COALESCE(SUM(CASE WHEN $p THEN d.material_cost ELSE 0 END), 0) AS cogs,
                COALESCE(SUM(CASE WHEN $p THEN d.qnty ELSE 0 END), 0) AS units,
                COALESCE(SUM(CASE WHEN $sv THEN d.total_amount ELSE 0 END), 0) AS service_income,
                COALESCE(SUM(CASE WHEN $sv THEN d.material_cost ELSE 0 END), 0) AS service_cost")
                ->groupBy(DB::raw($b))->get() as $r) {
                if (isset($out[$r->b])) {
                    foreach ($zero as $m => $_) {
                        $out[$r->b][$m] += (float) $r->{$m};
                    }
                }
            }

            return $out;
        });
    }

    /**
     * Legacy sale headers with no lines at all ("unitemised"), per bucket.
     *
     * @return array<string, float>
     */
    public function unitemisedBuckets(AnalyticsFilter $f, string $g): array
    {
        return $this->cached('unitemised', $f, [$g], function () use ($f, $g) {
            $out = array_fill_keys(DateBucket::keys($f->from, $f->to, $g), 0.0);
            if (! $f->includesProductSales() || $f->category !== null || ! $this->hasUnitemisedSales($f->businessid)) {
                return $out;
            }
            $b = DateBucket::sql('h.transdate', $g);
            foreach ($this->saleHeaders($f)->whereNotExists(fn ($e) => $this->linesOf($e, $f))
                ->selectRaw("$b AS b, SUM(h.amounttotal) AS t")->groupBy(DB::raw($b))->get() as $r) {
                if (isset($out[$r->b])) {
                    $out[$r->b] += (float) $r->t;
                }
            }

            return $out;
        });
    }

    /**
     * Whether the business has ANY sale header without lines (legacy data only).
     * Remembered per data version, so the anti-join runs once per change, not per filter.
     */
    public function hasUnitemisedSales(string $businessid): bool
    {
        $check = fn () => DB::table('transactions as h')->where('h.businessid', $businessid)
            ->whereIn('h.type', TransactionTypes::SALE_ALIASES)
            ->whereNotExists(fn ($e) => $e->select(DB::raw(1))->from('trans_detail as d')
                ->whereColumn('d.transid', 'h.transid')->whereColumn('d.businessid', 'h.businessid'))
            ->exists();
        if ((int) config('analytics.cache_minutes', 10) <= 0) {
            return $check();
        }
        try {
            return (bool) \Illuminate\Support\Facades\Cache::remember('m24:analytics:unitemised:'.$businessid.':'.app(DataVersion::class)->for($businessid), now()->addDay(), $check);
        } catch (\Throwable) {
            return $check();
        }
    }

    /**
     * Other income entries (Phase 5, income_entries) per bucket. Counted as
     * "other income" when the filters include service income and no customer
     * filter / unpaid-only filter excludes them.
     *
     * @return array<string, float>
     */
    public function incomeBuckets(AnalyticsFilter $f, string $g): array
    {
        return $this->cached('income', $f, [$g], function () use ($f, $g) {
            $out = array_fill_keys(DateBucket::keys($f->from, $f->to, $g), 0.0);
            if (! $f->includesServiceIncome() || ! in_array($f->paymentStatus, ['all', 'paid'], true)
                || ! \Illuminate\Support\Facades\Schema::hasTable('income_entries')) {
                return $out;
            }
            $b = DateBucket::sql('i.received_date', $g);
            $q = DB::table('income_entries as i')->where('i.businessid', $f->businessid)->where('i.status', 'active')
                ->whereBetween('i.received_date', [$f->from->startOfDay()->toDateTimeString(), $f->to->endOfDay()->toDateTimeString()])
                ->when($f->customerid !== null, fn ($w) => $w->where('i.customer_id', $f->customerid));
            foreach ($q->selectRaw("$b AS b, SUM(i.amount) AS t")->groupBy(DB::raw($b))->get() as $r) {
                if (isset($out[$r->b])) {
                    $out[$r->b] += (float) $r->t;
                }
            }

            return $out;
        });
    }

    /** Line-level sales measures (revenue, COGS, gross profit) = the sum of the period's buckets. */
    public function salesTotals(AnalyticsFilter $f): array
    {
        $t = ['product_revenue' => 0.0, 'cogs' => 0.0, 'units' => 0.0, 'service_income' => 0.0, 'service_cost' => 0.0];
        foreach ($this->lineBuckets($f, $f->granularity) as $bucket) {
            foreach ($bucket as $m => $v) {
                $t[$m] += $v;
            }
        }
        $unitemised = array_sum($this->unitemisedBuckets($f, $f->granularity));
        $otherIncome = array_sum($this->incomeBuckets($f, $f->granularity));

        $productRevenue = $t['product_revenue'] + $unitemised;
        $serviceIncome = $t['service_income'] + $otherIncome;
        $revenue = $productRevenue + $serviceIncome;
        $gross = $revenue - $t['cogs'] - $t['service_cost'];

        return [
            'sales_revenue' => round($productRevenue, 2),
            'unitemised_sales' => round($unitemised, 2),
            'other_income' => round($serviceIncome, 2),
            'income_entries' => round($otherIncome, 2),
            'total_revenue' => round($revenue, 2),
            'cogs' => round($t['cogs'], 2),
            'service_costs' => round($t['service_cost'], 2),
            'gross_profit' => round($gross, 2),
            'gross_margin' => $revenue > 0 ? round($gross / $revenue * 100, 1) : null,
            'units_sold' => round($t['units'], 4),
        ];
    }

    /** Header-level sales measures (count, cash collected). */
    public function salesHeaderTotals(AnalyticsFilter $f): array
    {
        if (! $f->includesSales()) {
            return ['sales_count' => 0, 'invoiced' => 0.0, 'cash_received' => 0.0];
        }
        $q = $this->saleHeaders($f);
        $x = $this->share($q, $f, 'sale');
        $row = $q->selectRaw("COUNT(CASE WHEN h.category IS NULL OR h.category <> 'Return' THEN 1 END) AS n, COALESCE(SUM(h.amounttotal * $x), 0) AS invoiced, COALESCE(SUM(({$this->paidSql()}) * $x), 0) AS cash")->first();

        return ['sales_count' => (int) $row->n, 'invoiced' => round((float) $row->invoiced, 2), 'cash_received' => round((float) $row->cash, 2)];
    }

    public static function balanceSql(): string
    {
        // Credit notes (category Return, negative) reduce what the customer owes until refunded.
        return "CASE WHEN h.category = 'Return' THEN h.amounttotal - h.amountpaid WHEN h.amounttotal - h.amountpaid > 0 THEN h.amounttotal - h.amountpaid ELSE 0 END";
    }

    public static function paidSql(): string
    {
        // Refunds on credit notes are negative cash.
        return "CASE WHEN h.category = 'Return' THEN h.amountpaid WHEN h.amountpaid > h.amounttotal THEN h.amounttotal WHEN h.amountpaid < 0 THEN 0 ELSE h.amountpaid END";
    }

    /**
     * Share of each invoice that belongs to the category filter (1 when no category).
     * Invoice-level amounts (cash, balances, bills) are allocated to a category in
     * proportion to its lines, so "Drinks" never shows the cash of the bread on the same invoice.
     * Adds a LEFT JOIN to $q and returns the SQL factor.
     */
    private function share(Builder $q, AnalyticsFilter $f, string $kind): string
    {
        if ($f->category === null) {
            return '1';
        }
        $sub = DB::table('trans_detail as d')
            ->join('transactions as h', fn ($j) => $j->on('h.transid', '=', 'd.transid')->on('h.businessid', '=', 'd.businessid'))
            ->where('d.businessid', $f->businessid)->where('h.businessid', $f->businessid)
            ->whereIn('d.itemid', $this->categoryProductIds($f))
            ->selectRaw('d.transid AS transid, SUM(d.total_amount) AS cat_total')
            ->groupBy('d.transid');
        $this->notVoid($sub, 'd.status');
        $kind === 'sale' ? $sub->whereRaw(self::productLineSql()) : $sub->whereIn('d.type', TransactionTypes::PURCHASE_ALIASES);
        $q->leftJoinSub($sub, 'cs', 'cs.transid', '=', 'h.transid');

        return '(CASE WHEN h.amounttotal > 0 AND COALESCE(cs.cat_total, 0) < h.amounttotal THEN COALESCE(cs.cat_total, 0) / h.amounttotal '
            .'WHEN COALESCE(cs.cat_total, 0) > 0 THEN 1 ELSE 0 END)';
    }

    /** Outstanding customer balances as of the end of the period. */
    public function receivables(AnalyticsFilter $f): float
    {
        if (! $f->includesSales()) {
            return 0.0;
        }
        $q = $this->saleHeaders($f, false);
        $x = $this->share($q, $f, 'sale');

        return round((float) $q->sum(DB::raw("({$this->balanceSql()}) * $x")), 2);
    }

    /** Outstanding supplier balances as of the end of the period. */
    public function payables(AnalyticsFilter $f): float
    {
        if (! $f->includesPurchases()) {
            return 0.0;
        }
        $q = $this->purchaseHeaders($f, false);
        $x = $this->share($q, $f, 'purchase');

        return round((float) $q->sum(DB::raw("({$this->balanceSql()}) * $x")), 2);
    }

    public function purchasesTotal(AnalyticsFilter $f): array
    {
        if (! $f->includesPurchases()) {
            return ['purchases' => 0.0, 'purchases_count' => 0, 'purchases_paid' => 0.0];
        }
        $q = $this->purchaseHeaders($f);
        $x = $this->share($q, $f, 'purchase');
        $row = $q->selectRaw("COUNT(*) AS n, COALESCE(SUM(h.amounttotal * $x), 0) AS total, COALESCE(SUM(({$this->paidSql()}) * $x), 0) AS paid")->first();

        return ['purchases' => round((float) $row->total, 2), 'purchases_count' => (int) $row->n, 'purchases_paid' => round((float) $row->paid, 2)];
    }

    public function expensesTotal(AnalyticsFilter $f): array
    {
        $row = $this->expenses($f)->selectRaw("COUNT(*) AS n, COALESCE(SUM(e.amount), 0) AS total,
            COALESCE(SUM(CASE WHEN e.approval = 'Pending' THEN e.amount ELSE 0 END), 0) AS pending")->first();

        return ['operating_expenses' => round((float) $row->total, 2), 'expenses_count' => (int) $row->n, 'expenses_pending_approval' => round((float) $row->pending, 2)];
    }

    /** Current stock snapshot (inventory is not historical in the legacy schema). */
    public function inventory(AnalyticsFilter $f): array
    {
        $threshold = (float) config('analytics.low_stock_threshold');
        $row = $this->products($f)->selectRaw('
            COALESCE(SUM(CASE WHEN p.qnty > 0 THEN p.totalprice ELSE 0 END), 0) AS value,
            COALESCE(SUM(CASE WHEN p.qnty > 0 THEN 1 ELSE 0 END), 0) AS in_stock,
            COALESCE(SUM(CASE WHEN p.qnty <= COALESCE(p.reorder_level, ?) THEN 1 ELSE 0 END), 0) AS low', [$threshold])->first();

        return ['inventory_value' => round((float) $row->value, 2), 'products_in_stock' => (int) $row->in_stock, 'low_stock_count' => (int) $row->low];
    }

    public function customers(AnalyticsFilter $f): array
    {
        $base = DB::table('customer')->where('businessid', $f->businessid)->where('type', 'Customer')->where('status', 'Active');
        if ($f->customerid !== null) {
            $base->where('id', $f->customerid);
        }
        $active = $f->includesSales() ? (int) $this->saleHeaders($f)->distinct()->count('h.customerid') : 0;

        return [
            'total_customers' => (clone $base)->count(),
            'new_customers' => (clone $base)->whereBetween('created_at', [$f->from, $f->to])->count(),
            'active_customers' => $active,
        ];
    }

    /** All KPIs for the period, with growth against the previous period. */
    public function kpis(AnalyticsFilter $f): array
    {
        $sales = $this->salesTotals($f);
        $headers = $this->salesHeaderTotals($f);
        $expenses = $this->expensesTotal($f);
        $prev = $this->salesTotals($f->previous());
        $prevCount = $this->salesHeaderTotals($f->previous())['sales_count'];

        $k = array_merge($sales, $headers, $this->purchasesTotal($f), $expenses, $this->inventory($f), $this->customers($f), [
            'operating_profit' => round($sales['gross_profit'] - $expenses['operating_expenses'], 2),
            'receivables' => $this->receivables($f),
            'payables' => $this->payables($f),
            'average_transaction_value' => $headers['sales_count'] > 0 ? round($sales['total_revenue'] / $headers['sales_count'], 2) : 0.0,
            'previous_revenue' => $prev['total_revenue'],
            'previous_gross_profit' => $prev['gross_profit'],
            'previous_sales_count' => $prevCount,
        ]);
        $k['sales_growth'] = self::growth($k['total_revenue'], $k['previous_revenue']);
        $k['gross_profit_growth'] = self::growth($k['gross_profit'], $k['previous_gross_profit']);

        return $k;
    }

    public static function growth(float $current, float $previous): ?float
    {
        return $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : null;
    }

    // ─────────────────────────── charts ───────────────────────────

    /** Time series for the trend charts, bucketed by the filter granularity. */
    public function trend(AnalyticsFilter $f, ?string $granularity = null): array
    {
        $g = $granularity ?? $f->granularity;
        $keys = DateBucket::keys($f->from, $f->to, $g);
        $zero = array_fill_keys($keys, 0.0);
        $hb = DateBucket::sql('h.transdate', $g);

        $revenue = $gross = $units = $zero;
        $unitemised = $this->unitemisedBuckets($f, $g);
        $income = $this->incomeBuckets($f, $g);
        foreach ($this->lineBuckets($f, $g) as $key => $m) {
            $revenue[$key] = $m['product_revenue'] + $m['service_income'] + $unitemised[$key] + $income[$key];
            $gross[$key] = $revenue[$key] - $m['cogs'] - $m['service_cost'];
            $units[$key] = $m['units'];
        }

        $cash = $purchases = $zero;
        if ($f->includesSales()) {
            $q = $this->saleHeaders($f);
            $cash = $this->bucketSum($q, $hb, "({$this->paidSql()}) * ".$this->share($q, $f, 'sale'), $zero);
        }
        if ($f->includesPurchases()) {
            $q = $this->purchaseHeaders($f);
            $purchases = $this->bucketSum($q, $hb, 'h.amounttotal * '.$this->share($q, $f, 'purchase'), $zero);
        }
        $eb = DateBucket::sql('e.expdate', $g);
        $expenses = $this->bucketSum($this->expenses($f), $eb, 'e.amount', $zero);

        $operating = [];
        foreach ($keys as $key) {
            $operating[$key] = $gross[$key] - $expenses[$key];
        }

        return [
            'granularity' => $g,
            'keys' => $keys,
            'labels' => array_map(fn ($k) => self::bucketLabel($k, $g), $keys),
            'revenue' => self::values($revenue),
            'gross_profit' => self::values($gross),
            'operating_profit' => self::values($operating),
            'cash_received' => self::values($cash),
            'expenses' => self::values($expenses),
            'purchases' => self::values($purchases),
            'expenditure' => self::values(array_map(fn ($a, $b) => $a + $b, $expenses, $purchases)),
            'units_sold' => self::values($units),
        ];
    }

    private function bucketSum(?Builder $q, string $bucket, string $expr, array $zero): array
    {
        $out = $zero;
        if ($q === null) {
            return $out;
        }
        foreach ($q->selectRaw("$bucket AS b, SUM($expr) AS t")->groupBy(DB::raw($bucket))->get() as $r) {
            if (isset($out[$r->b])) {
                $out[$r->b] += (float) $r->t;
            }
        }

        return $out;
    }

    private static function values(array $series): array
    {
        return array_map(fn ($v) => round((float) $v, 2), array_values($series));
    }

    public static function bucketLabel(string $key, string $granularity): string
    {
        return match ($granularity) {
            'year' => $key,
            'month' => CarbonImmutable::createFromFormat('Y-m-d', $key.'-01')->format('M Y'),
            'week' => 'Wk '.CarbonImmutable::parse($key)->format('d M'),
            default => CarbonImmutable::parse($key)->format('d M'),
        };
    }

    public function topProducts(AnalyticsFilter $f, int $limit = 10, string $orderBy = 'revenue'): array
    {
        if (! $f->includesProductSales()) {
            return [];
        }
        $rows = $this->cached('products', $f, [], fn () => $this->saleLines($f)->whereRaw(self::productLineSql())
            ->selectRaw('d.itemid, MAX(d.name) AS name, SUM(d.qnty) AS qty, SUM(d.total_amount) AS revenue, SUM(d.total_amount - d.material_cost) AS gross_profit')
            ->groupBy('d.itemid')->get()
            ->map(fn ($r) => ['id' => (int) $r->itemid, 'name' => $r->name, 'qty' => (float) $r->qty,
                'revenue' => round((float) $r->revenue, 2), 'gross_profit' => round((float) $r->gross_profit, 2),
                'margin' => (float) $r->revenue > 0 ? round($r->gross_profit / $r->revenue * 100, 1) : null])
            ->all());
        $sortKey = $orderBy === 'profit' ? 'gross_profit' : 'revenue';
        usort($rows, fn ($a, $b) => [$b[$sortKey], $b['revenue']] <=> [$a[$sortKey], $a['revenue']]);

        return array_slice($rows, 0, $limit);
    }

    /** Top customers by invoiced amount (header totals, one row per invoice). */
    public function topCustomers(AnalyticsFilter $f, int $limit = 10): array
    {
        if (! $f->includesSales()) {
            return [];
        }

        $q = $this->saleHeaders($f);
        $x = $this->share($q, $f, 'sale');

        return $q->leftJoin('customer as c', fn ($j) => $j->on('c.id', '=', 'h.customerid')->on('c.businessid', '=', 'h.businessid'))
            ->selectRaw("h.customerid, MAX(c.name) AS name, COUNT(*) AS invoices, SUM(h.amounttotal * $x) AS invoiced, SUM(({$this->balanceSql()}) * $x) AS outstanding")
            ->groupBy('h.customerid')->orderByDesc('invoiced')->limit($limit)->get()
            ->map(fn ($r) => ['id' => (int) $r->customerid, 'name' => $r->name ?: 'Walk-in / unknown', 'invoices' => (int) $r->invoices,
                'invoiced' => round((float) $r->invoiced, 2), 'outstanding' => round((float) $r->outstanding, 2)])
            ->all();
    }

    public function salesByCategory(AnalyticsFilter $f): array
    {
        if (! $f->includesSales()) {
            return [];
        }
        $sv = self::serviceLineSql();
        $merged = [];
        // One scan: service lines are grouped apart (their itemid is a service, not a product).
        foreach ($this->saleLines($f)
            ->leftJoin('product as p', fn ($j) => $j->on('p.id', '=', 'd.itemid')->on('p.businessid', '=', 'd.businessid'))
            ->selectRaw("CASE WHEN $sv THEN 1 ELSE 0 END AS svc, p.type AS category, SUM(d.total_amount) AS revenue")
            ->groupBy('svc', 'p.type')->get() as $r) {
            $key = (int) $r->svc === 1 ? 'Services' : ((($r->category ?? '') === '') ? 'Uncategorised' : $r->category);
            $merged[$key] = ($merged[$key] ?? 0) + (float) $r->revenue;
        }
        $rows = [];
        foreach ($merged as $category => $revenue) {
            if ($revenue != 0.0) {
                $rows[] = ['category' => $category, 'revenue' => round($revenue, 2)];
            }
        }
        usort($rows, fn ($a, $b) => $b['revenue'] <=> $a['revenue']);

        return $rows;
    }

    /** Cash collected on sales by payment method, plus what is still owed (credit). */
    public function paymentMethods(AnalyticsFilter $f): array
    {
        if (! $f->includesSales()) {
            return [];
        }
        $labels = config('analytics.payment_methods');
        $q = $this->saleHeaders($f);
        $x = $this->share($q, $f, 'sale');
        $rows = $q->selectRaw("h.payment_method AS method, SUM(({$this->paidSql()}) * $x) AS paid, SUM(({$this->balanceSql()}) * $x) AS owed, COUNT(*) AS n")
            ->groupBy('h.payment_method')->get();

        $merged = [];
        $owed = 0.0;
        foreach ($rows as $r) {
            $owed += (float) $r->owed;
            $key = isset($labels[$r->method]) ? $r->method : 'unrecorded';
            $merged[$key]['paid'] = ($merged[$key]['paid'] ?? 0) + (float) $r->paid;
            $merged[$key]['n'] = ($merged[$key]['n'] ?? 0) + (int) $r->n;
        }
        $out = [];
        foreach ($merged as $method => $m) {
            if ($m['paid'] > 0) {
                $out[] = ['method' => $method, 'label' => $labels[$method] ?? 'Not recorded', 'amount' => round($m['paid'], 2), 'count' => $m['n']];
            }
        }
        if ($owed > 0) {
            $out[] = ['method' => 'outstanding', 'label' => 'Still owed (credit)', 'amount' => round($owed, 2), 'count' => null];
        }
        usort($out, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        return $out;
    }

    /** Stock in (purchases) vs stock out (sales) per bucket, in units and at cost. */
    public function inventoryMovement(AnalyticsFilter $f): array
    {
        $g = $f->granularity;
        $keys = DateBucket::keys($f->from, $f->to, $g);
        $zero = array_fill_keys($keys, 0.0);
        $hb = DateBucket::sql('h.transdate', $g);
        $inQty = $inValue = $outQty = $outValue = $zero;

        if ($f->includesPurchases()) {
            foreach ($this->purchaseLines($f)->selectRaw("$hb AS b, SUM(d.qnty) AS q, SUM(d.total_amount) AS v")->groupBy(DB::raw($hb))->get() as $r) {
                if (isset($inQty[$r->b])) {
                    $inQty[$r->b] = (float) $r->q;
                    $inValue[$r->b] = (float) $r->v;
                }
            }
        }
        foreach ($this->lineBuckets($f, $g) as $key => $m) {
            $outQty[$key] = $m['units'];
            $outValue[$key] = $m['cogs'];
        }

        return [
            'labels' => array_map(fn ($k) => self::bucketLabel($k, $g), $keys),
            'in_qty' => self::values($inQty), 'out_qty' => self::values($outQty),
            'in_value' => self::values($inValue), 'out_value' => self::values($outValue),
        ];
    }

    /** Outstanding customer balances by age (days past due date) as of the period end. */
    public function receivablesAging(AnalyticsFilter $f): array
    {
        $buckets = ['Not yet due' => 0.0, '1–30 days' => 0.0, '31–60 days' => 0.0, '61–90 days' => 0.0, 'Over 90 days' => 0.0];
        if (! $f->includesSales()) {
            return $buckets;
        }
        $asOf = $f->to->lt(CarbonImmutable::now()) ? $f->to : CarbonImmutable::now();
        $d30 = $asOf->subDays(30);
        $d60 = $asOf->subDays(60);
        $d90 = $asOf->subDays(90);
        $q = $this->saleHeaders($f, false);
        $bal = '('.$this->balanceSql().') * '.$this->share($q, $f, 'sale');
        $due = 'COALESCE(h.duedate, h.transdate)';
        $row = $q->selectRaw("
            COALESCE(SUM(CASE WHEN $due >= ? THEN $bal ELSE 0 END), 0) AS cur,
            COALESCE(SUM(CASE WHEN $due < ? AND $due >= ? THEN $bal ELSE 0 END), 0) AS b30,
            COALESCE(SUM(CASE WHEN $due < ? AND $due >= ? THEN $bal ELSE 0 END), 0) AS b60,
            COALESCE(SUM(CASE WHEN $due < ? AND $due >= ? THEN $bal ELSE 0 END), 0) AS b90,
            COALESCE(SUM(CASE WHEN $due < ? THEN $bal ELSE 0 END), 0) AS older",
            [$asOf, $asOf, $d30, $d30, $d60, $d60, $d90, $d90])->first();

        return array_combine(array_keys($buckets), array_map(fn ($v) => round((float) $v, 2), [$row->cur, $row->b30, $row->b60, $row->b90, $row->older]));
    }

    /** Same period across several businesses (the user's businesses, filters that are business-neutral). */
    public function compareBusinesses(AnalyticsFilter $f, iterable $businesses): array
    {
        $out = [];
        foreach ($businesses as $b) {
            $bf = $f->with(['businessid' => $b->businessid, 'category' => null, 'customerid' => null]);
            $s = $this->salesTotals($bf);
            $e = $this->expensesTotal($bf)['operating_expenses'];
            $out[] = ['businessid' => $b->businessid, 'name' => $b->name, 'revenue' => $s['total_revenue'], 'gross_profit' => $s['gross_profit'],
                'expenses' => $e, 'operating_profit' => round($s['gross_profit'] - $e, 2),
                'growth' => self::growth($s['total_revenue'], $this->salesTotals($bf->previous())['total_revenue'])];
        }

        return $out;
    }

    /** Latest sale / purchase invoices matching the filters. */
    public function recentTransactions(AnalyticsFilter $f, int $limit = 10, bool $sales = true, bool $purchases = true): array
    {
        $parts = [];
        if ($sales && $f->includesSales()) {
            $parts[] = $this->saleHeaders($f);
        }
        if ($purchases && $f->includesPurchases()) {
            $parts[] = $this->purchaseHeaders($f);
        }
        $rows = collect();
        foreach ($parts as $q) {
            $rows = $rows->concat($q->leftJoin('customer as c', fn ($j) => $j->on('c.id', '=', 'h.customerid')->on('c.businessid', '=', 'h.businessid'))
                ->select('h.id', 'h.transid', 'h.type', 'h.transdate', 'h.duedate', 'h.amounttotal', 'h.amountpaid', 'h.payment_method', 'c.name as party')
                ->orderByDesc('h.transdate')->orderByDesc('h.id')->limit($limit)->get());
        }

        return $rows->sortByDesc(fn ($r) => [(string) $r->transdate, $r->id])->take($limit)->values()
            ->map(function ($r) {
                $isSale = TransactionTypes::normalise($r->type) === 'sale';
                $balance = max(0, (float) $r->amounttotal - (float) $r->amountpaid);

                return ['id' => (int) $r->id, 'transid' => $r->transid, 'kind' => $isSale ? 'sale' : 'purchase',
                    'date' => $r->transdate ? CarbonImmutable::parse($r->transdate)->toDateString() : null,
                    'party' => $r->party ?: ($isSale ? 'Walk-in / unknown' : 'Unknown supplier'),
                    'total' => round((float) $r->amounttotal, 2), 'paid' => round(min((float) $r->amountpaid, (float) $r->amounttotal), 2), 'balance' => round($balance, 2),
                    'status' => $balance <= 0 ? 'paid' : ((float) $r->amountpaid > 0 ? 'partial' : 'unpaid'),
                    'method' => $r->payment_method ? (config('analytics.payment_methods')[$r->payment_method] ?? $r->payment_method) : null];
            })->all();
    }
}
