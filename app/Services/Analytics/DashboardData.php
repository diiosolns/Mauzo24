<?php

namespace App\Services\Analytics;

use App\Models\Business;
use App\Models\User;
use App\Services\Rbac\BusinessAuthorizer;
use App\Services\Subscriptions\FeatureGate;

/**
 * Assembles the business dashboard payload for one filter set, applying the
 * viewer's permissions in the business being analysed. Used by the web
 * dashboard, its JSON endpoint and the API, so all three show the same data.
 *
 * Section → permission (on top of analytics.view):
 *   sales, profit, receivables, customers, payment methods → sales.view
 *   operating profit, expenses, expense insights           → sales.view + expenses.view / expenses.view
 *   purchases, payables, supplier bills                    → purchases.view
 *   inventory value, low stock, slow-moving, movement      → inventory.view
 *   subscription obligations                               → subscriptions.view
 * Charts additionally need the plan feature module.analytics.
 */
class DashboardData
{
    public function __construct(
        private BusinessAnalytics $analytics,
        private BusinessInsights $insights,
        private BusinessAuthorizer $authorizer,
        private FeatureGate $features,
    ) {}

    public function permissions(AnalyticsFilter $f, User $user): array
    {
        $has = fn (string $p) => $this->authorizer->has($user, $p, $f->businessid);

        return [
            'sales' => $has('sales.view'),
            'purchases' => $has('purchases.view'),
            'expenses' => $has('expenses.view'),
            'inventory' => $has('inventory.view'),
            'subscriptions' => $has('subscriptions.view'),
            'export' => $has('reports.export'),
            'charts' => $this->features->allows($f->businessid, 'module.analytics'),
            // quick actions
            'create_sale' => $has('sales.create'),
            'create_purchase' => $has('purchases.create'),
            'create_expense' => $has('expenses.create'),
            'adjust_inventory' => $has('inventory.adjust'),
            'manage_customers' => $has('customers.manage'),
        ];
    }

    /**
     * Cached per filter set, viewer permissions and data version: any recorded
     * change in the business produces a new version, and the key includes the
     * current hour so date-relative insights (overdue, due soon) stay correct.
     */
    public function build(AnalyticsFilter $f, User $user, array $only = []): array
    {
        $can = $this->permissions($f, $user);
        $ttl = (int) config('analytics.cache_minutes', 10);
        if ($ttl <= 0) {
            return $this->compute($f, $user, $only, $can);
        }
        $key = 'm24:analytics:'.md5(json_encode([$f->toQuery(), $f->from->toIso8601String(), $f->to->toIso8601String(), $only, $can,
            AnalyticsFilter::businessesFor($user)->pluck('businessid')->all(), app(DataVersion::class)->for($f->businessid), now()->format('Y-m-d H')]));

        try {
            return \Illuminate\Support\Facades\Cache::remember($key, now()->addMinutes($ttl), fn () => $this->compute($f, $user, $only, $can));
        } catch (\Throwable $e) {
            report($e); // a cache failure must never break the dashboard

            return $this->compute($f, $user, $only, $can);
        }
    }

    private function compute(AnalyticsFilter $f, User $user, array $only, array $can): array
    {
        return $this->analytics->remember(fn () => $this->assemble($f, $user, $only, $can));
    }

    private function assemble(AnalyticsFilter $f, User $user, array $only, array $can): array
    {
        $want = fn (string $part) => $only === [] || in_array($part, $only, true);
        $business = Business::where('businessid', $f->businessid)->first();

        $out = [
            'business' => ['businessid' => $f->businessid, 'name' => $business?->name, 'currency' => $business?->currency ?: 'TZS'],
            'filter' => $f->toQuery() + ['label' => $f->label(), 'from' => $f->from->toDateString(), 'to' => $f->to->toDateString()],
            'can' => $can,
        ];

        $kpis = null;
        if ($want('kpis') || $want('insights')) {
            $kpis = $this->kpis($f, $can);
        }
        if ($want('kpis')) {
            $out['kpis'] = $kpis;
        }
        if ($want('charts')) {
            $out['charts'] = $can['charts'] ? $this->charts($f, $can, $user) : ['locked' => true];
        }
        if ($want('insights')) {
            $out['insights'] = $this->insightsFor($f, $can, $kpis);
        }
        if ($want('recent')) {
            $out['recent'] = $this->analytics->recentTransactions($f, 10, $can['sales'], $can['purchases']);
        }

        return $out;
    }

