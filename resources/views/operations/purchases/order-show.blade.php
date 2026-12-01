@extends('layouts.business')
@php use App\Support\Money; $m = fn ($v) => Money::biz($v); @endphp
@section('title', __('Purchase order :v1', ['v1' => $po->po_number]))
@section('subtitle')
    {{ $po->supplier?->name }} {{ __('· ordered') }} {{ \App\Support\Prefs::date($po->order_date) }}{{ $po->expected_date ? ' · expected '.\App\Support\Prefs::date($po->expected_date) : '' }} · @include('operations.partials.status', ['status' => $po->status])
@endsection
@section('actions')
<div class="d-flex gap-2 flex-wrap">
    @if (! in_array($po->status, ['draft', 'cancelled'], true)) @can('documents.create')
        <form method="POST" action="{{ route('documents.from-po', $po->id) }}">@csrf<button class="btn btn-sm btn-light"><em class="icon ni ni-file-pdf"></em><span>{{ __('PDF / send to supplier') }}</span></button></form>
    @endcan @endif
    @if ($po->status === 'draft') @can('purchases.create')<form method="POST" action="{{ route('ops.po.submit', $po->id) }}">@csrf<button class="btn btn-sm btn-primary">{{ __('Mark as ordered') }}</button></form>@endcan @endif
    @if (in_array($po->status, ['ordered', 'partially_received'], true)) @can('purchases.receive')<a href="{{ route('ops.grn.create', ['po' => $po->id]) }}" class="btn btn-sm btn-primary"><em class="icon ni ni-package"></em><span>{{ __('Receive goods') }}</span></a>@endcan @endif
    @if ($po->status === 'partially_received') @can('purchases.update')<form method="POST" action="{{ route('ops.po.close', $po->id) }}" data-confirm="{{ __('Close this order? The remaining quantities will no longer be expected.') }}" data-confirm-tone="primary">@csrf<button class="btn btn-sm btn-light">{{ __('Close short') }}</button></form>@endcan @endif
    @if (in_array($po->status, ['draft', 'ordered'], true)) @can('purchases.update')<form method="POST" action="{{ route('ops.po.cancel', $po->id) }}" data-confirm="{{ __('Cancel this purchase order?') }}" data-confirm-reason="{{ __('Reason') }}">@csrf<button class="btn btn-sm btn-outline-danger">{{ __('Cancel order') }}</button></form>@endcan @endif
</div>
@endsection
@section('content')
<div class="card mb-4"><div class="card-body"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>{{ __('Product') }}</th><th class="text-end">{{ __('Ordered') }}</th><th class="text-end">{{ __('Received') }}</th><th class="text-end">{{ __('Outstanding') }}</th><th class="text-end">{{ __('Unit cost') }}</th><th class="text-end">{{ __('Amount') }}</th></tr></thead>
    <tbody>@foreach ($po->lines as $l)
        <tr><td>{{ $l->description }}</td><td class="text-end">{{ Money::qty($l->qty_ordered) }}</td><td class="text-end">{{ Money::qty($l->qty_received) }}</td>
            <td class="text-end {{ $l->outstanding() > 0 ? 'text-warning' : 'text-soft' }}">{{ Money::qty($l->outstanding()) }}</td><td class="text-end">{{ $m($l->unit_cost) }}</td><td class="text-end">{{ $m($l->qty_ordered * $l->unit_cost) }}</td></tr>
    @endforeach</tbody>
    <tfoot><tr><th colspan="5" class="text-end">{{ __('Total') }}</th><th class="text-end">{{ $m($po->total) }}</th></tr></tfoot>
</table></div>@if ($po->notes)<p class="small text-soft mt-2 mb-0" style="white-space:pre-line">{{ $po->notes }}</p>@endif</div></div>
<div class="card"><div class="card-body">
    <h6 class="card-title">{{ __('Deliveries') }}</h6>
    @forelse ($po->receipts as $g)
        <a href="{{ route('ops.grn.show', $g->id) }}" class="d-flex justify-content-between border-bottom py-2 small text-reset"><span>{{ $g->grn_number }} · {{ \App\Support\Prefs::date($g->received_date) }}{{ $g->supplier_invoice_no ? ' · supplier inv. '.$g->supplier_invoice_no : '' }} {{ __('· invoice #') }}{{ $g->transid }}</span><span>{{ $m($g->total) }}</span></a>
    @empty <p class="small text-soft mb-0">{{ __('Nothing received yet.') }}</p> @endforelse
</div></div>
@endsection
