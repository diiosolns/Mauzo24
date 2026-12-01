@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('Purchase orders'))
@section('subtitle', __('Orders to suppliers, received in one or more deliveries.'))
@section('actions')
<div class="d-flex gap-2"><a href="{{ route('ops.grn.index') }}" class="btn btn-light btn-sm">{{ __('Goods received') }}</a>
    @can('purchases.create')<a href="{{ route('ops.po.create') }}" class="btn btn-primary btn-sm"><em class="icon ni ni-plus"></em><span>{{ __('New order') }}</span></a>@endcan</div>
@endsection
@section('content')
<div class="card"><div class="card-body">
    <form class="d-flex gap-2 mb-3" method="GET"><select name="status" class="form-select" style="max-width:220px" aria-label="{{ __('Status') }}"><option value="">{{ __('All statuses') }}</option>
        @foreach (['draft' => 'Draft', 'ordered' => 'Ordered', 'partially_received' => 'Partly received', 'received' => 'Received', 'cancelled' => 'Cancelled'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
    </select><button class="btn btn-light">{{ __('Filter') }}</button></form>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Order') }}</th><th>{{ __('Supplier') }}</th><th>{{ __('Ordered') }}</th><th>{{ __('Expected') }}</th><th class="text-end">{{ __('Total') }}</th><th>{{ __('Status') }}</th></tr></thead>
        <tbody>
        @forelse ($orders as $o)
            <tr><td><a href="{{ route('ops.po.show', $o->id) }}">{{ $o->po_number }}</a></td><td>{{ $o->supplier?->name }}</td><td>{{ \App\Support\Prefs::date($o->order_date) }}</td>
                <td>{{ \App\Support\Prefs::date($o->expected_date) ?? '—' }}</td><td class="text-end">{{ Money::biz($o->total) }}</td><td>@include('operations.partials.status', ['status' => $o->status])</td></tr>
        @empty
            <tr><td colspan="6">@include('platform.partials.empty', ['icon' => 'ni-file-text', 'title' => __('No purchase orders yet')])</td></tr>
        @endforelse
        </tbody></table></div>
    <div class="mt-3">{{ $orders->links() }}</div>
</div></div>
@endsection
