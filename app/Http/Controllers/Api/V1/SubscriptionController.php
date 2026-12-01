<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Platform\SubscriptionInvoice;
use App\Services\Subscriptions\FeatureGate;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

/**
 * Phase 9 — the business subscription. Every member sees the status and what the plan includes
 * (so the app can hide modules); invoices only with subscriptions.view / manage.
 */
class SubscriptionController extends Controller
{
    use Concerns;

    public function show(Request $request, FeatureGate $gate)
    {
        $bid = $this->businessId();
        $sub = $gate->subscription($bid);
        $features = collect(config('platform.features'))->map(fn ($f, $key) => [
            'key' => $key, 'label' => __($f['label'] ?? $key), 'type' => str_starts_with($key, 'limit.') ? 'limit' : 'feature',
            'allowed' => str_starts_with($key, 'limit.') ? null : $gate->allows($bid, $key),
            'limit' => str_starts_with($key, 'limit.') ? $gate->limit($bid, $key) : null,
        ])->values();
        $data = [
            'subscription' => $sub ? [
                'id' => $sub->id, 'plan' => $sub->plan?->name, 'billing_cycle' => $sub->billing_cycle, 'status' => $sub->status, 'usable' => $sub->isUsable(),
                'amount' => (float) $sub->amount, 'starts_at' => optional($sub->starts_at)->utc()->toIso8601ZuluString(),
                'ends_at' => optional($sub->ends_at)->utc()->toIso8601ZuluString(), 'days_remaining' => $sub->daysRemaining(),
                'auto_renew' => (bool) $sub->auto_renew,
            ] : null,
            'enforcement' => app(\App\Services\Platform\PlatformSettings::class)->get('subscriptions.enforcement', 'warn'),
            'features' => $features,
        ];
        if ($this->can('subscriptions.view') || $this->can('subscriptions.manage')) {
            $data['invoices'] = SubscriptionInvoice::where('businessid', $bid)->latest('id')->limit(24)->get()->map(fn ($i) => [
                'id' => $i->id, 'invoice_number' => $i->invoice_number, 'kind' => $i->kind, 'amount' => (float) $i->amount, 'amount_paid' => (float) $i->amount_paid,
                'currency' => $i->currency, 'status' => $i->status, 'due_at' => optional($i->due_at)->utc()->toIso8601ZuluString(),
                'period_start' => optional($i->period_start)->toDateString(), 'period_end' => optional($i->period_end)->toDateString(),
            ]);
        }

        return ApiResponse::item($data);
    }
}
