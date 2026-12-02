@extends('layouts.business')
@section('title', __('Billing & subscription'))
@section('subtitle', __('Your plan, invoices and payments'))
@php
    $tzs = fn ($v) => 'TZS '.number_format((float) $v);
    $outstanding = $invoices->filter->isOutstanding();
    $canSubmit = $settings->bool('flags.owner_payment_submission');
@endphp

@section('content')
<div class="row g-gs mb-4">
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-body">
            <h6 class="text-soft text-uppercase small mb-2">{{ __('Current plan') }}</h6>
            @if ($current)
                <div class="d-flex align-items-center gap-2 mb-2"><h3 class="mb-0">{{ $current->plan->name }}</h3>@include('platform.partials.status', ['status' => $current->status])</div>
                <p class="mb-2">
                    @if ($current->status === 'trial') {{ __('Free trial ends') }} <strong>{{ \App\Support\Prefs::date($current->ends_at) }}</strong> ({{ $current->daysRemaining() }} {{ __('days left).') }}
                    @elseif ($current->status === 'grace') {{ __('Your plan ended. Pay before') }} <strong>{{ \App\Support\Prefs::date($current->grace_ends_at) }}</strong> {{ __('to avoid interruption.') }}
                    @elseif ($current->status === 'expired') {{ __('Your subscription has expired. Choose a plan below to renew.') }}
                    @elseif ($current->status === 'suspended') {{ __('Your subscription is suspended. Please contact support.') }}
                    @elseif ($current->ends_at) {{ ucfirst((string) $current->billing_cycle) }} {{ __('plan · renews') }} <strong>{{ \App\Support\Prefs::date($current->ends_at) }}</strong> ({{ $current->daysRemaining() }} {{ __('days).') }}
                    @else {{ __('No expiry (grandfathered plan).') }}
                    @endif
                </p>
                @if ($current->scheduledPrice)<div class="alert alert-info small py-2">{{ __('Changes to') }} {{ $current->scheduledPrice->plan->name }} ({{ $current->scheduledPrice->billing_cycle }}{{ __(') at the next renewal.') }}</div>@endif
                <ul class="list-unstyled small mb-0">
                    @foreach (config('platform.features') as $key => $def)
                        @php $f = $current->plan->feature($key); @endphp
                        @if ($def['type'] === 'module')
                            <li><em class="icon ni {{ !$f || $f->enabled ? 'ni-check text-success' : 'ni-cross text-danger' }}"></em> {{ $def['label'] }}</li>
                        @else
                            <li><em class="icon ni ni-dot"></em> {{ $def['label'] }}: <strong>{{ $usage[$key] ?? 0 }}</strong> / {{ $f && $f->limit_value !== null ? $f->limit_value : 'unlimited' }}</li>
                        @endif
                    @endforeach
                </ul>
            @else
                @include('platform.partials.empty', ['icon' => 'ni-repeat', 'title' => __('No subscription on record'), 'text' => __('Your business has full access. Choose a plan below when you are ready.')])
            @endif
            @if ($pending)
                <div class="alert alert-warning small mt-3 mb-0">{{ __('Requested:') }} <strong>{{ $pending->plan->name }}</strong> ({{ $pending->billing_cycle }}{{ __(') — starts once payment is confirmed.') }}</div>
            @endif
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100"><div class="card-body">
            <h6 class="text-soft text-uppercase small mb-2">{{ __('Pay an invoice') }}</h6>
            @php $payAccounts = \App\Models\Platform\PlatformPaymentAccount::active(); @endphp
            @if ($payAccounts->isNotEmpty())
                <div class="mb-3">
                    <div class="fw-bold mb-2"><em class="icon ni ni-wallet-in text-primary me-1"></em>{{ __('How to pay') }}</div>
                    @include('billing.partials.how-to-pay', ['accounts' => $payAccounts, 'reference' => $outstanding->first()?->invoice_number])
                    <p class="small text-soft mt-2 mb-0">{{ __('After paying, enter the transaction reference below so we can confirm it and activate your plan.') }}</p>
                </div>
            @endif
            @if ($outstanding->isEmpty())
                @include('platform.partials.empty', ['icon' => 'ni-check-circle', 'title' => __('Nothing to pay'), 'text' => __('You have no unpaid invoices.')])
            @elseif (! $canSubmit)
                <p class="small">{{ __('To pay, follow these instructions and contact support with your reference:') }}</p>
                <div class="alert alert-light small">{{ $settings->get('support.payment_instructions') }} {{ $settings->get('support.phone') }} {{ $settings->get('support.email') }}</div>
            @else
                <p class="small text-soft mb-2">{{ $settings->get('support.payment_instructions') }}</p>
                <form method="POST" action="{{ route('billing.payments.store') }}" class="row g-2">
                    @csrf
                    <div class="col-md-6"><label class="form-label small" for="invoice_id">{{ __('Invoice') }}</label>
                        <select id="invoice_id" name="invoice_id" class="form-select" required onchange="document.getElementById('pay_amount').value=this.selectedOptions[0].dataset.balance">
                            @foreach ($outstanding as $i)<option value="{{ $i->id }}" data-balance="{{ $i->balance() }}" @selected(old('invoice_id') == $i->id)>{{ $i->invoice_number }} — {{ $tzs($i->balance()) }}</option>@endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label small" for="pay_amount">{{ __('Amount paid (TZS)') }}</label><input id="pay_amount" name="amount" type="number" step="0.01" min="1" class="form-control" required value="{{ old('amount', $outstanding->first()?->balance()) }}"></div>
                    <div class="col-md-4"><label class="form-label small" for="method">{{ __('Method') }}</label><select id="method" name="method" class="form-select"><option value="mobile_money">{{ __('Mobile money') }}</option><option value="bank_transfer" @selected(old('method') === 'bank_transfer')>{{ __('Bank transfer') }}</option></select></div>
                    <div class="col-md-4"><label class="form-label small" for="provider">{{ __('Provider / bank') }}</label><select id="provider" name="provider" class="form-select" required>@foreach (config('platform.payment_providers') as $k => $l)<option value="{{ $k }}" @selected(old('provider') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label small" for="provider_reference">{{ __('Transaction reference') }}</label><input id="provider_reference" name="provider_reference" class="form-control" required maxlength="100" value="{{ old('provider_reference') }}" placeholder="{{ __('e.g. QK12AB34CD') }}"></div>
                    <div class="col-md-6"><label class="form-label small" for="payer_phone">{{ __('Paid from (phone)') }}</label><input id="payer_phone" name="payer_phone" class="form-control" value="{{ old('payer_phone', auth()->user()->phone) }}"></div>
                    <div class="col-md-6"><label class="form-label small" for="paid_at">{{ __('Date paid') }}</label><input id="paid_at" name="paid_at" type="datetime-local" class="form-control" required value="{{ old('paid_at', now()->format('Y-m-d\TH:i')) }}"></div>
                    <div class="col-12"><button class="btn btn-primary" type="submit">{{ __('Submit payment for confirmation') }}</button>
                        <span class="small text-soft ms-2">{{ __('Your plan is activated only after we confirm the payment.') }}</span></div>
                </form>
            @endif
        </div></div>
    </div>
</div>

<h5 class="mb-3">{{ __('Plans') }}</h5>
<div class="row g-gs mb-4">
    @forelse ($plans as $plan)
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 {{ $current && $current->plan_id === $plan->id ? 'border-primary' : '' }}"><div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between"><h5>{{ $plan->name }}</h5>@if($current && $current->plan_id === $plan->id)<span class="badge text-bg-primary">{{ __('Current') }}</span>@endif</div>
                <p class="small text-soft">{{ $plan->description }}</p>
                <ul class="list-unstyled small flex-grow-1">
                    @foreach (config('platform.features') as $key => $def)
                        @php $f = $plan->feature($key); @endphp
                        @if ($def['type'] === 'module')
                            @if (!$f || $f->enabled)<li><em class="icon ni ni-check text-success"></em> {{ $def['label'] }}</li>@endif
                        @else
                            <li><em class="icon ni ni-dot"></em> {{ $def['label'] }}: {{ $f && $f->limit_value !== null ? $f->limit_value : __('Unlimited') }}</li>
                        @endif
                    @endforeach
                </ul>
                @forelse ($plan->prices as $price)
                    <form method="POST" action="{{ route('billing.request') }}" class="d-flex justify-content-between align-items-center border-top py-2"
                          data-confirm="{{ __('Choose :v1 (:v2) for :v3? An invoice will be created.', ['v1' => $plan->name, 'v2' => $price->billing_cycle, 'v3' => $tzs($price->price)]) }}" data-confirm-tone="primary" data-confirm-button="{{ __('Continue') }}">
                        @csrf <input type="hidden" name="plan_price_id" value="{{ $price->id }}">
                        <span><strong>{{ $tzs($price->price) }}</strong> <span class="small text-soft">/ {{ $price->billing_cycle }}</span></span>
                        <button class="btn btn-sm btn-outline-primary" type="submit">{{ $current && $current->plan_price_id === $price->id ? __('Renew') : __('Choose') }}</button>
                    </form>
                @empty <div class="small text-soft">{{ __('Not currently on sale.') }}</div> @endforelse
            </div></div>
        </div>
    @empty
        <div class="col-12"><div class="card">@include('platform.partials.empty', ['icon' => 'ni-package', 'title' => __('No plans are on sale right now')])</div></div>
    @endforelse
</div>

<div class="row g-gs">
    <div class="col-lg-6">
        <div class="card"><div class="card-header"><h6 class="mb-0">{{ __('Invoices') }}</h6></div>
            <div class="table-responsive"><table class="table mb-0 small">
                <thead class="table-light"><tr><th>{{ __('Invoice') }}</th><th>{{ __('For') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>@forelse ($invoices as $i)
                    <tr><td>{{ $i->invoice_number }}<div class="text-soft">{{ __('due') }} {{ \App\Support\Prefs::date($i->due_at) }}</div></td><td>{{ $i->plan?->name ?? $i->notes }} {{ $i->billing_cycle }}</td><td>{{ $tzs($i->amount) }}</td>
                        <td>@include('platform.partials.status', ['status' => $i->status])</td><td><a href="{{ route('billing.invoice', $i) }}">{{ __('View') }}</a></td></tr>
                @empty <tr><td colspan="5">@include('platform.partials.empty', ['icon' => 'ni-file-text', 'title' => __('No invoices yet')])</td></tr> @endforelse</tbody>
            </table></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card"><div class="card-header"><h6 class="mb-0">{{ __('Payments') }}</h6></div>
            <div class="table-responsive"><table class="table mb-0 small">
                <thead class="table-light"><tr><th>{{ __('Date') }}</th><th>{{ __('Reference') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>@forelse ($payments as $p)
                    <tr><td>{{ \App\Support\Prefs::date($p->paid_at) }}</td><td>{{ $p->provider_reference ?? $p->reference }}@if($p->receipt_number)<div class="text-soft">{{ __('Receipt') }} {{ $p->receipt_number }}</div>@endif @if($p->rejection_reason)<div class="text-danger">{{ $p->rejection_reason }}</div>@endif</td>
                        <td>{{ $tzs($p->amount) }}</td><td>@include('platform.partials.status', ['status' => $p->status])</td></tr>
                @empty <tr><td colspan="4">@include('platform.partials.empty', ['icon' => 'ni-wallet', 'title' => __('No payments yet')])</td></tr> @endforelse</tbody>
            </table></div>
        </div>
    </div>
</div>
@endsection
