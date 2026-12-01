@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('Customer balances'))
@section('subtitle', __('What customers owe, overdue amounts and statements.'))
@section('content')
<div class="row g-3 mb-3">
    <div class="col-sm-6"><div class="card"><div class="card-body"><div class="small text-soft text-uppercase">{{ __('Total owed by customers') }}</div><div class="h4 mb-0">{{ Money::biz($total) }}</div></div></div></div>
    <div class="col-sm-6"><div class="card"><div class="card-body"><div class="small text-soft text-uppercase">{{ __('Overdue') }}</div><div class="h4 mb-0 text-danger">{{ Money::biz($overdue) }}</div></div></div></div>
</div>
<div class="card"><div class="card-body">
    <form class="d-flex gap-2 mb-3 flex-wrap" method="GET">
        <input name="q" value="{{ request('q') }}" class="form-control" style="max-width:260px" placeholder="{{ __('Search customer') }}" aria-label="{{ __('Search') }}">
        <select name="filter" class="form-select" style="max-width:200px" aria-label="{{ __('Filter') }}"><option value="">{{ __('All customers') }}</option><option value="owing" @selected(request('filter') === 'owing')>{{ __('Owing only') }}</option></select>
        <button class="btn btn-light">{{ __('Filter') }}</button>
    </form>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Customer') }}</th><th class="text-end">{{ __('Credit limit') }}</th><th class="text-end">{{ __('Open invoices') }}</th><th class="text-end">{{ __('Overdue') }}</th><th class="text-end">{{ __('Balance') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr><td>{{ $r['customer']->name }}<div class="small text-soft">{{ $r['customer']->phone }}</div></td>
                <td class="text-end">{{ $r['customer']->credit_limit !== null ? Money::biz($r['customer']->credit_limit) : '—' }}</td>
                <td class="text-end">{{ $r['open'] }}</td><td class="text-end {{ $r['overdue'] > 0 ? 'text-danger' : 'text-soft' }}">{{ Money::biz($r['overdue']) }}</td>
                <td class="text-end fw-medium {{ $r['balance'] < 0 ? 'text-success' : '' }}">{{ Money::biz($r['balance']) }}{{ $r['balance'] < 0 ? ' credit' : '' }}</td>
                <td class="text-end"><a href="{{ route('ops.customers.statement', $r['customer']->id) }}" class="btn btn-sm btn-light">{{ __('Statement') }}</a></td></tr>
        @empty
            <tr><td colspan="6">@include('platform.partials.empty', ['icon' => 'ni-users', 'title' => __('No customers found')])</td></tr>
        @endforelse
        </tbody></table></div>
</div></div>
@endsection
