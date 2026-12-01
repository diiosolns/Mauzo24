@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('Suppliers'))
@section('subtitle', __('Supplier profiles, purchases and what you owe them.'))
@section('actions')
<div class="d-flex gap-2"><a href="{{ route('ops.payables.index') }}" class="btn btn-light btn-sm">{{ __('Payables') }}</a>
    @can('suppliers.manage')<a href="{{ route('customer.add') }}" class="btn btn-primary btn-sm"><em class="icon ni ni-plus"></em><span>{{ __('Add supplier') }}</span></a>@endcan</div>
@endsection
@section('content')
<div class="card"><div class="card-body">
    <form class="d-flex gap-2 mb-3" method="GET"><input name="q" value="{{ request('q') }}" class="form-control" style="max-width:260px" placeholder="{{ __('Search supplier') }}" aria-label="{{ __('Search') }}"><button class="btn btn-light">{{ __('Search') }}</button></form>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Supplier') }}</th><th>{{ __('Contact') }}</th><th class="text-end">{{ __('Purchased') }}</th><th class="text-end">{{ __('Overdue') }}</th><th class="text-end">{{ __('You owe') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr><td>{{ $r['supplier']->name }}<div class="small text-soft">{{ $r['supplier']->tin ? 'TIN '.$r['supplier']->tin : '' }}</div></td>
                <td class="small">{{ $r['supplier']->contact_person }}{{ $r['supplier']->phone ? ' · '.$r['supplier']->phone : '' }}</td>
                <td class="text-end">{{ Money::biz($r['purchased']) }}</td><td class="text-end {{ $r['overdue'] > 0 ? 'text-danger' : 'text-soft' }}">{{ Money::biz($r['overdue']) }}</td>
                <td class="text-end fw-medium">{{ Money::biz($r['balance']) }}</td><td class="text-end"><a class="btn btn-sm btn-light" href="{{ route('ops.suppliers.show', $r['supplier']->id) }}">{{ __('Open') }}</a></td></tr>
        @empty
            <tr><td colspan="6">@include('platform.partials.empty', ['icon' => 'ni-truck', 'title' => __('No suppliers yet'), 'text' => __('Add suppliers from Customers & suppliers.')])</td></tr>
        @endforelse
        </tbody></table></div>
</div></div>
@endsection
