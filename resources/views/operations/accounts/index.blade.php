@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('Cash & bank accounts'))
@section('subtitle', __('Cash tills, bank accounts and mobile-money wallets. Business money only — Mauzo24 subscription payments are separate.'))
@section('actions')
<div class="d-flex gap-2 flex-wrap">
    <a href="{{ route('ops.accounts.cashflow') }}" class="btn btn-light btn-sm"><em class="icon ni ni-bar-chart"></em><span>{{ __('Cash flow') }}</span></a>
    @can('banking.transfer')@if ($accounts->count() > 1)<button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#trf"><em class="icon ni ni-swap"></em><span>{{ __('Transfer') }}</span></button>@endif @endcan
    @can('banking.accounts.manage')<button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#open"><em class="icon ni ni-plus"></em><span>{{ __('Open account') }}</span></button>@endcan
</div>
@endsection
@section('content')
<div class="row g-3 mb-3">
    @foreach ($kinds as $k => $label)<div class="col-sm-4"><div class="card"><div class="card-body"><div class="small text-soft text-uppercase">{{ $label }}</div><div class="h5 mb-0">{{ Money::biz($totals[$k] ?? 0) }}</div></div></div></div>@endforeach
</div>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>{{ __('Account') }}</th><th>{{ __('Type') }}</th><th>{{ __('Number') }}</th><th class="text-end">{{ __('Balance') }}</th><th></th></tr></thead>
    <tbody>@forelse ($accounts as $a)
        <tr><td>{{ $a->accname }}<div class="small text-soft">{{ $a->bank }}</div></td><td>{{ $kinds[$a->kind ?? 'bank'] ?? $a->acctype }}</td><td>{{ $a->accno }}</td>
            <td class="text-end fw-medium">{{ Money::biz($a->balance) }}</td><td class="text-end"><a href="{{ route('ops.accounts.show', $a->id) }}" class="btn btn-sm btn-light">{{ __('Ledger') }}</a></td></tr>
    @empty<tr><td colspan="5">@include('platform.partials.empty', ['icon' => 'ni-wallet', 'title' => __('No accounts yet'), 'text' => __('Open a cash till, bank account or mobile-money wallet to track where money is.')])</td></tr>@endforelse</tbody>
</table></div></div></div>
@can('banking.accounts.manage')
<div class="modal fade" id="open" tabindex="-1" aria-labelledby="openTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('ops.accounts.store') }}" class="modal-content">@csrf
    <div class="modal-header"><h5 class="modal-title" id="openTitle">{{ __('Open an account') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button></div>
    <div class="modal-body"><div class="row g-2">
        <div class="col-6"><label class="form-label small" for="kind">{{ __('Type') }}</label><select id="kind" name="kind" class="form-select">@foreach ($kinds as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        <div class="col-6"><label class="form-label small" for="bank">{{ __('Bank / provider') }}</label><input id="bank" name="bank" class="form-control" required maxlength="100" placeholder="{{ __('CRDB, M-Pesa, Till') }}"></div>
        <div class="col-6"><label class="form-label small" for="accname">{{ __('Account name') }}</label><input id="accname" name="accname" class="form-control" required maxlength="200"></div>
        <div class="col-6"><label class="form-label small" for="accno">{{ __('Number') }}</label><input id="accno" name="accno" class="form-control" required maxlength="100"></div>
        <div class="col-6"><label class="form-label small" for="opening_balance">{{ __('Opening balance') }}</label><input id="opening_balance" name="opening_balance" type="number" step="any" min="0" class="form-control" value="0"></div>
        <div class="col-6"><label class="form-label small" for="opening_date">{{ __('As of') }}</label><input id="opening_date" name="opening_date" type="date" class="form-control" value="{{ now()->toDateString() }}"></div>
    </div></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-primary">{{ __('Open account') }}</button></div>
</form></div></div>
@endcan
@can('banking.transfer')
<div class="modal fade" id="trf" tabindex="-1" aria-labelledby="trfTitle2" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('ops.accounts.transfer') }}" class="modal-content">@csrf
    <div class="modal-header"><h5 class="modal-title" id="trfTitle2">{{ __('Transfer between accounts') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button></div>
    <div class="modal-body"><div class="row g-2">
        <div class="col-6"><label class="form-label small" for="from_account_id">{{ __('From') }}</label><select id="from_account_id" name="from_account_id" class="form-select">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->accname }} ({{ \App\Support\Prefs::number((float) $a->balance) }})</option>@endforeach</select></div>
        <div class="col-6"><label class="form-label small" for="to_account_id">{{ __('To') }}</label><select id="to_account_id" name="to_account_id" class="form-select">@foreach ($accounts as $a)<option value="{{ $a->id }}" @selected($loop->index === 1)>{{ $a->accname }}</option>@endforeach</select></div>
        <div class="col-6"><label class="form-label small" for="tamount">{{ __('Amount') }}</label><input id="tamount" name="amount" type="number" step="any" min="0" class="form-control" required></div>
        <div class="col-6"><label class="form-label small" for="tdate">{{ __('Date') }}</label><input id="tdate" name="date" type="date" class="form-control" value="{{ now()->toDateString() }}"></div>
        <div class="col-12"><input name="remarks" class="form-control" placeholder="{{ __('Note (e.g. banking the day\'s takings)') }}" maxlength="500" aria-label="{{ __('Note') }}"></div>
    </div></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-primary">{{ __('Transfer') }}</button></div>
</form></div></div>
@endcan
@endsection
