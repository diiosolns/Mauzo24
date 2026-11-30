<?php

namespace App\Services\Platform;

use App\Models\Business;
use App\Models\Platform\BusinessSubscription as Sub;
use App\Models\Platform\PaymentRefund;
use App\Models\Platform\PaymentTransaction as Payment;
use App\Models\Platform\SubscriptionEvent;
use App\Models\Platform\SubscriptionInvoice;
use App\Models\User;
use App\Support\Platform\DateBucket;
use App\Support\Platform\Period;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Platform dashboard figures — all computed from the database.
 * Snapshot KPIs (totals, statuses) are "as of now"; flow KPIs (registrations,
 * revenue, renewals, cancellations) are restricted to the selected Period.
 */
class PlatformMetrics
{
    public function __construct(private PlatformSettings $settings) {}

    /** Latest non-pending/non-cancelled subscription id per business. */
    public function currentSubscriptionIds()
    {
        return Sub::query()->whereNotIn('status', [Sub::PENDING, Sub::CANCELLED])
            ->selectRaw('MAX(id) as id')->groupBy('businessid')->pluck('id');
    }

    public function kpis(Period $p): array
    {
        $now = CarbonImmutable::now();
        $currentIds = $this->currentSubscriptionIds();
        $current = Sub::whereIn('id', $currentIds);
        $expiringDays = max(1, $this->settings->int('notifications.renewal_reminder_days') ?: 7);

        $statusCounts = Business::query()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $expiredBusinesses = (clone $current)->where('status', Sub::EXPIRED)->count();

        $collected = Payment::whereIn('status', Payment::COLLECTED)->whereBetween('verified_at', [$p->from, $p->to])->sum('amount');
        $refunded = PaymentRefund::whereBetween('refunded_at', [$p->from, $p->to])->sum('amount');

        return [
            'businesses_total' => Business::count(),
            'businesses_active' => (int) ($statusCounts['Active'] ?? 0),
            'businesses_suspended' => (int) ($statusCounts['Suspended'] ?? 0),
            'businesses_archived' => (int) ($statusCounts['Archived'] ?? 0),
            'businesses_expired' => $expiredBusinesses,
            'users_total' => User::count(),
            'users_suspended' => Schema::hasColumn('users', 'status') ? User::where('status', 'Suspended')->count() : 0,
            'subscriptions_active' => (clone $current)->whereIn('status', Sub::ACTIVE_STATUSES)->count(),
            'subscriptions_trial' => (clone $current)->where('status', Sub::TRIAL)->count(),
            'subscriptions_inactive' => (clone $current)->whereIn('status', [Sub::EXPIRED, Sub::SUSPENDED])->count(),
            'subscriptions_pending' => Sub::where('status', Sub::PENDING)->count(),
            'registrations_today' => Business::where('created_at', '>=', $now->startOfDay())->count(),
            'registrations_month' => Business::where('created_at', '>=', $now->startOfMonth())->count(),
            'registrations_year' => Business::where('created_at', '>=', $now->startOfYear())->count(),
            'registrations_period' => Business::whereBetween('created_at', [$p->from, $p->to])->count(),
            'revenue_period' => round((float) $collected - (float) $refunded, 2),
            'revenue_year' => round((float) Payment::whereIn('status', Payment::COLLECTED)->where('verified_at', '>=', $now->startOfYear())->sum('amount')
                - (float) PaymentRefund::where('refunded_at', '>=', $now->startOfYear())->sum('amount'), 2),
            'outstanding_amount' => round((float) SubscriptionInvoice::whereIn('status', SubscriptionInvoice::OUTSTANDING)
                ->selectRaw('COALESCE(SUM(amount - amount_paid), 0) as due')->value('due'), 2),
            'outstanding_invoices' => SubscriptionInvoice::whereIn('status', SubscriptionInvoice::OUTSTANDING)->count(),
            'payments_pending' => Payment::where('status', Payment::PENDING)->count(),
            'payments_pending_amount' => round((float) Payment::where('status', Payment::PENDING)->sum('amount'), 2),
            'expiring_days' => $expiringDays,
            'expiring_count' => (clone $current)->whereIn('status', [Sub::ACTIVE, Sub::TRIAL])->whereNotNull('ends_at')
                ->whereBetween('ends_at', [$now, $now->addDays($expiringDays)])->count(),
            'renewals_period' => SubscriptionEvent::where('event', 'renewed')->whereBetween('created_at', [$p->from, $p->to])->count(),
            'activations_period' => SubscriptionEvent::whereIn('event', ['activated', 'approved', 'upgraded', 'downgraded'])->whereBetween('created_at', [$p->from, $p->to])->count(),
            'cancellations_period' => SubscriptionEvent::where('event', 'cancelled')->whereBetween('created_at', [$p->from, $p->to])->count(),
            'expirations_period' => SubscriptionEvent::whereIn('event', ['expired', 'trial_expired'])->whereBetween('created_at', [$p->from, $p->to])->count(),
            'legacy_paid_total' => Schema::hasTable('subscription_payment')
                ? round((float) DB::table('subscription_payment')->where('paid', 'Yes')->sum('amount'), 2) : 0,
        ];
    }

