@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', 'Inventory')
@section('subtitle', 'Stock on hand at average cost. Every change is recorded in the movement ledger.')
@section('actions')
<div class="d-flex gap-2 flex-wrap">
    @can('inventory.adjust')<button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#adjustModal"><em class="icon ni ni-swap"></em><span>Receive / issue / adjust</span></button>@endcan
    @can('inventory.transfer')@if ($locations->count() > 1)<button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#transferModal"><em class="icon ni ni-truck"></em><span>Transfer</span></button>@endif @endcan
    <a href="{{ route('products.print.barcodes') }}" class="btn btn-light btn-sm"><em class="icon ni ni-printer"></em><span>Barcodes</span></a>
</div>
@endsection
@section('content')
@include('operations.stock._nav')
@php $a = $alerts; @endphp
@if ($a['out_of_stock']->count() || $a['low_stock']->count() || $a['expired']->count() || $a['expiring']->count())
    <div class="alert alert-warning small d-flex flex-wrap gap-3 align-items-center">
        <span><strong>{{ $a['out_of_stock']->count() }}</strong> out of stock</span><span><strong>{{ $a['low_stock']->count() }}</strong> low</span>
        <span><strong>{{ $a['expired']->count() }}</strong> expired batches</span><span><strong>{{ $a['expiring']->count() }}</strong> expiring within {{ $a['expiry_days'] }} days</span>
        <a href="{{ route('ops.stock.alerts') }}" class="ms-auto">See alerts →</a>
    </div>
@endif
<div class="card"><div class="card-body">
    <form class="d-flex gap-2 mb-3 flex-wrap" method="GET">
        <input name="q" value="{{ request('q') }}" class="form-control" style="max-width:240px" placeholder="Name or barcode" aria-label="Search">
        <select name="category" class="form-select" style="max-width:200px" aria-label="Category"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c }}" @selected(request('category') === $c)>{{ $c }}</option>@endforeach</select>
        <button class="btn btn-light">Filter</button>
    </form>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>Product</th><th>Category</th><th class="text-end">On hand</th><th class="text-end">Reorder at</th><th class="text-end">Avg. cost</th><th class="text-end">Value</th><th class="text-end">Selling price</th><th></th></tr></thead>
        <tbody>
        @forelse ($products as $p)
            @php $reorder = $p->reorder_level ?? $threshold; $qty = (float) $p->qnty; @endphp
            <tr><td><a href="{{ route('ops.stock.card', $p->id) }}">{{ $p->name }}</a>{{ $p->variant_label ? ' · '.$p->variant_label : '' }}<div class="small text-soft">{{ $p->barcode }}</div></td>
                <td>{{ $p->type }}</td>
                <td class="text-end {{ $qty <= 0 ? 'text-danger fw-bold' : ($qty <= $reorder ? 'text-warning fw-bold' : '') }}">{{ Money::qty($qty) }} {{ $p->unit }}</td>
                <td class="text-end text-soft">{{ Money::qty($reorder) }}</td>
                <td class="text-end">{{ Money::biz(\App\Services\Inventory\StockLedger::averageCost($p), 2) }}</td>
                <td class="text-end">{{ Money::biz(max(0, (float) $p->totalprice)) }}</td>
                <td class="text-end">{{ $p->selling_price !== null ? Money::biz($p->selling_price) : '—' }}</td>
                <td class="text-end"><a href="{{ route('ops.stock.card', $p->id) }}" class="btn btn-sm btn-light">Stock card</a></td></tr>
        @empty
            <tr><td colspan="8">@include('platform.partials.empty', ['icon' => 'ni-package', 'title' => 'No stock products'])</td></tr>
        @endforelse
        </tbody></table></div>
    <div class="mt-3">{{ $products->links() }}</div>
</div></div>
@include('operations.stock._forms')
@endsection
@push('scripts')
<script>
(function () {
    var products = @json($products->getCollection()->map(fn ($p) => ['id' => $p->id, 'name' => $p->name.' ('.\App\Support\Money::qty($p->qnty).')'])->values());
    document.querySelectorAll('[data-product-select]').forEach(function (sel) {
        sel.innerHTML = '<option value="">Choose product</option>' + products.map(function (p) { var o = document.createElement('option'); o.value = p.id; o.textContent = p.name; return o.outerHTML; }).join('');
    });
})();
</script>
@endpush
