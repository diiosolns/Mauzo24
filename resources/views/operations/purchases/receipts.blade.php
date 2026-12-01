@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('Goods received'))
@section('subtitle', __('Each delivery adds stock and creates the supplier invoice.'))
@section('actions')@can('purchases.receive')<a href="{{ route('ops.grn.create') }}" class="btn btn-primary btn-sm"><em class="icon ni ni-package"></em><span>{{ __('Receive without order') }}</span></a>@endcan @endsection
@section('content')
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>{{ __('Receipt') }}</th><th>{{ __('Date') }}</th><th>{{ __('Supplier') }}</th><th>{{ __('Order') }}</th><th>{{ __('Supplier invoice') }}</th><th class="text-end">{{ __('Total') }}</th></tr></thead>
    <tbody>
    @forelse ($receipts as $g)
        <tr><td><a href="{{ route('ops.grn.show', $g->id) }}">{{ $g->grn_number }}</a></td><td>{{ \App\Support\Prefs::date($g->received_date) }}</td><td>{{ $g->supplier?->name }}</td>
            <td>@if ($g->order)<a href="{{ route('ops.po.show', $g->order->id) }}">{{ $g->order->po_number }}</a>@else — @endif</td>
            <td>@if ($g->transid)<a href="{{ route('ops.bills.show', $g->transid) }}">#{{ $g->transid }}</a>@endif {{ $g->supplier_invoice_no ? '('.$g->supplier_invoice_no.')' : '' }}</td><td class="text-end">{{ Money::biz($g->total) }}</td></tr>
    @empty
        <tr><td colspan="6">@include('platform.partials.empty', ['icon' => 'ni-package', 'title' => __('No deliveries received yet')])</td></tr>
    @endforelse
    </tbody></table></div><div class="mt-3">{{ $receipts->links() }}</div></div></div>
@endsection
