@extends('layouts.business')
@php use App\Support\Money; $catNames = $categories->pluck('keyword', 'id'); @endphp
@section('title', __('Other income'))
@section('subtitle', __('Money earned outside sales: rent received, interest, commissions, grants…'))
@section('content')
<div class="row g-gs">
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3 align-items-end">
            <form class="d-flex gap-2 flex-wrap" method="GET">
                <input type="date" name="from" value="{{ $from }}" class="form-control" aria-label="{{ __('From') }}"><input type="date" name="to" value="{{ $to }}" class="form-control" aria-label="{{ __('To') }}">
                <select name="category" class="form-select" aria-label="{{ __('Category') }}"><option value="">{{ __('All categories') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) request('category') === (string) $c->id)>{{ $c->keyword }}</option>@endforeach</select>
                <button class="btn btn-light">{{ __('Show') }}</button></form>
            <div class="ms-auto text-end"><div class="small text-soft text-uppercase">{{ __('Total') }}</div><div class="h4 mb-0">{{ Money::biz($total) }}</div></div>
        </div></div>
        @if ($byCategory->isNotEmpty())<div class="d-flex flex-wrap gap-2 mb-3">@foreach ($byCategory as $cat => $sum)<span class="badge text-bg-light">{{ $catNames[$cat] ?? __('Uncategorised') }} · {{ Money::biz($sum) }}</span>@endforeach</div>@endif
        <div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Date') }}</th><th>{{ __('Description') }}</th><th>{{ __('Category') }}</th><th>{{ __('Account') }}</th><th class="text-end">{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>@forelse ($entries as $e)
                <tr><td>{{ $e->income_number }}</td><td>{{ \App\Support\Prefs::date($e->received_date) }}</td><td>{{ $e->description }}<div class="small text-soft">{{ $e->reference }}</div></td><td>{{ $e->category?->keyword ?? '—' }}</td>
                    <td class="small">{{ $e->account?->accname ?? '—' }}</td><td class="text-end">{{ Money::biz($e->amount) }}</td><td>@include('operations.partials.status', ['status' => $e->status])</td>
                    <td>@if ($e->status === 'active') @can('income.reverse')<form method="POST" action="{{ route('ops.income.reverse', $e->id) }}" data-confirm="{{ __('Reverse :v1?', ['v1' => $e->income_number]) }}" data-confirm-reason="{{ __('Reason') }}">@csrf<button class="btn btn-link btn-sm p-0 text-danger">{{ __('Reverse') }}</button></form>@endcan @endif</td></tr>
            @empty<tr><td colspan="8">@include('platform.partials.empty', ['icon' => 'ni-coins', 'title' => __('No other income in this period')])</td></tr>@endforelse</tbody>
        </table></div><div class="mt-3">{{ $entries->links() }}</div></div></div>
    </div>
    @can('income.create')
    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-body"><h6 class="card-title">{{ __('Record income') }}</h6>
            <form method="POST" action="{{ route('ops.income.store') }}">@csrf
                <div class="mb-2"><input name="description" class="form-control" placeholder="{{ __('Description') }}" required maxlength="255" aria-label="{{ __('Description') }}"></div>
                <div class="row g-2 mb-2"><div class="col-6"><input name="amount" type="number" step="any" min="0" class="form-control" placeholder="{{ __('Amount') }}" required aria-label="{{ __('Amount') }}"></div><div class="col-6"><input name="received_date" type="date" class="form-control" value="{{ now()->toDateString() }}" aria-label="{{ __('Date') }}"></div></div>
                <div class="mb-2"><select name="category_id" class="form-select" aria-label="{{ __('Category') }}"><option value="">{{ __('Category') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->keyword }}</option>@endforeach</select></div>
                <div class="mb-2"><select name="customer_id" class="form-select" aria-label="{{ __('Received from') }}"><option value="">{{ __('Received from (optional)') }}</option>@foreach ($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                <div class="row g-0 mb-2">@include('operations.partials.account-select', ['label' => __('Received into'), 'wrapperClass' => 'col-12', 'accounts' => $accounts])</div>
                <div class="mb-3"><input name="reference" class="form-control form-control-sm" placeholder="{{ __('Reference (optional)') }}" maxlength="100" aria-label="{{ __('Reference') }}"></div>
                <button class="btn btn-primary w-100">{{ __('Save') }}</button>
            </form></div></div>
        <div class="card"><div class="card-body"><h6 class="card-title">{{ __('Add category') }}</h6>
            <form method="POST" action="{{ route('ops.income.categories.store') }}" class="d-flex gap-2">@csrf<input name="keyword" class="form-control" placeholder="{{ __('e.g. Rent received') }}" required maxlength="200" aria-label="{{ __('Category name') }}"><button class="btn btn-light">{{ __('Add') }}</button></form></div></div>
    </div>
    @endcan
</div>
@endsection
