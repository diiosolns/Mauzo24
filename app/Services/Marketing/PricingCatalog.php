<?php

namespace App\Services\Marketing;

use App\Models\Platform\SubscriptionPlan;
use Illuminate\Support\Facades\Schema;

/**
 * The public price list, read from the same tables the system bills from
 * (subscription_plans / _prices / _features). Only public, active plans and
 * active prices are shown, so changing a price in Platform → Plans & pricing
 * changes the website immediately.
 */
final class PricingCatalog
{
    /**
     * @return array{cycles: array<string,string>, plans: list<array>, min_trial: int, from_price: ?float, currency: string}
     */
    public function get(): array
    {
        $empty = ['cycles' => [], 'plans' => [], 'min_trial' => 0, 'from_price' => null, 'currency' => 'TZS'];
        if (! Schema::hasTable('subscription_plans')) {
            return $empty;
        }

        $plans = SubscriptionPlan::query()->where('is_public', true)->where('is_active', true)
            ->with(['prices' => fn ($q) => $q->where('is_active', true), 'features'])
            ->orderBy('sort_order')->orderBy('id')->get()
            ->filter(fn ($p) => $p->prices->isNotEmpty())->values();
        if ($plans->isEmpty()) {
            return $empty;
        }

        $cycleDefs = config('platform.billing_cycles', []);
        $present = $plans->flatMap(fn ($p) => $p->prices->pluck('billing_cycle'))->unique();
        $cycles = [];
        foreach ($cycleDefs as $key => $def) {
            if ($present->contains($key)) {
                $cycles[$key] = $def['label'];
            }
        }

        $catalog = config('platform.features', []);
        $featuredIndex = $plans->count() >= 3 ? intdiv($plans->count(), 2) : null;   // middle plan is highlighted

        $out = [];
        foreach ($plans as $i => $plan) {
            $monthly = $plan->priceFor('monthly');
            $prices = [];
            foreach ($plan->prices as $price) {
                $months = max(1, (int) ($price->months ?: ($cycleDefs[$price->billing_cycle]['months'] ?? 1)));
                $amount = (float) $price->price;
                $saving = $monthly && $months > 1 && (float) $monthly->price > 0
                    ? (int) round(100 - ($amount / ((float) $monthly->price * $months)) * 100) : 0;
                $prices[$price->billing_cycle] = ['price' => $amount, 'months' => $months, 'per_month' => round($amount / $months), 'saving_pct' => max(0, $saving), 'currency' => $price->currency ?: 'TZS'];
            }

            $modules = [];
            $limits = [];
            foreach ($catalog as $key => $def) {
                $f = $plan->feature($key);
                if (($def['type'] ?? '') === 'limit') {
                    $limits[] = ['key' => $key, 'label' => $def['label'], 'value' => $f?->limit_value];   // null = unlimited
                } else {
                    $modules[] = ['key' => $key, 'label' => $def['label'], 'enabled' => (bool) $f?->enabled];
                }
            }

            $out[] = [
                'code' => $plan->code, 'name' => $plan->name, 'description' => $plan->description,
                'trial_days' => (int) $plan->trial_days, 'featured' => $i === $featuredIndex,
                'prices' => $prices, 'modules' => $modules, 'limits' => $limits,
            ];
        }

        $monthlyPrices = collect($out)->map(fn ($p) => $p['prices']['monthly']['price'] ?? null)->filter();

        return [
            'cycles' => $cycles,
            'plans' => $out,
            'min_trial' => (int) collect($out)->pluck('trial_days')->filter()->min(),
            'from_price' => $monthlyPrices->isNotEmpty() ? (float) $monthlyPrices->min() : null,
            'currency' => $out[0]['prices'][array_key_first($out[0]['prices'])]['currency'] ?? 'TZS',
        ];
    }
}
