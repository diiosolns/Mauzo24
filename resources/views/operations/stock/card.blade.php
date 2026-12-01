@extends('layouts.business')
@php use App\Support\Money; $types = config('operations.stock_movement_types'); $fixedProduct = $product; @endphp
@section('title', __('Stock card · :v1', ['v1' => $product->name]))
@section('subtitle', __(':v1 :v2 on hand · value :v3 · average cost :v4', ['v1' => Money::qty($product->qnty), 'v2' => ($product->unit ?? ''), 'v3' => Money::biz(max(0, (float) $product->totalprice)), 'v4' => Money::biz($avg, 2)]))
@section('actions')
<div class="d-flex gap-2 flex-wrap">
    @can('inventory.adjust')<button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#adjustModal">{{ __('Receive / issue / adjust') }}</button>
        <a href="{{ route('product.edit', $product->id) }}" class="btn btn-light btn-sm">{{ __('Edit product') }}</a>@endcan
    @can('inventory.transfer')@if ($locations->count() > 1)<button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#transferModal">{{ __('Transfer') }}</button>@endif @endcan
</div>
@endsection
@section('content')
@include('operations.stock._nav')
<div class="row g-gs mb-4">
    <div class="col-md-6"><div class="card h-100"><div class="card-body"><h6 class="card-title">{{ __('By location') }}</h6>
        @foreach ($balances as $b)<div class="d-flex justify-content-between border-bottom py-1 small"><span>{{ $b['location']->name }}{{ $b['location']->is_default ? ' (default)' : '' }}</span><span>{{ Money::qty($b['qty']) }}</span></div>@endforeach
    </div></div></div>
    <div class="col-md-6"><div class="card h-100"><div class="card-body"><h6 class="card-title">{{ __('Batches in stock') }}</h6>
        @forelse ($batches as $b)<div class="d-flex justify-content-between border-bottom py-1 small"><span>{{ $b->batch_no }}{{ $b->expiry_date ? ' · expires '.\App\Support\Prefs::date($b->expiry_date) : '' }}</span>
            <span class="{{ $b->expiry_date && $b->expiry_date->isPast() ? 'text-danger' : '' }}">{{ Money::qty($b->qty_remaining) }}</span></div>
        @empty<p class="small text-soft mb-0">{{ $product->track_batches ? __('No batches in stock.') : __('Batch tracking is off for this product.') }}</p>@endforelse
    </div></div></div>
</div>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>{{ __('When') }}</th><th>{{ __('Type') }}</th><th class="text-end">{{ __('In') }}</th><th class="text-end">{{ __('Out') }}</th><th class="text-end">{{ __('Balance') }}</th><th class="text-end">{{ __('Unit cost') }}</th><th class="text-end">{{ __('Value after') }}</th><th>{{ __('Reference / note') }}</th><th>{{ __('By') }}</th></tr></thead>
    <tbody>
    @forelse ($movements as $r)
        <tr><td class="small text-nowrap">{{ \App\Support\Prefs::datetime($r->created_at) }}</td><td class="small">{{ $types[$r->movement_type] ?? $r->movement_type }}</td>
            <td class="text-end text-success">{{ $r->quantity > 0 ? Money::qty($r->quantity) : '' }}</td><td class="text-end text-danger">{{ $r->quantity < 0 ? Money::qty(-$r->quantity) : '' }}</td>
            <td class="text-end">{{ Money::qty($r->qty_after) }}</td><td class="text-end">{{ Money::biz($r->unit_cost, 2) }}</td><td class="text-end">{{ Money::biz($r->value_after) }}</td>
            <td class="small">{{ $r->reference_id ? str_replace('_', ' ', $r->reference_type).' '.$r->reference_id : '' }} <span class="text-soft">{{ $r->note }}</span></td><td class="small">{{ $r->user?->name ?? __('System') }}</td></tr>
    @empty
        <tr><td colspan="9" class="text-center text-soft py-3">{{ __('No movements yet.') }}</td></tr>
    @endforelse
    </tbody></table></div><div class="mt-3">{{ $movements->links() }}</div></div></div>
@include('operations.stock._forms')
@endsection