    public function charts(Period $p): array
    {
        $now = CarbonImmutable::now();
        $yearFrom = $p->to->subMonthsNoOverflow(11)->startOfMonth();
        $months = DateBucket::keys($yearFrom, $p->to, 'month');

        // 1. Registration trend within the period
        $grain = $p->days() > 62 ? 'month' : 'day';
        $regKeys = DateBucket::keys($p->from, $p->to, $grain);
        $reg = Business::whereBetween('created_at', [$p->from, $p->to])
            ->selectRaw(DateBucket::sql('created_at', $grain).' as b, COUNT(*) as n')->groupBy('b')->pluck('n', 'b');

        // 2. Monthly subscription revenue (12 months ending at the period end), net of refunds
        $rev = Payment::whereIn('status', Payment::COLLECTED)->whereBetween('verified_at', [$yearFrom, $p->to])
            ->selectRaw(DateBucket::sql('verified_at', 'month').' as b, SUM(amount) as n')->groupBy('b')->pluck('n', 'b');
        $ref = PaymentRefund::whereBetween('refunded_at', [$yearFrom, $p->to])
            ->selectRaw(DateBucket::sql('refunded_at', 'month').' as b, SUM(amount) as n')->groupBy('b')->pluck('n', 'b');

        // 3. Active vs expired (current snapshot)
        $statuses = Sub::whereIn('id', $this->currentSubscriptionIds())
            ->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        // 4. Plan distribution of usable subscriptions
        $plans = Sub::whereIn('business_subscriptions.id', $this->currentSubscriptionIds())
            ->whereIn('business_subscriptions.status', Sub::ACTIVE_STATUSES)
            ->join('subscription_plans', 'subscription_plans.id', '=', 'business_subscriptions.plan_id')
            ->selectRaw('subscription_plans.name as plan, COUNT(*) as n')->groupBy('subscription_plans.name')->pluck('n', 'plan');

        // 5. Payment collection trend by status (amount, by recorded paid_at month)
        $collection = Payment::whereBetween('paid_at', [$yearFrom, $p->to])
            ->selectRaw(DateBucket::sql('paid_at', 'month').' as b, status, SUM(amount) as n')->groupBy('b', 'status')->get();
        $byStatus = fn (array $st) => array_map(fn ($m) => round((float) $collection->where('b', $m)->whereIn('status', $st)->sum('n'), 2), $months);

        // 6. Growth & cohort retention
        $newPerMonth = Business::whereBetween('created_at', [$yearFrom, $p->to])
            ->selectRaw(DateBucket::sql('created_at', 'month').' as b, COUNT(*) as n')->groupBy('b')->pluck('n', 'b');
        $retainedPerMonth = Business::whereBetween('business.created_at', [$yearFrom, $p->to])
            ->join('business_subscriptions', 'business_subscriptions.businessid', '=', 'business.businessid')
            ->whereIn('business_subscriptions.id', $this->currentSubscriptionIds())
            ->whereIn('business_subscriptions.status', Sub::ACTIVE_STATUSES)
            ->selectRaw(DateBucket::sql('business.created_at', 'month').' as b, COUNT(DISTINCT business.id) as n')->groupBy('b')->pluck('n', 'b');
        $cumulativeStart = Business::where('created_at', '<', $yearFrom)->count();
        $cumulative = [];
        $running = $cumulativeStart;
        foreach ($months as $m) {
            $running += (int) ($newPerMonth[$m] ?? 0);
            $cumulative[] = $running;
        }

        return [
            'registrations' => ['labels' => $regKeys, 'data' => array_map(fn ($k) => (int) ($reg[$k] ?? 0), $regKeys)],
            'revenue' => ['labels' => $months, 'data' => array_map(fn ($m) => round((float) ($rev[$m] ?? 0) - (float) ($ref[$m] ?? 0), 2), $months)],
            'subscription_status' => [
                'labels' => ['Active', 'Trial', 'Grace', 'Expired', 'Suspended'],
                'data' => [(int) ($statuses[Sub::ACTIVE] ?? 0), (int) ($statuses[Sub::TRIAL] ?? 0), (int) ($statuses[Sub::GRACE] ?? 0),
                    (int) ($statuses[Sub::EXPIRED] ?? 0), (int) ($statuses[Sub::SUSPENDED] ?? 0)],
            ],
            'plans' => ['labels' => $plans->keys()->all(), 'data' => $plans->values()->map(fn ($v) => (int) $v)->all()],
            'collection' => [
                'labels' => $months,
                'verified' => $byStatus(Payment::COLLECTED),
                'pending' => $byStatus([Payment::PENDING]),
                'rejected' => $byStatus([Payment::REJECTED, Payment::FAILED]),
            ],
            'growth' => [
                'labels' => $months,
                'new' => array_map(fn ($m) => (int) ($newPerMonth[$m] ?? 0), $months),
                'cumulative' => $cumulative,
                'retention' => array_map(fn ($m) => ($newPerMonth[$m] ?? 0) > 0
                    ? round(100 * ($retainedPerMonth[$m] ?? 0) / $newPerMonth[$m], 1) : null, $months),
            ],
        ];
    }
}
