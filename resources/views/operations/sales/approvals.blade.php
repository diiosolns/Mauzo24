@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('Sales awaiting approval'))
@section('subtitle', __('Credit beyond limits and large discounts are held here; no stock is issued until approved.'))
@section('content')
<div class="card"><div class="card-body">
    @if ($pending->isEmpty())
        @include('platform.partials.empty', ['icon' => 'ni-check-circle', 'title' => __('Nothing is waiting for approval')])
    @else
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Sale') }}</th><th>{{ __('Date') }}</th><th>{{ __('Customer') }}</th><th class="text-end">{{ __('Total') }}</th><th>{{ __('Why held') }}</th><th></th></tr></thead>
        <tbody>
        @foreach ($pending as $s)
            <tr><td><a href="{{ route('ops.sales.show', $s->transid) }}">#{{ $s->transid }}</a></td><td>{{ \App\Support\Prefs::datetime($s->transdate, false) }}</td>
                <td>{{ $customers[$s->customerid] ?? __('Walk-in') }}</td><td class="text-end">{{ Money::biz($s->amounttotal) }}</td>
                <td class="small text-soft">{{ \Illuminate\Support\Str::after($s->remarks, '[Held for approval: ') ? rtrim(\Illuminate\Support\Str::after($s->remarks, '[Held for approval: '), ']') : '' }}</td>
                <td class="text-nowrap">
                    <form method="POST" action="{{ route('ops.sales.approve', $s->transid) }}" class="d-inline" data-confirm="{{ __('Approve sale #:v1?', ['v1' => $s->transid]) }}" data-confirm-tone="primary" data-confirm-button="{{ __('Approve') }}">@csrf<button class="btn btn-sm btn-primary">{{ __('Approve') }}</button></form>
                    <form method="POST" action="{{ route('ops.sales.reject', $s->transid) }}" class="d-inline" data-confirm="{{ __('Reject sale #:v1?', ['v1' => $s->transid]) }}" data-confirm-reason="{{ __('Reason') }}">@csrf<button class="btn btn-sm btn-outline-danger">{{ __('Reject') }}</button></form>
                </td></tr>
        @endforeach
        </tbody></table></div>
    @endif
</div></div>
@endsection
