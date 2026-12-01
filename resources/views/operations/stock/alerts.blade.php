@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('Stock alerts'))
@section('subtitle', __('Out of stock, below reorder level, expired and soon-to-expire batches.'))
@section('content')
@include('operations.stock._nav')
<div class="row g-gs">
    @foreach ([['Out of stock', $alerts['out_of_stock'], 'danger'], ['Low stock (at or below reorder level)', $alerts['low_stock'], 'warning']] as [$title, $list, $tone])
    <div class="col-lg-6"><div class="card h-100"><div class="card-body"><h6 class="card-title">{{ $title }} <span class="badge text-bg-{{ $tone }}-soft">{{ $list->count() }}</span></h6>
        @forelse ($list as $p)<a href="{{ route('ops.stock.card', $p->id) }}" class="d-flex justify-content-between border-bottom py-1 small text-reset"><span>{{ $p->name }}</span><span>{{ Money::qty($p->qnty) }} / {{ Money::qty($p->reorder_level ?? $threshold) }}</span></a>
        @empty<p class="small text-soft mb-0">{{ __('None.') }}</p>@endforelse
        @can('purchases.create')@if ($list->count())<a href="{{ route('ops.po.create') }}" class="btn btn-sm btn-light mt-2">{{ __('Create purchase order') }}</a>@endif @endcan
    </div></div></div>
    @endforeach
    @foreach ([['Expired batches', $alerts['expired'], 'danger'], ['Expiring within '.$alerts['expiry_days'].' days', $alerts['expiring'], 'warning']] as [$title, $list, $tone])
    <div class="col-lg-6"><div class="card h-100"><div class="card-body"><h6 class="card-title">{{ $title }} <span class="badge text-bg-{{ $tone }}-soft">{{ $list->count() }}</span></h6>
        @forelse ($list as $b)
            <div class="d-flex justify-content-between align-items-center border-bottom py-1 small"><span><a href="{{ route('ops.stock.card', $b->product_id) }}">{{ $b->product?->name }}</a> {{ __('· batch') }} {{ $b->batch_no }} · {{ \App\Support\Prefs::date($b->expiry_date) }}</span>
                <span>{{ Money::qty($b->qty_remaining) }}
                @if ($b->expiry_date->isPast()) @can('inventory.adjust')
                    <form method="POST" action="{{ route('ops.stock.adjust') }}" class="d-inline" data-confirm="{{ __('Write off :v1 expired :v2 (batch :v3)?', ['v1' => Money::qty($b->qty_remaining), 'v2' => $b->product?->name, 'v3' => $b->batch_no]) }}">@csrf
                        <input type="hidden" name="product_id" value="{{ $b->product_id }}"><input type="hidden" name="type" value="expired"><input type="hidden" name="qty" value="{{ $b->qty_remaining }}">
                        <input type="hidden" name="batch_id" value="{{ $b->id }}"><input type="hidden" name="reason" value="Expired batch {{ $b->batch_no }}"><button class="btn btn-link btn-sm p-0 ms-2 text-danger">{{ __('Write off') }}</button></form>
                @endcan @endif</span></div>
        @empty<p class="small text-soft mb-0">{{ __('None.') }}</p>@endforelse
    </div></div></div>
    @endforeach
</div>
@endsection
