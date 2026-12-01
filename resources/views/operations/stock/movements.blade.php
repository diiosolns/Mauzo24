@extends('layouts.business')
@php use App\Support\Money; $types = config('operations.stock_movement_types'); @endphp
@section('title', __('Stock movement ledger'))
@section('subtitle', __('Every quantity change, with cost, reference and the user who made it. Entries are never edited — corrections are new entries.'))
@section('content')
@include('operations.stock._nav')
<div class="card"><div class="card-body">
    <form class="row g-2 mb-3" method="GET">
        <div class="col-md-3"><select name="product" class="form-select" aria-label="{{ __('Product') }}"><option value="">{{ __('All products') }}</option>@foreach ($products as $p)<option value="{{ $p->id }}" @selected((string) request('product') === (string) $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="type" class="form-select" aria-label="{{ __('Type') }}"><option value="">{{ __('All types') }}</option>@foreach ($types as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="location" class="form-select" aria-label="{{ __('Location') }}"><option value="">{{ __('All locations') }}</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected((string) request('location') === (string) $l->id)>{{ $l->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" aria-label="{{ __('From') }}"></div>
        <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" aria-label="{{ __('To') }}"></div>
        <div class="col-md-1"><button class="btn btn-light w-100">{{ __('Go') }}</button></div>
    </form>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('When') }}</th><th>{{ __('Product') }}</th><th>{{ __('Type') }}</th><th class="text-end">{{ __('Qty') }}</th><th class="text-end">{{ __('Unit cost') }}</th><th class="text-end">{{ __('Value') }}</th><th class="text-end">{{ __('Balance') }}</th><th>{{ __('Reference') }}</th><th>{{ __('Location') }}</th><th>{{ __('By') }}</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr><td class="text-nowrap small">{{ \App\Support\Prefs::datetime($r->created_at) }}</td><td><a href="{{ route('ops.stock.card', $r->product_id) }}">{{ $r->product?->name }}</a></td>
                <td class="small">{{ $types[$r->movement_type] ?? $r->movement_type }}{{ $r->batch ? ' · '.$r->batch->batch_no : '' }}</td>
                <td class="text-end {{ $r->quantity < 0 ? 'text-danger' : 'text-success' }}">{{ $r->quantity > 0 ? '+' : '' }}{{ Money::qty($r->quantity) }}</td>
                <td class="text-end">{{ Money::biz($r->unit_cost, 2) }}</td><td class="text-end">{{ Money::biz($r->total_cost) }}</td><td class="text-end">{{ Money::qty($r->qty_after) }}</td>
                <td class="small">{{ $r->reference_id ? str_replace('_', ' ', $r->reference_type).' '.$r->reference_id : '—' }}<div class="text-soft">{{ \Illuminate\Support\Str::limit($r->note, 60) }}</div></td>
                <td class="small">{{ $r->location?->name ?? '—' }}</td><td class="small">{{ $r->user?->name ?? __('System') }}</td></tr>
        @empty
            <tr><td colspan="10">@include('platform.partials.empty', ['icon' => 'ni-list', 'title' => __('No movements match')])</td></tr>
        @endforelse
        </tbody></table></div>
    <div class="mt-3">{{ $rows->links() }}</div>
</div></div>
@endsection
