<?php

namespace App\Services\Analytics;

use App\Models\Platform\SubscriptionInvoice;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Actionable insights for the business dashboard (Phase 4). Every list is
 * a bounded, aggregated query scoped to one businessid.
 */
class BusinessInsights
{
    public function __construct(private BusinessAnalytics $analytics) {}

    public function lowStock(AnalyticsFilter $f, int $limit = 8): array
    {
        $threshold = (float) config('analytics.low_stock_threshold');
        $q = DB::table('product as p')->where('p.businessid', $f->businessid)
            ->where(fn ($w) => $w->whereNull('p.cat')->orWhere('p.cat', '<>', 'Service'))
            ->where(fn ($w) => $w->whereNull('p.status')->orWhereNotIn('p.status', config('analytics.void_statuses')))
            ->whereRaw('p.qnty <= COALESCE(p.reorder_level, ?)', [$threshold]);
        if ($f->category !== null) {
            $q->where('p.type', $f->category);
        }

        return [
            'count' => (clone $q)->count(),
            'items' => $q->orderBy('p.qnty')->orderBy('p.name')->limit($limit)
                ->get(['p.id', 'p.name', 'p.type', 'p.qnty', 'p.reorder_level'])
                ->map(fn ($r) => ['id' => (int) $r->id, 'name' => $r->name, 'category' => $r->type, 'qty' => (float) $r->qnty,
                    'reorder_level' => (float) ($r->reorder_level ?? $threshold), 'out_of_stock' => (float) $r->qnty <= 0])->all(),
        ];
    }

    /** Sale invoices with a balance whose due date has passed (as of today). */
    public function overdueInvoices(AnalyticsFilter $f, int $limit = 8): array
    {
        if (! $f->includesSales()) {
            return ['count' => 0, 'total' => 0.0, 'items' => []];
        }
        $today = CarbonImmutable::now()->startOfDay();
        $q = $this->analytics->saleHeaders($f->with(['to' => CarbonImmutable::now()]), false)
            ->whereColumn('h.amounttotal', '>', 'h.amountpaid')
            ->whereNotNull('h.duedate')->where('h.duedate', '<', $today);
        $sum = (clone $q)->selectRaw('COUNT(*) AS n, COALESCE(SUM(h.amounttotal - h.amountpaid), 0) AS t')->first();

        $items = $q->leftJoin('customer as c', fn ($j) => $j->on('c.id', '=', 'h.customerid')->on('c.businessid', '=', 'h.businessid'))
            ->orderBy('h.duedate')->limit($limit)
            ->get(['h.id', 'h.transid', 'h.duedate', 'h.amounttotal', 'h.amountpaid', 'c.name as customer'])
            ->map(fn ($r) => ['id' => (int) $r->id, 'transid' => $r->transid, 'customer' => $r->customer ?: 'Walk-in / unknown',
                'due' => CarbonImmutable::parse($r->duedate)->toDateString(),
                'days_overdue' => (int) CarbonImmutable::parse($r->duedate)->startOfDay()->diffInDays($today),
                'balance' => round((float) $r->amounttotal - (float) $r->amountpaid, 2)])->all();

        return ['count' => (int) $sum->n, 'total' => round((float) $sum->t, 2), 'items' => $items];
    }

    /** Expense categories that grew sharply compared with the previous period. */
    public function expenseSpikes(AnalyticsFilter $f): array
    {
        if (! $f->includesExpenses()) {
            return [];
        }
        $current = $this->byCategory($f);
        $previous = $this->byCategory($f->previous());
        $total = array_sum($current);
        $ratio = (float) config('analytics.expense_spike_ratio');
        $minShare = (float) config('analytics.expense_spike_min_share');
        $names = DB::table('dropdown')->where('businessid', $f->businessid)->whereIn('id', array_keys($current))->pluck('keyword', 'id');

        $out = [];
        foreach ($current as $cat => $amount) {
            $before = $previous[$cat] ?? 0.0;
            if ($total <= 0 || $amount / $total < $minShare) {
                continue;
            }
            if ($before > 0 && $amount >= $before * $ratio) {
                $out[] = ['category' => $names[$cat] ?? 'Category #'.$cat, 'current' => round($amount, 2), 'previous' => round($before, 2),
                    'change' => round(($amount - $before) / $before * 100, 1)];
            } elseif ($before <= 0 && array_sum($previous) > 0) {
                $out[] = ['category' => $names[$cat] ?? 'Category #'.$cat, 'current' => round($amount, 2), 'previous' => 0.0, 'change' => null];
            }
        }
        usort($out, fn ($a, $b) => ($b['current'] - $b['previous']) <=> ($a['current'] - $a['previous']));

        return array_slice($out, 0, 5);
    }

