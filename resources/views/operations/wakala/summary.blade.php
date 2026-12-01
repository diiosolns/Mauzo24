@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('Wakala summary'))
@section('subtitle', __('Per agent line: cash-in and cash-out volume, commission and current float.'))
@section('actions')<a href="{{ route('wakala.transactions') }}" class="btn btn-light btn-sm">{{ __('Transactions') }}</a>@endsection
@section('content')
<div class="card mb-3"><div class="card-body"><form class="d-flex gap-2 flex-wrap" method="GET">
    <input type="date" name="from" value="{{ $from }}" class="form-control" style="max-width:170px" aria-label="{{ __('From') }}"><input type="date" name="to" value="{{ $to }}" class="form-control" style="max-width:170px" aria-label="{{ __('To') }}"><button class="btn btn-light">{{ __('Show') }}</button></form></div></div>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>{{ __('Agent') }}</th><th>{{ __('Service') }}</th><th class="text-end">{{ __('Transactions') }}</th><th class="text-end">{{ __('Cash-in') }}</th><th class="text-end">{{ __('Cash-out') }}</th><th class="text-end">{{ __('Commission') }}</th><th class="text-end">{{ __('Capital') }}</th><th class="text-end">{{ __('Float now') }}</th></tr></thead>
    <tbody>@forelse ($rows as $r)<tr><td>{{ $r['agent']->agentname }} <span class="small text-soft">{{ $r['agent']->agentno }} · {{ $r['agent']->operator }}</span></td><td>{{ $r['agent']->service }}</td>
        <td class="text-end">{{ $r['count'] }}</td><td class="text-end">{{ Money::biz($r['cash_in']) }}</td><td class="text-end">{{ Money::biz($r['cash_out']) }}</td><td class="text-end">{{ Money::biz($r['commission']) }}</td>
        <td class="text-end">{{ Money::biz($r['capital']) }}</td><td class="text-end fw-medium {{ $r['float'] < 0.1 * max(1, $r['capital']) ? 'text-danger' : '' }}">{{ Money::biz($r['float']) }}</td></tr>
    @empty<tr><td colspan="8">@include('platform.partials.empty', ['icon' => 'ni-mobile', 'title' => __('No agent lines yet')])</td></tr>@endforelse</tbody>
    <tfoot><tr><th colspan="3">{{ __('Total') }}</th><th class="text-end">{{ Money::biz($rows->sum('cash_in')) }}</th><th class="text-end">{{ Money::biz($rows->sum('cash_out')) }}</th><th class="text-end">{{ Money::biz($rows->sum('commission')) }}</th><th class="text-end">{{ Money::biz($rows->sum('capital')) }}</th><th class="text-end">{{ Money::biz($rows->sum('float')) }}</th></tr></tfoot>
</table></div><p class="small text-soft mt-2 mb-0">{{ __('Reversed transactions are excluded. A float below 10% of capital is highlighted.') }}</p></div></div>
@endsection
