@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('Production :v1', ['v1' => $run->productionid]))
@section('subtitle')
    {{ Money::qty($run->qnty) }} × {{ $run->product?->name }} · {{ $run->user?->name }} · @include('operations.partials.status', ['status' => $run->cancelled_at ? 'Cancelled' : 'Closed'])
@endsection
@section('actions')
@if (! $run->cancelled_at) @can('production.manage')<form method="POST" action="{{ route('ops.production.cancel', $run->id) }}" data-confirm="{{ __('Cancel this production run? Materials go back into stock and the output is removed.') }}" data-confirm-reason="{{ __('Reason') }}">@csrf<button class="btn btn-sm btn-outline-danger">{{ __('Cancel run') }}</button></form>@endcan @endif
@endsection
@section('content')
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>{{ __('Material') }}</th><th class="text-end">{{ __('Quantity used') }}</th><th class="text-end">{{ __('Unit cost') }}</th><th class="text-end">{{ __('Cost') }}</th></tr></thead>
    <tbody>@foreach ($materials as $mt)<tr><td>{{ $mt->name }}</td><td class="text-end">{{ Money::qty($mt->qnty) }}</td><td class="text-end">{{ Money::biz($mt->unit_cost, 2) }}</td><td class="text-end">{{ Money::biz($mt->total_cost) }}</td></tr>@endforeach</tbody>
    <tfoot><tr><td colspan="3" class="text-end">{{ __('Other costs') }}</td><td class="text-end">{{ Money::biz((float) $run->totalprice - $materials->sum('total_cost')) }}</td></tr>
        <tr><th colspan="3" class="text-end">{{ __('Total cost') }}</th><th class="text-end">{{ Money::biz($run->totalprice) }}</th></tr>
        <tr><th colspan="3" class="text-end">{{ __('Cost per unit produced') }}</th><th class="text-end">{{ Money::biz($run->unit_cost, 2) }}</th></tr></tfoot>
</table></div>@if ($run->remarks)<p class="small text-soft mt-2 mb-0">{{ $run->remarks }}</p>@endif</div></div>
@endsection
