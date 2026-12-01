@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', 'Stock valuation')
@section('subtitle', 'Quantity on hand × weighted average cost.')
@section('content')
@include('operations.stock._nav')
<div class="card mb-3"><div class="card-body d-flex flex-wrap gap-4 align-items-end">
    <form class="d-flex gap-2 flex-wrap" method="GET">
        <select name="location" class="form-select" aria-label="Location"><option value="">All locations</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected((string) request('location') === (string) $l->id)>{{ $l->name }}</option>@endforeach</select>
        <select name="category" class="form-select" aria-label="Category"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c }}" @selected(request('category') === $c)>{{ $c }}</option>@endforeach</select>
        <button class="btn btn-light">Show</button>
    </form>
    <div class="ms-auto text-end"><div class="small text-soft text-uppercase">Total stock value</div><div class="h4 mb-0">{{ Money::biz($val['value']) }}</div></div>
</div></div>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>Product</th><th>Category</th><th class="text-end">Quantity</th><th class="text-end">Avg. cost</th><th class="text-end">Value</th><th class="text-end">Selling price</th><th class="text-end">Potential margin</th></tr></thead>
    <tbody>@foreach ($val['rows'] as $r)
        <tr><td>{{ $r['name'] }}</td><td>{{ $r['category'] }}</td><td class="text-end">{{ Money::qty($r['qty']) }} {{ $r['unit'] }}</td><td class="text-end">{{ Money::biz($r['avg_cost'], 2) }}</td>
            <td class="text-end">{{ Money::biz($r['value']) }}</td><td class="text-end">{{ $r['selling_price'] !== null ? Money::biz($r['selling_price']) : '—' }}</td>
            <td class="text-end">{{ $r['selling_price'] !== null && $r['selling_price'] > 0 ? round(($r['selling_price'] - $r['avg_cost']) / $r['selling_price'] * 100, 1).'%' : '—' }}</td></tr>
    @endforeach</tbody>
    <tfoot><tr><th colspan="4" class="text-end">Total</th><th class="text-end">{{ Money::biz($val['value']) }}</th><th colspan="2"></th></tr></tfoot>
</table></div></div></div>
@endsection
