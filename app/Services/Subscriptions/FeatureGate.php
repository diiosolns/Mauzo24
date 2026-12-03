<?php

namespace App\Services\Subscriptions;

use App\Models\Platform\BusinessSubscription;

/**
 * Plan-based feature restrictions for a business.
 *
 * Businesses without any subscription row (data created before Phase 2 and
 * not yet grandfathered) are unrestricted, so deploying Phase 2 never removes
 * functionality from existing customers. A feature key missing from a plan is
 * allowed; `enabled = false` disables it; `limit_value` NULL = unlimited.
 */
class FeatureGate
{
    /** @var array<string, ?BusinessSubscription> */
    private array $memo = [];

    public function __construct(private SubscriptionService $subscriptions) {}

    public function subscription(string $businessid): ?BusinessSubscription
    {
        return array_key_exists($businessid, $this->memo)
            ? $this->memo[$businessid]
            : $this->memo[$businessid] = $this->fresh($this->subscriptions->current($businessid));
    }

    /** Apply any expiry that is already due, even if the daily scheduler has not run. */
    private function fresh(?BusinessSubscription $sub): ?BusinessSubscription
    {
        return $sub ? $this->subscriptions->refreshStatus($sub) : null;
    }

    public function allows(string $businessid, string $feature): bool
    {
        $feature = $this->subscription($businessid)?->plan?->feature($feature);

        return $feature === null || $feature->enabled;
    }

    public function limit(string $businessid, string $feature): ?int
    {
        $row = $this->subscription($businessid)?->plan?->feature($feature);

        return $row && $row->enabled ? $row->limit_value : ($row && ! $row->enabled ? 0 : null);
    }

    /** True when adding one more item keeps the business within the plan limit. */
    public function canAdd(string $businessid, string $feature, int $currentCount): bool
    {
        $limit = $this->limit($businessid, $feature);

        return $limit === null || $currentCount < $limit;
    }

    public function forget(): void
    {
        $this->memo = [];
    }
}
