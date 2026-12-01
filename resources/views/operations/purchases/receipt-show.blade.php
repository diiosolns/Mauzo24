@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('Goods received :v1', ['v1' => $grn->grn_number]))
@section('subtitle', $grn->supplier?->name.' · '.\App\Support\Prefs::date($grn->received_date).($grn->order ? ' · '.__('order :v1', ['v1' => $grn->order->po_number]) : ''))
@section('actions')@if ($grn->transid)<a href="{{ route('ops.bills.show', $grn->transid) }}" class="btn btn-sm btn-primary">{{ __('Supplier invoice #') }}{{ $grn->transid }}</a>@endif @endsection
@section('content')
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>{{ __('Product') }}</th><th class="text-end">{{ __('Qty') }}</th><th class="text-end">{{ __('Unit cost') }}</th><th>{{ __('Batch') }}</th><th>{{ __('Expiry') }}</th><th class="text-end">{{ __('Amount') }}</th></tr></thead>
    <tbody>@foreach ($grn->lines as $l)<tr><td>{{ $l->product?->name }}</td><td class="text-end">{{ Money::qty($l->qty) }}</td><td class="text-end">{{ Money::biz($l->unit_cost) }}</td>
        <td>{{ $l->batch_no ?? '—' }}</td><td>{{ \App\Support\Prefs::date($l->expiry_date) ?? '—' }}</td><td class="text-end">{{ Money::biz($l->qty * $l->unit_cost) }}</td></tr>@endforeach</tbody>
    <tfoot><tr><th colspan="5" class="text-end">{{ __('Total') }}</th><th class="text-end">{{ Money::biz($grn->total) }}</th></tr></tfoot>
</table></div>@if ($grn->notes)<p class="small text-soft mt-2 mb-0">{{ $grn->notes }}</p>@endif</div></div>
@endsection
