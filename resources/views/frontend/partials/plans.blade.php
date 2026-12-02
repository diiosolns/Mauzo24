{{-- Plan cards from the live price list ($pricing from App\Services\Marketing\PricingCatalog). --}}
@php
    use App\Support\Marketing\Icons;
    $cycleLabels = ['monthly' => __('Monthly'), 'quarterly' => __('Quarterly'), 'annual' => __('Annual')];
    $perLabels = ['monthly' => __('per month'), 'quarterly' => __('per 3 months'), 'annual' => __('per year')];
    $default = array_key_exists('monthly', $pricing['cycles']) ? 'monthly' : array_key_first($pricing['cycles']);
    $bestSaving = [];
    foreach (array_keys($pricing['cycles']) as $c) {
        $bestSaving[$c] = collect($pricing['plans'])->max(fn ($p) => $p['prices'][$c]['saving_pct'] ?? 0);
    }
    $limitText = function (array $l) {
        $n = $l['value'];
        return match ($l['key']) {
            'limit.users' => $n === null ? __('Unlimited users') : trans_choice('{1} 1 user|[2,*] Up to :count users', (int) $n, ['count' => number_format((int) $n)]),
            'limit.products' => $n === null ? __('Unlimited products') : __('Up to :count products', ['count' => number_format((int) $n)]),
            'limit.businesses' => $n === null ? __('Unlimited businesses') : trans_choice('{1} 1 business|[2,*] Up to :count businesses', (int) $n, ['count' => number_format((int) $n)]),
            default => __($l['label']).': '.($n === null ? __('Unlimited') : number_format((int) $n)),
        };
    };
@endphp
<div data-pricing>
    @if (count($pricing['cycles']) > 1)
        <div class="center">
            <div class="billing-toggle" data-billing role="group" aria-label="{{ __('Billing period') }}">
                @foreach ($pricing['cycles'] as $c => $_)
                    <button type="button" data-cycle="{{ $c }}" aria-pressed="{{ $c === $default ? 'true' : 'false' }}">{{ $cycleLabels[$c] ?? __(ucfirst($c)) }}@if ($bestSaving[$c] > 0)<span class="save">−{{ $bestSaving[$c] }}%</span>@endif</button>
                @endforeach
            </div>
        </div>
    @endif

    <div class="plans">
        @foreach ($pricing['plans'] as $plan)
            <article class="plan {{ $plan['featured'] ? 'featured' : '' }}">
                @if ($plan['featured'])<span class="badge">{{ __('Most popular') }}</span>@endif
                <h3>{{ __($plan['name']) }}</h3>
                <p class="desc">{{ __($plan['description']) }}</p>
                @foreach ($pricing['cycles'] as $c => $_)
                    @php $p = $plan['prices'][$c] ?? null; @endphp
                    <div data-cycle-show="{{ $c }}" @if ($c !== $default) hidden @endif>
                        @if ($p)
                            <div class="price"><span class="cur">{{ $p['currency'] }}</span><span class="amt">{{ number_format($p['price']) }}</span><span class="per">{{ $perLabels[$c] ?? '' }}</span></div>
                            <div class="price-note">
                                @if ($p['months'] > 1)
                                    {{ __('About :currency :amount a month', ['currency' => $p['currency'], 'amount' => number_format($p['per_month'])]) }}
                                    @if ($p['saving_pct'] > 0) · <b>{{ __('save :pct%', ['pct' => $p['saving_pct']]) }}</b> @endif
                                @else
                                    {{ __('Billed monthly. Cancel any time.') }}
                                @endif
                            </div>
                        @else
                            <div class="price"><span class="per">{{ __('Not available for this period') }}</span></div><div class="price-note"></div>
                        @endif
                    </div>
                @endforeach
                <ul>
                    @foreach ($plan['limits'] as $l)
                        <li>{{ Icons::svg('check') }}<span>{{ $limitText($l) }}</span></li>
                    @endforeach
                    @foreach ($plan['modules'] as $mod)
                        <li class="{{ $mod['enabled'] ? '' : 'off' }}">{{ Icons::svg($mod['enabled'] ? 'check' : 'x') }}<span>{{ __($mod['label']) }}</span></li>
                    @endforeach
                    <li>{{ Icons::svg('check') }}<span>{{ __('Invoices, receipts and reports') }}</span></li>
                </ul>
                <a class="btn {{ $plan['featured'] ? 'btn-primary' : 'btn-ghost' }} btn-block" href="{{ route('register') }}" data-plan-link>
                    {{ $plan['trial_days'] > 0 ? __('Start :days-day free trial', ['days' => $plan['trial_days']]) : __('Get started') }}
                </a>
            </article>
        @endforeach
    </div>
</div>
