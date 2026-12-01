@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('Production'))
@section('subtitle', __('Turn materials into finished products; materials are consumed at cost and the output is stocked at total cost.'))
@section('actions')
<div class="d-flex gap-2"><a href="{{ route('ops.production.recipes') }}" class="btn btn-light btn-sm"><em class="icon ni ni-book"></em><span>{{ __('Recipes') }}</span></a>
    @can('production.manage')<a href="{{ route('ops.production.create') }}" class="btn btn-primary btn-sm"><em class="icon ni ni-plus"></em><span>{{ __('New production run') }}</span></a>@endcan</div>
@endsection
@section('content')
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>{{ __('Run') }}</th><th>{{ __('Date') }}</th><th>{{ __('Product') }}</th><th class="text-end">{{ __('Quantity') }}</th><th class="text-end">{{ __('Unit cost') }}</th><th class="text-end">{{ __('Total cost') }}</th><th>{{ __('By') }}</th><th>{{ __('Status') }}</th></tr></thead>
    <tbody>@forelse ($runs as $r)
        <tr><td><a href="{{ route('ops.production.show', $r->id) }}">{{ $r->productionid }}</a></td><td>{{ \App\Support\Prefs::date($r->created_at) ?? $r->productioncreated_at }}</td><td>{{ $r->product?->name }}</td>
            <td class="text-end">{{ Money::qty($r->qnty) }}</td><td class="text-end">{{ $r->unit_cost ? Money::biz($r->unit_cost, 2) : '—' }}</td><td class="text-end">{{ Money::biz($r->totalprice) }}</td><td>{{ $r->user?->name }}</td>
            <td>@include('operations.partials.status', ['status' => $r->cancelled_at ? 'Cancelled' : 'Closed'])</td></tr>
    @empty <tr><td colspan="8">@include('platform.partials.empty', ['icon' => 'ni-setting', 'title' => __('No production runs yet')])</td></tr> @endforelse</tbody>
</table></div><div class="mt-3">{{ $runs->links() }}</div></div></div>
@endsection