    /** KPIs with sections the viewer may not see removed (null = hidden / not applicable). */
    private function kpis(AnalyticsFilter $f, array $can): array
    {
        $k = $this->analytics->kpis($f);
        $hide = fn (array $keys) => array_fill_keys($keys, null);

        if (! $can['sales']) {
            $k = array_merge($k, $hide(['sales_revenue', 'unitemised_sales', 'other_income', 'total_revenue', 'cogs', 'service_costs', 'gross_profit',
                'gross_margin', 'units_sold', 'sales_count', 'invoiced', 'cash_received', 'receivables', 'average_transaction_value', 'previous_revenue',
                'previous_gross_profit', 'previous_sales_count', 'sales_growth', 'gross_profit_growth', 'total_customers', 'new_customers', 'active_customers']));
        }
        if (! $can['purchases']) {
            $k = array_merge($k, $hide(['purchases', 'purchases_count', 'purchases_paid', 'payables']));
        }
        if (! $can['expenses']) {
            $k = array_merge($k, $hide(['operating_expenses', 'expenses_count', 'expenses_pending_approval']));
        }
        if (! $can['sales'] || ! $can['expenses']) {
            $k['operating_profit'] = null;
        }
        if (! $can['inventory']) {
            $k = array_merge($k, $hide(['inventory_value', 'products_in_stock', 'low_stock_count']));
        }

        // Streams excluded by the transaction-type / customer / category / payment filters are "not applicable".
        $k['applies'] = [
            'sales' => $f->includesSales(),
            'purchases' => $f->includesPurchases(),
            'expenses' => $f->includesExpenses(),
            'operating_profit' => $f->includesSales() && $f->includesExpenses(),
        ];

        return $k;
    }

    private function charts(AnalyticsFilter $f, array $can, User $user): array
    {
        $trend = $this->analytics->trend($f);
        $series = fn (array $keys) => array_intersect_key($trend, array_flip(array_merge(['granularity', 'keys', 'labels'], $keys)));
        $allowed = [];
        if ($can['sales']) {
            array_push($allowed, 'revenue', 'gross_profit', 'cash_received', 'units_sold');
        }
        if ($can['expenses']) {
            $allowed[] = 'expenses';
        }
        if ($can['purchases']) {
            $allowed[] = 'purchases';
        }
        if ($can['expenses'] && $can['purchases']) {
            $allowed[] = 'expenditure';
        }
        if ($can['sales'] && $can['expenses']) {
            $allowed[] = 'operating_profit';
        }

        $businesses = AnalyticsFilter::businessesFor($user);

        return [
            'trend' => $series($allowed),
            'top_products' => $can['sales'] ? $this->analytics->topProducts($f) : null,
            'top_customers' => $can['sales'] ? $this->analytics->topCustomers($f) : null,
            'sales_by_category' => $can['sales'] ? $this->analytics->salesByCategory($f) : null,
            'payment_methods' => $can['sales'] ? $this->analytics->paymentMethods($f) : null,
            'inventory_movement' => $can['inventory'] ? $this->analytics->inventoryMovement($f) : null,
            'receivables_aging' => $can['sales'] ? $this->analytics->receivablesAging($f) : null,
            'comparison' => $businesses->count() > 1 && $can['sales']
                ? $this->analytics->compareBusinesses($f, $businesses->filter(fn ($b) => $this->authorizer->has($user, 'sales.view', $b->businessid))->take(10))
                : null,
        ];
    }

    private function insightsFor(AnalyticsFilter $f, array $can, ?array $kpis): array
    {
        $kpis ??= $this->analytics->kpis($f);

        return [
            'low_stock' => $can['inventory'] ? $this->insights->lowStock($f) : null,
            'overdue_invoices' => $can['sales'] ? $this->insights->overdueInvoices($f) : null,
            'expense_spikes' => $can['expenses'] ? $this->insights->expenseSpikes($f) : null,
            'sales_decline' => $can['sales'] ? $this->insights->salesDecline($f, $kpis) : null,
            'best_products' => $can['sales'] ? $this->analytics->topProducts($f, 5, 'profit') : null, // tiny result; same grouped scan as top products
            'slow_moving' => $can['inventory'] ? $this->insights->slowMoving($f) : null,
            'recent_activity' => $this->insights->recentActivity($f),
            'obligations' => ($can['purchases'] || $can['subscriptions'])
                ? $this->insights->upcomingObligations($f, $can['purchases'], $can['subscriptions'])
                : null,
        ];
    }
}
