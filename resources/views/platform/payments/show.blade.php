@extends('platform.layouts.app')
@section('title', 'Payment '.$payment->reference)
@section('subtitle', ($payment->business?->name ?? $payment->businessid).' · TZS '.number_format((float) $payment->amount, 2))

@section('content')
<div class="row g-gs">
    <div class="col-lg-5">
        <div class="card mb-3"><div class="card-body">
            <div class="d-flex justify-content-between mb-2"><h6 class="mb-0">Details</h6>@include('platform.partials.status', ['status' => $payment->status])</div>
            <dl class="row small mb-0">
                <dt class="col-5">Amount</dt><dd class="col-7">TZS {{ number_format((float) $payment->amount, 2) }}</dd>
                @if ((float) $payment->refunded_amount > 0)<dt class="col-5">Refunded</dt><dd class="col-7 text-danger">TZS {{ number_format((float) $payment->refunded_amount, 2) }}</dd>@endif
                <dt class="col-5">Method</dt><dd class="col-7">{{ config('platform.payment_methods.'.$payment->method, $payment->method) }} {{ $payment->provider ? '· '.config('platform.payment_providers.'.$payment->provider, $payment->provider) : '' }}</dd>
                <dt class="col-5">Provider reference</dt><dd class="col-7">{{ $payment->provider_reference ?: '—' }}</dd>
                <dt class="col-5">Payer</dt><dd class="col-7">{{ $payment->payer_name ?: '—' }} {{ $payment->payer_phone }}</dd>
                <dt class="col-5">Paid at</dt><dd class="col-7">{{ $payment->paid_at?->format('d M Y H:i') }}</dd>
                <dt class="col-5">Recorded</dt><dd class="col-7">{{ $payment->created_at?->format('d M Y H:i') }} by {{ $payment->recorder?->name ?? ($payment->source === 'owner' ? 'business owner' : 'system') }}</dd>
                @if ($payment->verified_at)<dt class="col-5">{{ $payment->status === 'rejected' ? 'Rejected' : 'Verified' }}</dt><dd class="col-7">{{ $payment->verified_at->format('d M Y H:i') }} by {{ $payment->verifier?->name ?? 'gateway' }}</dd>@endif
                @if ($payment->receipt_number)<dt class="col-5">Receipt</dt><dd class="col-7 fw-bold">{{ $payment->receipt_number }}</dd>@endif
                @if ($payment->rejection_reason)<dt class="col-5">Reason</dt><dd class="col-7">{{ $payment->rejection_reason }}</dd>@endif
                <dt class="col-5">Invoice</dt><dd class="col-7">@if($payment->invoice)<a href="{{ route('platform.invoices.show', $payment->invoice) }}">{{ $payment->invoice->invoice_number }}</a>@else <span class="text-warning">Not allocated</span>@endif</dd>
                @if ($payment->reconciled_at)<dt class="col-5">Reconciled</dt><dd class="col-7">{{ $payment->reconciled_at->format('d M Y H:i') }}</dd>@endif
                @if ($payment->notes)<dt class="col-5">Notes</dt><dd class="col-7" style="white-space:pre-line">{{ $payment->notes }}</dd>@endif
            </dl>
        </div></div>

        @if ($payment->status === 'pending')
        @can('platform.payments.verify')
        <div class="card mb-3 border-warning"><div class="card-body">
            <h6>Verification</h6>
            <p class="small text-soft">Confirm the amount and reference on the bank or mobile-money statement before verifying. Verification issues a receipt and, if the invoice is fully paid, activates or renews the subscription.</p>
            <form method="POST" action="{{ route('platform.payments.verify', $payment) }}" class="mb-2" data-confirm="Confirm you have seen TZS {{ number_format((float) $payment->amount) }} (ref {{ $payment->provider_reference ?: 'none' }}) on the statement?" data-confirm-tone="success" data-confirm-button="Verify payment">
                @csrf <input name="note" class="form-control mb-2" placeholder="Verification note (optional)" maxlength="500" aria-label="Verification note">
                <button class="btn btn-success w-100" type="submit">Verify payment</button>
            </form>
            <form method="POST" action="{{ route('platform.payments.reject', $payment) }}" data-confirm="Reject this payment? The business owner will be notified." data-confirm-reason="Reason shown to the business owner" data-confirm-button="Reject">
                @csrf <button class="btn btn-outline-danger w-100" type="submit">Reject</button>
            </form>
        </div></div>
        @endcan
        @endif

        @if (in_array($payment->status, ['verified', 'partially_refunded']))
        @can('platform.payments.refund')
        <form method="POST" action="{{ route('platform.payments.refund', $payment) }}" class="card mb-3" data-confirm="Record this refund? The invoice balance is recalculated." data-confirm-button="Record refund">
            @csrf
            <div class="card-body">
                <h6>Record refund</h6>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label small" for="refund_amount">Amount (max {{ number_format($payment->netAmount(), 2) }})</label><input id="refund_amount" name="amount" type="number" step="0.01" min="0.01" max="{{ $payment->netAmount() }}" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small" for="refund_reference">Refund reference</label><input id="refund_reference" name="refund_reference" class="form-control" maxlength="100"></div>
                    <div class="col-12"><label class="form-label small" for="refund_reason">Reason</label><input id="refund_reason" name="reason" class="form-control" required maxlength="500"></div>
                </div>
                <button class="btn btn-outline-danger mt-2" type="submit">Record refund</button>
            </div>
        </form>
        @endcan
        @can('platform.payments.verify')
        <form method="POST" action="{{ route('platform.payments.reconcile', $payment) }}" class="card" data-confirm="Allocate this payment to the selected invoice?" data-confirm-tone="primary" data-confirm-button="Reconcile">
            @csrf
            <div class="card-body">
                <h6>Reconcile to invoice</h6>
                <select name="invoice_id" class="form-select mb-2" required aria-label="Invoice">
                    @forelse ($invoices as $i)<option value="{{ $i->id }}" @selected($payment->invoice_id === $i->id)>{{ $i->invoice_number }} · {{ $i->status }} · balance TZS {{ number_format($i->balance()) }}</option>
                    @empty <option value="">No invoices for this business</option> @endforelse
                </select>
                <button class="btn btn-outline-primary" type="submit" @disabled($invoices->isEmpty())>Reconcile</button>
            </div>
        </form>
        @endcan
        @endif
    </div>
    <div class="col-lg-7">
        <div class="card mb-3"><div class="card-header"><h6 class="mb-0">Refunds</h6></div>
            <ul class="list-group list-group-flush small">
                @forelse ($payment->refunds as $r)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ $r->reason }}<br><span class="text-soft">{{ $r->refund_reference }} · {{ $r->refunded_at?->format('d M Y H:i') }}</span></span><span class="fw-bold text-danger">-TZS {{ number_format((float) $r->amount, 2) }}</span></li>
                @empty <li class="list-group-item">@include('platform.partials.empty', ['icon' => 'ni-undo', 'title' => 'No refunds'])</li> @endforelse
            </ul>
        </div>
        <div class="card"><div class="card-header"><h6 class="mb-0">Audit trail</h6></div>
            <ul class="list-group list-group-flush small">
                @forelse ($trail as $t)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ $t->event }} @if(!empty($t->meta['reason'] ?? null))— {{ $t->meta['reason'] }}@endif</span><span class="text-soft">{{ $t->created_at?->format('d M Y H:i') }} · user #{{ $t->user_id ?? 'system' }}</span></li>
                @empty <li class="list-group-item">@include('platform.partials.empty', ['title' => 'No audit entries'])</li> @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
