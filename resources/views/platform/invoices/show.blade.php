@extends('platform.layouts.app')
@section('title', __('Invoice :v1', ['v1' => $invoice->invoice_number]))
@section('subtitle', ($invoice->business?->name ?? $invoice->businessid))
@section('actions')
    <div class="d-flex gap-2 flex-wrap">
        <button type="button" class="btn btn-light" onclick="window.print()"><em class="icon ni ni-printer"></em><span>{{ __('Print') }}</span></button>
        @if ($invoice->isOutstanding())
            @can('platform.payments.record')
                <a href="{{ route('platform.payments.create', ['invoice' => $invoice->id]) }}" class="btn btn-primary"><em class="icon ni ni-wallet-in"></em><span>{{ __('Record payment') }}</span></a>
            @endcan
            @can('platform.subscriptions.manage')
                @if ((float) $invoice->amount_paid <= 0)
                <form method="POST" action="{{ route('platform.invoices.void', $invoice) }}" data-confirm="{{ __('Void invoice :v1?', ['v1' => $invoice->invoice_number]) }}" data-confirm-reason="{{ __('Reason for voiding') }}" data-confirm-button="{{ __('Void') }}">
                    @csrf <button class="btn btn-outline-danger" type="submit">{{ __('Void') }}</button></form>
                @endif
            @endcan
        @endif
    </div>
@endsection

@section('content')
<div class="row g-gs">
    <div class="col-lg-7">@include('billing.partials.invoice-document', ['invoice' => $invoice, 'settings' => $settings])</div>
    <div class="col-lg-5">
        <div class="card"><div class="card-header"><h6 class="mb-0">{{ __('Payments against this invoice') }}</h6></div>
            <ul class="list-group list-group-flush small">
                @forelse ($invoice->payments as $p)
                    <li class="list-group-item d-flex justify-content-between">
                        <span><a href="{{ route('platform.payments.show', $p) }}">{{ $p->reference }}</a><br><span class="text-soft">{{ config('platform.payment_methods.'.$p->method, $p->method) }} · {{ $p->provider_reference }}</span></span>
                        <span class="text-end">{{ __('TZS') }} {{ \App\Support\Prefs::number((float) $p->amount) }}<br>@include('platform.partials.status', ['status' => $p->status])</span>
                    </li>
                @empty
                    <li class="list-group-item">@include('platform.partials.empty', ['icon' => 'ni-wallet', 'title' => __('No payments recorded')])</li>
                @endforelse
            </ul>
        </div>
        @if ($invoice->subscription)
            <a href="{{ route('platform.subscriptions.show', $invoice->subscription) }}" class="btn btn-outline-primary w-100 mt-3">{{ __('View subscription #') }}{{ $invoice->subscription->id }}</a>
        @endif
    </div>
</div>
@endsection
