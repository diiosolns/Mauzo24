@extends('platform.layouts.app')
@section('title', __('Payments'))
@section('subtitle', __('Subscription payments: recording, verification, refunds and reconciliation'))
@section('actions')
    <div class="d-flex gap-2">
        <a href="{{ route('platform.payments.statements.index') }}" class="btn btn-light"><em class="icon ni ni-file-text"></em><span>{{ __('Statements') }}</span></a>
        <a href="{{ route('platform.payments.legacy') }}" class="btn btn-light"><em class="icon ni ni-archive"></em><span>{{ __('Legacy records') }}</span></a>
        @can('platform.payments.record')<a href="{{ route('platform.payments.create') }}" class="btn btn-primary"><em class="icon ni ni-plus"></em><span>{{ __('Record payment') }}</span></a>@endcan
    </div>
@endsection

@section('content')
<div class="row g-gs mb-3">
    <div class="col-sm-6">@include('platform.partials.kpi', ['label' => __('Awaiting verification'), 'value' => $pending, 'icon' => 'ni-clock', 'tone' => 'warning', 'href' => route('platform.payments.index', ['status' => 'pending'])])</div>
    <div class="col-sm-6">@include('platform.partials.kpi', ['label' => __('Verified but not matched to an invoice'), 'value' => $unallocated, 'icon' => 'ni-link-alt', 'tone' => 'info', 'href' => route('platform.payments.index', ['unallocated' => 1])])</div>
</div>
<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4"><label class="form-label small" for="q">{{ __('Search') }}</label><input type="search" id="q" name="q" class="form-control" value="{{ request('q') }}" placeholder="{{ __('Reference, provider ref, receipt, phone, business') }}"></div>
            <div class="col-6 col-md-2"><label class="form-label small" for="status">{{ __('Status') }}</label>
                <select id="status" name="status" class="form-select"><option value="">{{ __('Any') }}</option>@foreach (['pending', 'verified', 'rejected', 'failed', 'partially_refunded', 'refunded'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><label class="form-label small" for="method">{{ __('Method') }}</label>
                <select id="method" name="method" class="form-select"><option value="">{{ __('Any') }}</option>@foreach (config('platform.payment_methods') as $k => $l)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><label class="form-label small" for="provider">{{ __('Provider') }}</label>
                <select id="provider" name="provider" class="form-select"><option value="">{{ __('Any') }}</option>@foreach (config('platform.payment_providers') as $k => $l)<option value="{{ $k }}" @selected(request('provider') === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit">{{ __('Filter') }}</button><a href="{{ route('platform.payments.index') }}" class="btn btn-light">{{ __('Reset') }}</a></div>
        </form>
    </div>
    @if ($payments->isEmpty())
        @include('platform.partials.empty', ['icon' => 'ni-wallet', 'title' => __('No payments found')])
    @else
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>{{ __('Reference') }}</th><th>{{ __('Business') }}</th><th>{{ __('Method') }}</th><th>{{ __('Provider ref') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Invoice') }}</th><th>{{ __('Paid') }}</th><th></th></tr></thead>
        <tbody>
        @foreach ($payments as $p)
            <tr>
                <td>{{ $p->reference }}<div class="small text-soft">{{ $p->source }}</div></td>
                <td>{{ $p->business?->name ?? $p->businessid }}</td>
                <td>{{ config('platform.payment_methods.'.$p->method, $p->method) }}<div class="small text-soft">{{ config('platform.payment_providers.'.$p->provider, $p->provider) }}</div></td>
                <td class="small">{{ $p->provider_reference }}</td>
                <td>{{ __('TZS') }} {{ \App\Support\Prefs::number((float) $p->amount) }}@if((float)$p->refunded_amount > 0)<div class="small text-danger">-{{ \App\Support\Prefs::number((float) $p->refunded_amount) }}</div>@endif</td>
                <td>@include('platform.partials.status', ['status' => $p->status])</td>
                <td class="small">{{ $p->invoice?->invoice_number ?? '—' }}</td>
                <td class="small">{{ \App\Support\Prefs::date($p->paid_at) }}</td>
                <td class="text-end"><a href="{{ route('platform.payments.show', $p) }}" class="btn btn-sm btn-outline-primary">{{ __('Open') }}</a></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="card-body">{{ $payments->links() }}</div>
    @endif
</div>
@endsection
