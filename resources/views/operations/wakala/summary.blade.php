@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', 'Wakala summary')
@section('subtitle', 'Per agent line: cash-in and cash-out volume, commission and current float.')
@section('actions')<a href="{{ route('wakala.transactions') }}" class="btn btn-light btn-sm">Transactions</a>@endsection
@section('content')
<div class="card mb-3"><div class="card-body"><form class="d-flex gap-2 flex-wrap" method="GET">
    <input type="date" name="from" value="{{ $from }}" class="form-control" style="max-width:170px" aria-label="From"><input type="date" name="to" value="{{ $to }}" class="form-control" style="max-width:170px" aria-label="To"><button class="btn btn-light">Show</button></form></div></div>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>Agent</th><th>Service</th><th class="text-end">Transactions</th><th class="text-end">Cash-in</th><th class="text-end">Cash-out</th><th class="text-end">Commission</th><th class="text-end">Capital</th><th class="text-end">Float now</th></tr></thead>
    <tbody>@forelse ($rows as $r)<tr><td>{{ $r['agent']->agentname }} <span class="small text-soft">{{ $r['agent']->agentno }} · {{ $r['agent']->operator }}</span></td><td>{{ $r['agent']->service }}</td>
        <td class="text-end">{{ $r['count'] }}</td><td class="text-end">{{ Money::biz($r['cash_in']) }}</td><td class="text-end">{{ Money::biz($r['cash_out']) }}</td><td class="text-end">{{ Money::biz($r['commission']) }}</td>
        <td class="text-end">{{ Money::biz($r['capital']) }}</td><td class="text-end fw-medium {{ $r['float'] < 0.1 * max(1, $r['capital']) ? 'text-danger' : '' }}">{{ Money::biz($r['float']) }}</td></tr>
    @empty<tr><td colspan="8">@include('platform.partials.empty', ['icon' => 'ni-mobile', 'title' => 'No agent lines yet'])</td></tr>@endforelse</tbody>
    <tfoot><tr><th colspan="3">Total</th><th class="text-end">{{ Money::biz($rows->sum('cash_in')) }}</th><th class="text-end">{{ Money::biz($rows->sum('cash_out')) }}</th><th class="text-end">{{ Money::biz($rows->sum('commission')) }}</th><th class="text-end">{{ Money::biz($rows->sum('capital')) }}</th><th class="text-end">{{ Money::biz($rows->sum('float')) }}</th></tr></tfoot>
</table></div><p class="small text-soft mt-2 mb-0">Reversed transactions are excluded. A float below 10% of capital is highlighted.</p></div></div>
@endsection
