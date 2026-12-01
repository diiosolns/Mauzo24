<?php

namespace App\Services\Analytics;

use App\Models\Business;
use App\Models\User;
use App\Services\Rbac\BusinessAuthorizer;
use App\Services\Tenancy\BusinessContext;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The dashboard's filter set, validated against the user's access.
 * Every card, chart and insight is computed from one instance, so they all
 * respond to the same filters.
 */
final class AnalyticsFilter
{
    public function __construct(
        public readonly string $businessid,
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly string $period = 'this_month',
        public readonly string $granularity = 'day',
        public readonly ?string $category = null,
        public readonly ?int $customerid = null,
        public readonly string $type = 'all',
        public readonly string $paymentStatus = 'all',
    ) {}

    /**
     * Build from a request. The business must be one the user may view
     * analytics for; anything invalid falls back to a safe default.
     *
     * @throws AuthorizationException
     */
    public static function fromRequest(Request $request, User $user, ?string $defaultBusinessid = null, ?CarbonImmutable $now = null): self
    {
        $now ??= CarbonImmutable::now();
        $businessid = (string) ($request->query('business') ?: $defaultBusinessid);
        if (! self::canView($user, $businessid)) {
            throw new AuthorizationException('You cannot view analytics for this business.');
        }

        $period = array_key_exists((string) $request->query('period'), config('analytics.periods')) ? (string) $request->query('period') : 'this_month';
        [$from, $to] = self::range($period, $now, $request->query('from'), $request->query('to'));
        if ($from === null) {
            $period = 'this_month';
            [$from, $to] = self::range($period, $now);
        }

        $type = array_key_exists((string) $request->query('type'), config('analytics.transaction_types')) ? (string) $request->query('type') : 'all';
        $pay = array_key_exists((string) $request->query('payment_status'), config('analytics.payment_statuses')) ? (string) $request->query('payment_status') : 'all';
        $grain = in_array($request->query('granularity'), ['day', 'week', 'month'], true) ? $request->query('granularity') : self::autoGranularity($from, $to);
        $category = trim((string) $request->query('category')) ?: null;
        $customer = ctype_digit((string) $request->query('customer')) ? (int) $request->query('customer') : null;

        return new self($businessid, $from, $to, $period, $grain, $category !== null ? mb_substr($category, 0, 100) : null, $customer, $type, $pay);
    }

    public static function canView(User $user, ?string $businessid): bool
    {
        return $businessid !== null && $businessid !== ''
            && app(BusinessAuthorizer::class)->has($user, 'analytics.view', $businessid);
    }

    /** Businesses this user may pick in the "Business" filter. */
    public static function businessesFor(User $user): Collection
    {
        return app(BusinessContext::class)->accessibleBusinesses($user)
            ->filter(fn (Business $b) => self::canView($user, $b->businessid))
            ->values();
    }

    /** @return array{0: ?CarbonImmutable, 1: ?CarbonImmutable} */
    public static function range(string $period, CarbonImmutable $now, $from = null, $to = null): array
    {
        $today = $now->startOfDay();

        return match ($period) {
            'today' => [$today, $now->endOfDay()],
            'yesterday' => [$today->subDay(), $today->subDay()->endOfDay()],
            'last_7_days' => [$today->subDays(6), $now->endOfDay()],
            'this_week' => [$today->startOfWeek(\Carbon\CarbonInterface::MONDAY), $now->endOfDay()],
            'last_month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
            'last_30_days' => [$today->subDays(29), $now->endOfDay()],
            'this_quarter' => [$today->firstOfQuarter(), $now->endOfDay()],
            'last_90_days' => [$today->subDays(89), $now->endOfDay()],
            'this_year' => [$today->startOfYear(), $now->endOfDay()],
            'last_year' => [$today->subYear()->startOfYear(), $today->subYear()->endOfYear()],
            'custom' => self::customRange($from, $to),
            default => [$today->startOfMonth(), $now->endOfDay()],
        };
    }

    private static function customRange($from, $to): array
    {
        try {
            $f = CarbonImmutable::parse((string) $from)->startOfDay();
            $t = CarbonImmutable::parse((string) $to)->endOfDay();
        } catch (\Throwable) {
            return [null, null];
        }
        if (! $from || ! $to || $f->gt($t) || $f->diffInDays($t) > 3660) {
            return [null, null];
        }

        return [$f, $t];
    }

    public static function autoGranularity(CarbonImmutable $from, CarbonImmutable $to): string
    {
        $days = $from->diffInDays($to) + 1;

        return $days <= 45 ? 'day' : ($days <= 200 ? 'week' : 'month');
    }

    /** Same-length period immediately before this one (for growth comparisons). */
    public function previous(): self
    {
        $seconds = $this->to->getTimestamp() - $this->from->getTimestamp();
        $to = $this->from->subSecond();

        return $this->with(['from' => $to->subSeconds($seconds), 'to' => $to]);
    }

    public function with(array $changes): self
    {
        $v = get_object_vars($this);

        return new self(...array_merge($v, $changes));
    }

    // ── what the filters include ──

    public function includesSales(): bool
    {
        return in_array($this->type, ['all', 'sales', 'services'], true);
    }

    public function includesProductSales(): bool
    {
        return in_array($this->type, ['all', 'sales'], true);
    }

    public function includesServiceIncome(): bool
    {
        return in_array($this->type, ['all', 'services'], true) && $this->category === null;
    }

    public function includesPurchases(): bool
    {
        return in_array($this->type, ['all', 'purchases'], true);
    }

    /** Expenses have no customer, category or credit terms: they only match "paid" or no such filter. */
    public function includesExpenses(): bool
    {
        return in_array($this->type, ['all', 'expenses'], true)
            && $this->customerid === null && $this->category === null
            && in_array($this->paymentStatus, ['all', 'paid'], true);
    }

    public function label(): string
    {
        return $this->period === 'custom'
            ? \App\Support\Prefs::date($this->from).' – '.\App\Support\Prefs::date($this->to)
            : __(config('analytics.periods')[$this->period]);
    }

    /** Query-string representation (for links, the JSON endpoint and the API). */
    public function toQuery(array $override = []): array
    {
        return array_filter(array_merge([
            'business' => $this->businessid,
            'period' => $this->period,
            'from' => $this->period === 'custom' ? $this->from->toDateString() : null,
            'to' => $this->period === 'custom' ? $this->to->toDateString() : null,
            'category' => $this->category,
            'customer' => $this->customerid,
            'type' => $this->type !== 'all' ? $this->type : null,
            'payment_status' => $this->paymentStatus !== 'all' ? $this->paymentStatus : null,
            'granularity' => $this->granularity,
        ], $override), fn ($v) => $v !== null && $v !== '');
    }

    public function hasAdvancedFilters(): bool
    {
        return $this->category !== null || $this->customerid !== null || $this->type !== 'all' || $this->paymentStatus !== 'all';
    }
}
