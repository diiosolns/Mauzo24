@extends('platform.layouts.app')
@section('title', __('Payment :v1', ['v1' => $payment->reference]))
@section('subtitle', __(':v1 · TZS :v2', ['v1' => ($payment->business?->name ?? $payment->businessid), 'v2' => \App\Support\Prefs::number((float) $payment->amount, 2)]))

@section('content')
<div class="row g-gs">
    <div class="col-lg-5">
        <div class="card mb-3"><div class="card-body">
            <div class="d-flex justify-content-between mb-2"><h6 class="mb-0">{{ __('Details') }}</h6>@include('platform.partials.status', ['status' => $payment->status])</div>
            <dl class="row small mb-0">
                <dt class="col-5">{{ __('Amount') }}</dt><dd class="col-7">{{ __('TZS') }} {{ \App\Support\Prefs::number((float) $payment->amount, 2) }}</dd>
                @if ((float) $payment->refunded_amount > 0)<dt class="col-5">{{ __('Refunded') }}</dt><dd class="col-7 text-danger">{{ __('TZS') }} {{ \App\Support\Prefs::number((float) $payment->refunded_amount, 2) }}</dd>@endif
                <dt class="col-5">{{ __('Method') }}</dt><dd class="col-7">{{ config('platform.payment_methods.'.$payment->method, $payment->method) }} {{ $payment->provider ? '· '.config('platform.payment_providers.'.$payment->provider, $payment->provider) : '' }}</dd>
                <dt class="col-5">{{ __('Provider reference') }}</dt><dd class="col-7">{{ $payment->provider_reference ?: '—' }}</dd>
                <dt class="col-5">{{ __('Payer') }}</dt><dd class="col-7">{{ $payment->payer_name ?: '—' }} {{ $payment->payer_phone }}</dd>
                <dt class="col-5">{{ __('Paid at') }}</dt><dd class="col-7">{{ \App\Support\Prefs::datetime($payment->paid_at) }}</dd>
                <dt class="col-5">{{ __('Recorded') }}</dt><dd class="col-7">{{ \App\Support\Prefs::datetime($payment->created_at) }} {{ __('by') }} {{ $payment->recorder?->name ?? ($payment->source === 'owner' ? 'business owner' : 'system') }}</dd>
                @if ($payment->verified_at)<dt class="col-5">{{ $payment->status === 'rejected' ? __('Rejected') : __('Verified') }}</dt><dd class="col-7">{{ \App\Support\Prefs::datetime($payment->verified_at) }} {{ __('by') }} {{ $payment->verifier?->name ?? 'gateway' }}</dd>@endif
                @if ($payment->receipt_number)<dt class="col-5">{{ __('Receipt') }}</dt><dd class="col-7 fw-bold">{{ $payment->receipt_number }}</dd>@endif
                @if ($payment->rejection_reason)<dt class="col-5">{{ __('Reason') }}</dt><dd class="col-7">{{ $payment->rejection_reason }}</dd>@endif
                <dt class="col-5">{{ __('Invoice') }}</dt><dd class="col-7">@if($payment->invoice)<a href="{{ route('platform.invoices.show', $payment->invoice) }}">{{ $payment->invoice->invoice_number }}</a>@else <span class="text-warning">{{ __('Not allocated') }}</span>@endif</dd>
                @if ($payment->reconciled_at)<dt class="col-5">{{ __('Reconciled') }}</dt><dd class="col-7">{{ \App\Support\Prefs::datetime($payment->reconciled_at) }}</dd>@endif
                @if ($payment->notes)<dt class="col-5">{{ __('Notes') }}</dt><dd class="col-7" style="white-space:pre-line">{{ $payment->notes }}</dd>@endif
            </dl>
        </div></div>

        @if ($payment->status === 'pending')
        @can('platform.payments.verify')
        <div class="card mb-3 border-warning"><div class="card-body">
            <h6>{{ __('Verification') }}</h6>
            <p class="small text-soft">{{ __('Confirm the amount and reference on the bank or mobile-money statement before verifying. Verification issues a receipt and, if the invoice is fully paid, activates or renews the subscription.') }}</p>
            <form method="POST" action="{{ route('platform.payments.verify', $payment) }}" class="mb-2" data-confirm="{{ __('Confirm you have seen TZS :v1 (ref :v2) on the statement?', ['v1' => number_format((float) $payment->amount), 'v2' => $payment->provider_reference ?: 'none']) }}" data-confirm-tone="success" data-confirm-button="{{ __('Verify payment') }}">
                @csrf <input name="note" class="form-control mb-2" placeholder="{{ __('Verification note (optional)') }}" maxlength="500" aria-label="{{ __('Verification note') }}">
                <button class="btn btn-success w-100" type="submit">{{ __('Verify payment') }}</button>
            </form>
            <form method="POST" action="{{ route('platform.payments.reject', $payment) }}" data-confirm="{{ __('Reject this payment? The business owner will be notified.') }}" data-confirm-reason="{{ __('Reason shown to the business owner') }}" data-confirm-button="{{ __('Reject') }}">
                @csrf <button class="btn btn-outline-danger w-100" type="submit">{{ __('Reject') }}</button>
            </form>
        </div></div>
        @endcan
        @endif

        @if (in_array($payment->status, ['verified', 'partially_refunded']))
        @can('platform.payments.refund')
        <form method="POST" action="{{ route('platform.payments.refund', $payment) }}" class="card mb-3" data-confirm="{{ __('Record this refund? The invoice balance is recalculated.') }}" data-confirm-button="{{ __('Record refund') }}">
            @csrf
            <div class="card-body">
                <h6>{{ __('Record refund') }}</h6>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label small" for="refund_amount">{{ __('Amount (max') }} {{ \App\Support\Prefs::number($payment->netAmount(), 2) }})</label><input id="refund_amount" name="amount" type="number" step="0.01" min="0.01" max="{{ $payment->netAmount() }}" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small" for="refund_reference">{{ __('Refund reference') }}</label><input id="refund_reference" name="refund_reference" class="form-control" maxlength="100"></div>
                    <div class="col-12"><label class="form-label small" for="refund_reason">{{ __('Reason') }}</label><input id="refund_reason" name="reason" class="form-control" required maxlength="500"></div>
                </div>
                <button class="btn btn-outline-danger mt-2" type="submit">{{ __('Record refund') }}</button>
            </div>
        </form>
        @endcan
        @can('platform.payments.verify')
        <form method="POST" action="{{ route('platform.payments.reconcile', $payment) }}" class="card" data-confirm="{{ __('Allocate this payment to the selected invoice?') }}" data-confirm-tone="primary" data-confirm-button="{{ __('Reconcile') }}">
            @csrf
            <div class="card-body">
                <h6>{{ __('Reconcile to invoice') }}</h6>
                <select name="invoice_id" class="form-select mb-2" required aria-label="{{ __('Invoice') }}">
                    @forelse ($invoices as $i)<option value="{{ $i->id }}" @selected($payment->invoice_id === $i->id)>{{ $i->invoice_number }} · {{ $i->status }} {{ __('· balance TZS') }} {{ \App\Support\Prefs::number($i->balance()) }}</option>
                    @empty <option value="">{{ __('No invoices for this business') }}</option> @endforelse
                </select>
                <button class="btn btn-outline-primary" type="submit" @disabled($invoices->isEmpty())>{{ __('Reconcile') }}</button>
            </div>
        </form>
        @endcan
        @endif
    </div>
    <div class="col-lg-7">
        <div class="card mb-3"><div class="card-header"><h6 class="mb-0">{{ __('Refunds') }}</h6></div>
            <ul class="list-group list-group-flush small">
                @forelse ($payment->refunds as $r)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ $r->reason }}<br><span class="text-soft">{{ $r->refund_reference }} · {{ \App\Support\Prefs::datetime($r->refunded_at) }}</span></span><span class="fw-bold text-danger">{{ __('-TZS') }} {{ \App\Support\Prefs::number((float) $r->amount, 2) }}</span></li>
                @empty <li class="list-group-item">@include('platform.partials.empty', ['icon' => 'ni-undo', 'title' => __('No refunds')])</li> @endforelse
            </ul>
        </div>
        <div class="card"><div class="card-header"><h6 class="mb-0">{{ __('Audit trail') }}</h6></div>
            <ul class="list-group list-group-flush small">
                @forelse ($trail as $t)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ $t->event }} @if(!empty($t->meta['reason'] ?? null))— {{ $t->meta['reason'] }}@endif</span><span class="text-soft">{{ \App\Support\Prefs::datetime($t->created_at) }} {{ __('· user #') }}{{ $t->user_id ?? 'system' }}</span></li>
                @empty <li class="list-group-item">@include('platform.partials.empty', ['title' => __('No audit entries')])</li> @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
