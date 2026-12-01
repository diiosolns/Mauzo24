@extends('layouts.business')
@php use App\Support\Money; use App\Support\Legacy\LegacyMoney; @endphp
@section('title', __('Electricity'))
@section('subtitle', __('Prepaid meters (LUKU): token purchases are recorded as expenses and tracked per meter.'))
@section('content')
<div class="card mb-3"><div class="card-body">
    <form class="d-flex gap-2 flex-wrap mb-3" method="GET"><input type="date" name="from" value="{{ $from }}" class="form-control" style="max-width:170px" aria-label="{{ __('From') }}"><input type="date" name="to" value="{{ $to }}" class="form-control" style="max-width:170px" aria-label="{{ __('To') }}"><button class="btn btn-light">{{ __('Show') }}</button></form>
    <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>{{ __('Meter') }}</th><th class="text-end">{{ __('Purchases') }}</th><th class="text-end">{{ __('Units bought') }}</th><th class="text-end">{{ __('Amount') }}</th><th class="text-end">{{ __('Cost per unit') }}</th><th class="text-end">{{ __('Units to date') }}</th></tr></thead>
        <tbody>@forelse ($summary as $s)<tr><td>{{ $s['meter']->meter_name }} <span class="small text-soft">{{ $s['meter']->meter_no }} · {{ $s['meter']->phase }}</span></td><td class="text-end">{{ $s['purchases'] }}</td>
            <td class="text-end">{{ Money::qty($s['units']) }}</td><td class="text-end">{{ Money::biz($s['amount']) }}</td><td class="text-end">{{ $s['cost_per_unit'] !== null ? Money::biz($s['cost_per_unit'], 2) : '—' }}</td><td class="text-end">{{ Money::qty(LegacyMoney::parse($s['meter']->accumulative_units)) }}</td></tr>
        @empty<tr><td colspan="6" class="text-center text-soft py-3">{{ __('No meters yet.') }}</td></tr>@endforelse</tbody>
    </table></div>
</div></div>
<div class="row g-gs">
    <div class="col-lg-8"><div class="card"><div class="card-body"><h6 class="card-title">{{ __('Token purchases') }}</h6><div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Meter') }}</th><th>{{ __('Token') }}</th><th class="text-end">{{ __('Units') }}</th><th class="text-end">{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        <tbody>@forelse ($purchases as $p)<tr><td>{{ \App\Support\Prefs::date($p->purchased_at) ?? \App\Support\Prefs::date($p->created_at) }}</td><td>{{ $p->meter_no }}</td><td class="small">{{ $p->token ?? '—' }}</td>
            <td class="text-end">{{ Money::qty(LegacyMoney::parse($p->unit)) }}</td><td class="text-end">{{ Money::biz(LegacyMoney::parse($p->amount)) }}</td><td>@include('operations.partials.status', ['status' => $p->status])</td>
            <td>@if ($p->status !== 'Reversed') @can('expenses.delete')<form method="POST" action="{{ route('ops.electricity.tokens.reverse', $p->id) }}" data-confirm="{{ __('Reverse this token purchase and its expense?') }}" data-confirm-reason="{{ __('Reason') }}">@csrf<button class="btn btn-link btn-sm p-0 text-danger">{{ __('Reverse') }}</button></form>@endcan @endif</td></tr>
        @empty<tr><td colspan="7" class="text-center text-soft py-3">{{ __('No purchases yet.') }}</td></tr>@endforelse</tbody>
    </table></div></div></div></div>
    @can('expenses.create')
    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-body"><h6 class="card-title">{{ __('Record a token purchase') }}</h6>
            <form method="POST" action="{{ route('ops.electricity.tokens.store') }}">@csrf
                <div class="mb-2"><select name="electricity_id" class="form-select" required aria-label="{{ __('Meter') }}"><option value="">{{ __('Choose meter') }}</option>@foreach ($meters->where('status', 'Active') as $mtr)<option value="{{ $mtr->id }}">{{ $mtr->meter_name }} · {{ $mtr->meter_no }}</option>@endforeach</select></div>
                <div class="row g-2 mb-2"><div class="col-6"><input name="amount" type="number" step="any" min="0" class="form-control" placeholder="{{ __('Amount paid') }}" required aria-label="{{ __('Amount') }}"></div><div class="col-6"><input name="units" type="number" step="any" min="0" class="form-control" placeholder="{{ __('Units (kWh)') }}" required aria-label="{{ __('Units') }}"></div></div>
                <div class="row g-2 mb-2"><div class="col-6"><input name="token" class="form-control" placeholder="{{ __('Token number') }}" maxlength="60" aria-label="{{ __('Token') }}"></div><div class="col-6"><input name="purchased_at" type="date" class="form-control" value="{{ now()->toDateString() }}" aria-label="{{ __('Date') }}"></div></div>
                <div class="row g-0 mb-3">@include('operations.partials.account-select', ['wrapperClass' => 'col-12', 'accounts' => $accounts])</div>
                <button class="btn btn-primary w-100">{{ __('Save') }}</button>
            </form></div></div>
        <div class="card"><div class="card-body"><h6 class="card-title">{{ __('Add meter') }}</h6>
            <form method="POST" action="{{ route('ops.electricity.meters.store') }}">@csrf
                <div class="mb-2"><input name="meter_name" class="form-control" placeholder="{{ __('Name (e.g. Shop)') }}" required maxlength="200" aria-label="{{ __('Meter name') }}"></div>
                <div class="mb-2"><input name="meter_no" class="form-control" placeholder="{{ __('Meter number') }}" required maxlength="100" aria-label="{{ __('Meter number') }}"></div>
                <div class="mb-3"><select name="phase" class="form-select" aria-label="{{ __('Phase') }}"><option>{{ __('Single Phase') }}</option><option>{{ __('Three Phase') }}</option></select></div>
                <button class="btn btn-light w-100">{{ __('Add meter') }}</button>
            </form></div></div>
    </div>
    @endcan
</div>
@endsection
