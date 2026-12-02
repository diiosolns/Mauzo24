@extends('frontend.layout')
@php use App\Support\Marketing\Icons; @endphp
@section('title', __('Pricing'))
@section('description', __('Mauzo24 plans and prices in TZS: pay monthly, quarterly or yearly by mobile money or bank. Free trial, no card needed.'))

@section('content')
<section class="page-hero">
    <div class="container">
        <span class="eyebrow">{{ __('Pricing') }}</span>
        <h1>{{ __('Simple prices in Tanzanian shillings') }}</h1>
        <p class="lead">{{ __('Choose the plan that fits your business today and change it whenever you grow. Pay by mobile money or bank — no card needed.') }}</p>
    </div>
</section>

<section class="section" style="padding-top:24px">
    <div class="container">
        @if ($pricing['plans'])
            @include('frontend.partials.plans', ['pricing' => $pricing])
            @if ($pricing['min_trial'] > 0)
                <p class="center muted mt-3">{{ __('Every new business starts with a :days-day free trial. You only pay when you decide to continue.', ['days' => $pricing['min_trial']]) }}</p>
            @endif
        @else
            <div class="card center">
                <h3>{{ __('Our price list is being updated') }}</h3>
                <p class="muted">{{ __('Contact us and we will send you the current plans and prices today.') }}</p>
                <a class="btn btn-primary" href="{{ route('contactus', ['subject' => 'sales']) }}">{{ __('Ask for prices') }}</a>
            </div>
        @endif
    </div>
</section>

@if ($pricing['plans'])
<section class="section section-soft">
    <div class="container">
        <div class="section-head"><h2>{{ __('Compare plans') }}</h2><p>{{ __('What each plan includes. Limits apply to each business.') }}</p></div>
        <div class="table-wrap">
            <table class="compare">
                <thead><tr><th>{{ __('Feature') }}</th>@foreach ($pricing['plans'] as $p)<th>{{ __($p['name']) }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($pricing['plans'][0]['limits'] as $i => $l)
                        <tr><td>{{ __($l['label']) }}</td>
                            @foreach ($pricing['plans'] as $p)
                                @php $v = $p['limits'][$i]['value']; @endphp
                                <td>{{ $v === null ? __('Unlimited') : number_format((int) $v) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    @foreach ($pricing['plans'][0]['modules'] as $i => $mod)
                        <tr><td>{{ __($mod['label']) }}</td>
                            @foreach ($pricing['plans'] as $p)
                                @php $on = $p['modules'][$i]['enabled']; @endphp
                                <td class="{{ $on ? 'yes' : 'no' }}">{!! Icons::svg($on ? 'check' : 'x', 'ico', $on ? __('Included') : __('Not included')) !!}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    @foreach ([__('Point of sale and receipts'), __('Invoices, quotations and statements'), __('Reports to Excel, PDF and CSV'), __('Kiswahili and English'), __('Daily backups'), __('Support on WhatsApp and phone')] as $common)
                        <tr><td>{{ $common }}</td>@foreach ($pricing['plans'] as $p)<td class="yes">{!! Icons::svg('check', 'ico', __('Included')) !!}</td>@endforeach</tr>
                    @endforeach
                    <tr><td><b>{{ __('Monthly price') }}</b></td>
                        @foreach ($pricing['plans'] as $p)
                            <td><b>{{ isset($p['prices']['monthly']) ? $p['prices']['monthly']['currency'].' '.number_format($p['prices']['monthly']['price']) : '—' }}</b></td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>
@endif

<section class="section">
    <div class="container">
        <div class="section-head"><h2>{{ __('Questions about pricing') }}</h2></div>
        @include('frontend.partials.faq', ['items' => [
            [__('How do I pay?'), __('By M-Pesa, Airtel Money, Tigo Pesa or another mobile money service, or by bank transfer. After paying, enter the transaction reference on the Billing page inside Mauzo24. Your plan is activated as soon as the payment is confirmed.')],
            [__('What happens when the free trial ends?'), __('Choose a plan and pay to continue. Your data stays as it is: nothing is lost, and you can still sign in and read your records while you renew.')],
            [__('Can I change plans later?'), __('Yes. Upgrade at any time when you add users, products or branches. Downgrades take effect at the next renewal.')],
            [__('Do longer periods cost less?'), __('Yes. Paying for three months or a year costs less than paying month by month — the saving is shown on each plan.')],
            [__('Are there setup fees?'), __('No. Creating your account and setting up your products is free, and our team helps you get started.')],
        ]])
        <p class="center mt-3">{{ __('Need something different, for example many branches?') }} <a href="{{ route('contactus', ['subject' => 'sales']) }}">{{ __('Talk to us') }}</a></p>
    </div>
</section>

@include('frontend.partials.cta')
@endsection