    /** @return array<int|string, float> */
    private function byCategory(AnalyticsFilter $f): array
    {
        return $this->analytics->expenses($f)->selectRaw('e.category AS cat, SUM(e.amount) AS t')->groupBy('e.category')
            ->pluck('t', 'cat')->map(fn ($v) => (float) $v)->all();
    }

    /** Revenue change vs the previous period, and a run of consecutive weekly declines. */
    public function salesDecline(AnalyticsFilter $f, array $kpis): ?array
    {
        if (! $f->includesSales()) {
            return null;
        }
        $change = $kpis['sales_growth'];
        $weeks = $this->analytics->trend($f->with([
            'from' => CarbonImmutable::now()->startOfWeek(\Carbon\CarbonInterface::MONDAY)->subWeeks(4),
            'to' => CarbonImmutable::now()->startOfWeek(\Carbon\CarbonInterface::MONDAY)->subSecond(),
        ]), 'week')['revenue'];
        $streak = 0;
        for ($i = count($weeks) - 1; $i > 0 && $weeks[$i] < $weeks[$i - 1]; $i--) {
            $streak++;
        }
        $declining = ($change !== null && $change / 100 <= (float) config('analytics.decline_threshold')) || $streak >= 3;

        return ['declining' => $declining, 'change' => $change, 'weekly_decline_streak' => $streak, 'last_weeks' => $weeks,
            'previous_revenue' => $kpis['previous_revenue'], 'revenue' => $kpis['total_revenue']];
    }

    /** Products in stock with no sale in the last N days (ignores the period: about stock now). */
    public function slowMoving(AnalyticsFilter $f, int $limit = 8): array
    {
        $days = (int) config('analytics.slow_moving_days');
        $since = CarbonImmutable::now()->subDays($days);
        $q = DB::table('product as p')->where('p.businessid', $f->businessid)->where('p.qnty', '>', 0)
            ->where(fn ($w) => $w->whereNull('p.cat')->orWhere('p.cat', '<>', 'Service'))
            ->where(fn ($w) => $w->whereNull('p.status')->orWhereNotIn('p.status', config('analytics.void_statuses')))
            ->where(fn ($w) => $w->whereNull('p.created_at')->orWhere('p.created_at', '<', $since))
            // Products sold since the cutoff, from the lines' own date and type (index businessid,type,transdate):
            // one non-correlated set, no per-product lookups.
            ->whereNotIn('p.id', DB::table('trans_detail as d')->where('d.businessid', $f->businessid)
                ->whereIn('d.type', ['Sale', 'Sales', 'Income'])->where('d.transdate', '>=', $since)->select('d.itemid'));
        if ($f->category !== null) {
            $q->where('p.type', $f->category);
        }
        $sum = (clone $q)->selectRaw('COUNT(*) AS n, COALESCE(SUM(p.totalprice), 0) AS v')->first();

        return ['days' => $days, 'count' => (int) $sum->n, 'value' => round((float) $sum->v, 2),
            'items' => $q->orderByDesc('p.totalprice')->limit($limit)->get(['p.id', 'p.name', 'p.qnty', 'p.totalprice'])
                ->map(fn ($r) => ['id' => (int) $r->id, 'name' => $r->name, 'qty' => (float) $r->qnty, 'value' => round((float) $r->totalprice, 2)])->all()];
    }

