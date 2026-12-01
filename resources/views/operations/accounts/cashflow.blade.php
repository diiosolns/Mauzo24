@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', 'Cash flow')
@section('subtitle', 'Money in and out of your cash, bank and mobile-money accounts.')
@section('content')
<div class="card mb-3"><div class="card-body"><form class="d-flex gap-2 flex-wrap" method="GET">
    <input type="date" name="from" value="{{ $from }}" class="form-control" style="max-width:170px" aria-label="From"><input type="date" name="to" value="{{ $to }}" class="form-control" style="max-width:170px" aria-label="To"><button class="btn btn-light">Show</button></form></div></div>
<div class="row g-3 mb-3">
    @foreach ([['Opening balance', $flow['opening'], ''], ['Money in', $flow['inflow'], 'text-success'], ['Money out', $flow['outflow'], 'text-danger'], ['Closing balance', $flow['closing'], '']] as [$l, $v, $c])
        <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="small text-soft text-uppercase">{{ $l }}</div><div class="h5 mb-0 {{ $c }}">{{ Money::biz($v) }}</div></div></div></div>
    @endforeach
</div>
<div class="row g-gs">
    <div class="col-lg-7"><div class="card"><div class="card-body"><h6 class="card-title">By account</h6><div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Account</th><th class="text-end">Opening</th><th class="text-end">In</th><th class="text-end">Out</th><th class="text-end">Closing</th></tr></thead>
        <tbody>@foreach ($flow['accounts'] as $a)<tr><td><a href="{{ route('ops.accounts.show', $a['id']) }}">{{ $a['name'] }}</a></td><td class="text-end">{{ Money::biz($a['opening']) }}</td>
            <td class="text-end text-success">{{ Money::biz($a['inflow']) }}</td><td class="text-end text-danger">{{ Money::biz($a['outflow']) }}</td><td class="text-end">{{ Money::biz($a['closing']) }}</td></tr>@endforeach</tbody>
    </table></div></div></div></div>
    <div class="col-lg-5"><div class="card"><div class="card-body"><h6 class="card-title">By category</h6><div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Category</th><th class="text-end">In</th><th class="text-end">Out</th></tr></thead>
        <tbody>@forelse ($flow['categories'] as $cat => $v)<tr><td>{{ ucfirst(str_replace('_', ' ', $cat)) }}</td><td class="text-end">{{ $v['inflow'] ? Money::biz($v['inflow']) : '' }}</td><td class="text-end">{{ $v['outflow'] ? Money::biz($v['outflow']) : '' }}</td></tr>
        @empty<tr><td colspan="3" class="text-center text-soft py-3">No movements in this period.</td></tr>@endforelse</tbody>
    </table></div></div></div></div>
</div>
@endsection
