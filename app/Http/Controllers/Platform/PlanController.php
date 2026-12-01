<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\PlanRequest;
use App\Models\Platform\BusinessSubscription;
use App\Models\Platform\SubscriptionPlan;
use App\Models\Platform\SubscriptionPlanFeature;
use App\Models\Platform\SubscriptionPlanPrice;
use App\Services\Audit\AuditLogger;
use App\Services\Platform\PlatformMetrics;
use Illuminate\Support\Facades\DB;

/**
 * Plans, TZS pricing per billing cycle, and per-plan features/limits.
 * Price changes apply to new invoices only; issued invoices keep their amount.
 */
class PlanController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(PlatformMetrics $metrics)
    {
        $plans = SubscriptionPlan::with(['prices', 'features'])->orderBy('sort_order')->get();
        $subscribers = BusinessSubscription::whereIn('id', $metrics->currentSubscriptionIds())
            ->whereIn('status', BusinessSubscription::ACTIVE_STATUSES)
            ->selectRaw('plan_id, COUNT(*) as n')->groupBy('plan_id')->pluck('n', 'plan_id');

        return view('platform.plans.index', compact('plans', 'subscribers'));
    }

    public function create()
    {
        return view('platform.plans.form', ['plan' => new SubscriptionPlan(['is_active' => true, 'is_public' => true, 'trial_days' => 14, 'sort_order' => 10])]);
    }

    public function store(PlanRequest $request)
    {
        $plan = DB::transaction(function () use ($request) {
            $plan = SubscriptionPlan::create($this->planData($request));
            $this->syncPricesAndFeatures($plan, $request);

            return $plan;
        });
        $this->audit->log('platform.plan_created', $plan, new: $plan->toArray(), businessid: '');

        return redirect()->route('platform.plans.index')->with('success', __('Plan :v1 created.', ['v1' => $plan->name]));
    }

    public function edit(SubscriptionPlan $plan)
    {
        return view('platform.plans.form', ['plan' => $plan->load('prices', 'features')]);
    }

    public function update(PlanRequest $request, SubscriptionPlan $plan)
    {
        $old = $plan->load('prices', 'features')->toArray();
        DB::transaction(function () use ($request, $plan) {
            $plan->update($this->planData($request));
            $this->syncPricesAndFeatures($plan, $request);
        });
        $this->audit->log('platform.plan_updated', $plan, $old, $plan->fresh(['prices', 'features'])->toArray(), businessid: '');

        return redirect()->route('platform.plans.index')->with('success', __('Plan :v1 updated. New prices apply to new invoices.', ['v1' => $plan->name]));
    }

    private function planData(PlanRequest $r): array
    {
        return [
            'code' => $r->code, 'name' => $r->name, 'description' => $r->description,
            'trial_days' => (int) $r->trial_days, 'sort_order' => (int) $r->sort_order,
            'is_public' => $r->boolean('is_public'), 'is_active' => $r->boolean('is_active'),
        ];
    }

    private function syncPricesAndFeatures(SubscriptionPlan $plan, PlanRequest $r): void
    {
        foreach (config('platform.billing_cycles') as $cycle => $def) {
            $price = $r->input("prices.$cycle.price");
            $existing = SubscriptionPlanPrice::where('plan_id', $plan->id)->where('billing_cycle', $cycle)->first();
            if ($price === null || $price === '') {
                $existing?->update(['is_active' => false]); // keep rows referenced by subscriptions

                continue;
            }
            SubscriptionPlanPrice::updateOrCreate(['plan_id' => $plan->id, 'billing_cycle' => $cycle], [
                'months' => $def['months'], 'price' => round((float) $price, 2), 'currency' => 'TZS',
                'is_active' => $r->boolean("prices.$cycle.active"),
            ]);
        }

        foreach (config('platform.features') as $key => $def) {
            $k = str_replace('.', '__', $key);
            $limit = $r->input("features.$k.limit");
            SubscriptionPlanFeature::updateOrCreate(['plan_id' => $plan->id, 'feature_key' => $key], [
                'enabled' => $r->boolean("features.$k.enabled"),
                'limit_value' => $def['type'] === 'limit' && $limit !== null && $limit !== '' ? (int) $limit : null,
            ]);
        }
    }
}