    /** Latest audited actions in the business (who did what). */
    public function recentActivity(AnalyticsFilter $f, int $limit = 8): array
    {
        return DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->where('a.businessid', $f->businessid)->where('a.event', 'not like', 'authz.%')->where('a.event', 'not like', 'auth.%')
            ->orderByDesc('a.id')->limit($limit)->get(['a.event', 'a.created_at', 'u.name'])
            ->map(fn ($r) => ['event' => $r->event, 'text' => self::describe($r->event), 'user' => $r->name ?: 'System',
                'at' => $r->created_at ? CarbonImmutable::parse($r->created_at)->toIso8601String() : null,
                'ago' => $r->created_at ? CarbonImmutable::parse($r->created_at)->diffForHumans() : ''])->all();
    }

    public static function describe(string $event): string
    {
        return [
            'sale.created' => 'recorded a sale', 'purchase.created' => 'recorded a purchase', 'expense.created' => 'recorded an expense',
            'expense.approved' => 'approved an expense', 'expense.updated' => 'edited an expense', 'expense.deleted' => 'deleted an expense',
            'transaction.deleted' => 'deleted a transaction', 'transaction.updated' => 'edited a transaction',
            'transaction.line_deleted' => 'removed an invoice line', 'product.created' => 'added a product', 'product.updated' => 'updated a product',
            'customer.created' => 'added a customer', 'employee.created' => 'added an employee', 'business.switched' => 'switched business',
        ][$event] ?? match (true) {
            str_starts_with($event, 'rbac.') => 'changed roles & permissions',
            str_starts_with($event, 'subscription.'), str_starts_with($event, 'payment.') => 'updated billing',
            default => Str::of($event)->replace(['.', '_'], ' ')->lower()->toString(),
        };
    }

    /** Supplier bills and subscription invoices due soon or overdue. */
    public function upcomingObligations(AnalyticsFilter $f, bool $includeBills, bool $includeSubscription, int $limit = 8): array
    {
        $now = CarbonImmutable::now();
        $until = $now->addDays((int) config('analytics.obligation_window_days'))->endOfDay();
        $items = collect();

        if ($includeBills && $f->includesPurchases()) {
            $items = $items->concat($this->analytics->purchaseHeaders($f->with(['to' => $now]), false)
                ->whereColumn('h.amounttotal', '>', 'h.amountpaid')->whereNotNull('h.duedate')->where('h.duedate', '<=', $until)
                ->leftJoin('customer as c', fn ($j) => $j->on('c.id', '=', 'h.customerid')->on('c.businessid', '=', 'h.businessid'))
                ->orderBy('h.duedate')->limit($limit)->get(['h.id', 'h.transid', 'h.duedate', 'h.amounttotal', 'h.amountpaid', 'c.name'])
                ->map(fn ($r) => ['kind' => 'supplier_bill', 'label' => 'Bill '.$r->transid.' · '.($r->name ?: 'supplier'),
                    'due' => CarbonImmutable::parse($r->duedate)->toDateString(), 'amount' => round((float) $r->amounttotal - (float) $r->amountpaid, 2),
                    'overdue' => CarbonImmutable::parse($r->duedate)->lt($now->startOfDay())]));
        }
        if ($includeSubscription && \Illuminate\Support\Facades\Schema::hasTable('subscription_invoices')) {
            $items = $items->concat(SubscriptionInvoice::where('businessid', $f->businessid)->whereIn('status', SubscriptionInvoice::OUTSTANDING)
                ->where('due_at', '<=', $until)->orderBy('due_at')->limit($limit)->get()
                ->map(fn ($i) => ['kind' => 'subscription', 'label' => 'Mauzo24 subscription · '.$i->invoice_number,
                    'due' => $i->due_at?->toDateString(), 'amount' => round((float) $i->amount - (float) ($i->amount_paid ?? 0), 2),
                    'overdue' => $i->due_at?->lt($now->startOfDay()) ?? false]));
        }

        $sorted = $items->sortBy('due')->values();

        return ['count' => $sorted->count(), 'total' => round($sorted->sum('amount'), 2), 'items' => $sorted->take($limit)->all()];
    }
}
