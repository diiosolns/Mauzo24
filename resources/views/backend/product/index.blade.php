@extends('layouts.business')
@php use App\Support\Prefs; @endphp
@section('title', __('Products'))
@section('subtitle', __('Everything you sell: stock on hand, prices and value. Categories are managed on their own page.'))
@section('actions')
<div class="d-flex gap-2 flex-wrap">
    @can('inventory.adjust')
        <a href="{{ route('product.add') }}" class="btn btn-primary btn-sm"><em class="icon ni ni-plus"></em><span>{{ __('Add product') }}</span></a>
        <a href="{{ route('imports.show', 'products') }}" class="btn btn-light btn-sm"><em class="icon ni ni-upload"></em><span>{{ __('Import CSV') }}</span></a>
    @endcan
    <a href="{{ route('itemfamily.index') }}" class="btn btn-light btn-sm"><em class="icon ni ni-folder"></em><span>{{ __('Categories') }}</span></a>
    <a href="{{ route('products.print.barcodes') }}" target="_blank" class="btn btn-light btn-sm"><em class="icon ni ni-printer"></em><span>{{ __('Barcodes') }}</span></a>
</div>
@endsection

@section('content')
<div class="row g-gs mb-3">
    <div class="col-sm-4"><div class="card card-bordered"><div class="card-body py-3"><div class="small text-soft">{{ __('Products') }}</div><div class="h4 mb-0">{{ Prefs::number($stats['count']) }}</div></div></div></div>
    <div class="col-sm-4"><div class="card card-bordered"><div class="card-body py-3"><div class="small text-soft">{{ __('Stock value (at cost)') }}</div><div class="h4 mb-0">{{ Prefs::number($stats['value']) }}</div></div></div></div>
    <div class="col-sm-4"><div class="card card-bordered"><div class="card-body py-3"><div class="small text-soft">{{ __('Low stock') }}</div><div class="h4 mb-0 {{ $stats['low'] ? 'text-danger' : '' }}">{{ Prefs::number($stats['low']) }}</div></div></div></div>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5"><label class="form-label" for="q">{{ __('Search') }}</label><input id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="{{ __('Name or barcode') }}"></div>
            <div class="col-md-3"><label class="form-label" for="category">{{ __('Category') }}</label>
                <select id="category" name="category" class="form-select">
                    <option value="">{{ __('All categories') }}</option>
                    @foreach ($categories as $c)<option value="{{ $c }}" @selected(mb_strtolower($filters['category']) === mb_strtolower($c))>{{ $c }}</option>@endforeach
                    <option value="__none" @selected($filters['category'] === '__none')>{{ __('No category') }}</option>
                </select></div>
            <div class="col-md-2"><label class="form-label" for="kind">{{ __('Type') }}</label>
                <select id="kind" name="kind" class="form-select">
                    <option value="">{{ __('All') }}</option>
                    <option value="product" @selected($filters['kind'] === 'product')>{{ __('Products') }}</option>
                    <option value="service" @selected($filters['kind'] === 'service')>{{ __('Services') }}</option>
                </select></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary flex-grow-1">{{ __('Filter') }}</button>@if (array_filter($filters))<a href="{{ route('product.index') }}" class="btn btn-light" title="{{ __('Clear') }}"><em class="icon ni ni-cross"></em></a>@endif</div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-middle mb-0">
            <thead class="table-light"><tr>
                <th>{{ __('Product') }}</th>
                <th>{{ __('Category') }}</th>
                <th class="text-end">{{ __('In stock') }}</th>
                <th class="text-end">{{ __('Cost price') }}</th>
                <th class="text-end">{{ __('Selling price') }}</th>
                <th class="text-end">{{ __('Value') }}</th>
                <th class="text-end"><span class="visually-hidden">{{ __('Actions') }}</span></th>
            </tr></thead>
            <tbody>
            @forelse ($products as $p)
                @php $service = $p->cat === 'Service'; $low = ! $service && (float) $p->qnty <= (float) ($p->reorder_level ?? $threshold); @endphp
                <tr>
                    <td>
                        <a href="{{ route('product.show', $p->id) }}" class="fw-medium">{{ $p->name }}</a>
                        <div class="small text-soft">{{ $p->barcode }}@if ($service) · {{ __('Service') }}@endif</div>
                    </td>
                    <td>@if ($p->type)<a href="{{ route('product.index', ['category' => $p->type]) }}" class="badge text-bg-light">{{ $p->type }}</a>@else<span class="text-soft small">—</span>@endif</td>
                    <td class="text-end">@if ($service)<span class="text-soft">—</span>@else<span class="{{ $low ? 'text-danger fw-bold' : '' }}">{{ Prefs::number($p->qnty) }}</span>@if ($p->unit) <span class="small text-soft">{{ $p->unit }}</span>@endif @endif</td>
                    <td class="text-end">{{ Prefs::number($p->unitprice) }}</td>
                    <td class="text-end">{{ $p->selling_price !== null ? Prefs::number($p->selling_price) : '—' }}</td>
                    <td class="text-end">{{ $service ? '—' : Prefs::number(max(0, (float) $p->qnty) * (float) $p->unitprice) }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('product.show', $p->id) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('View') }}" aria-label="{{ __('View') }}"><em class="icon ni ni-eye"></em></a>
                        @can('inventory.adjust')<a href="{{ route('product.edit', $p->id) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"><em class="icon ni ni-edit"></em></a>@endcan
                        @can('inventory.delete')
                            <form method="POST" action="{{ route('product.destroy', $p->id) }}" class="d-inline" data-confirm="{{ __('Delete ":v1"?', ['v1' => $p->name]) }}">@csrf @method('DELETE')
                                <button class="btn btn-sm btn-icon btn-light text-danger" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"><em class="icon ni ni-trash"></em></button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">@include('partials.empty-state', ['icon' => 'ni-package', 'title' => array_filter($filters) ? __('No products match these filters') : __('No products yet'),
                    'text' => array_filter($filters) ? null : __('Add your products one by one, or import them all at once from a CSV file.'),
                    'action' => array_filter($filters) ? null : [__('Import CSV'), route('imports.show', 'products')]])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($products->hasPages())<div class="card-body">{{ $products->links() }}</div>@endif
</div>
@endsection
