@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('Batches & expiry'))
@section('subtitle', __('Batch-tracked stock is sold first-expiry-first-out.'))
@section('actions')<a href="{{ route('ops.stock.batches', request()->boolean('all') ? [] : ['all' => 1]) }}" class="btn btn-light btn-sm">{{ request()->boolean('all') ? __('Hide used-up batches') : __('Show all batches') }}</a>@endsection
@section('content')
@include('operations.stock._nav')
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Batch') }}</th><th>{{ __('Received') }}</th><th>{{ __('Expiry') }}</th><th class="text-end">{{ __('Received qty') }}</th><th class="text-end">{{ __('Remaining') }}</th><th class="text-end">{{ __('Unit cost') }}</th><th>{{ __('Location') }}</th></tr></thead>
    <tbody>
    @forelse ($rows as $b)
        <tr><td><a href="{{ route('ops.stock.card', $b->product_id) }}">{{ $b->product?->name }}</a></td><td>{{ $b->batch_no }}</td><td>{{ \App\Support\Prefs::date($b->received_at) }}</td>
            <td class="{{ $b->expiry_date && $b->expiry_date->isPast() ? 'text-danger fw-bold' : '' }}">{{ \App\Support\Prefs::date($b->expiry_date) ?? '—' }}</td>
            <td class="text-end">{{ Money::qty($b->qty_received) }}</td><td class="text-end">{{ Money::qty($b->qty_remaining) }}</td><td class="text-end">{{ Money::biz($b->unit_cost, 2) }}</td><td>{{ $b->location?->name }}</td></tr>
    @empty
        <tr><td colspan="8">@include('platform.partials.empty', ['icon' => 'ni-calendar', 'title' => __('No batches'), 'text' => __('Turn on "Track batches & expiry dates" on a product, then receive it with a batch number.')])</td></tr>
    @endforelse
    </tbody></table></div><div class="mt-3">{{ $rows->links() }}</div></div></div>
@endsection
