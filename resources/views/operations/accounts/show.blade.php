@extends('layouts.business')
@php use App\Support\Money; $cats = ['deposit' => 'Deposit', 'withdrawal' => 'Withdrawal', 'capital' => 'Owner capital', 'drawings' => 'Owner drawings', 'bank_charges' => 'Bank charges', 'interest' => 'Interest', 'loan' => 'Loan', 'other' => 'Other']; @endphp
@section('title', $account->accname)
@section('subtitle', __(':v1 · :v2 · balance :v3', ['v1' => $account->bank, 'v2' => $account->accno, 'v3' => Money::biz($account->balance)]))
@section('content')
<div class="row g-gs">
    <div class="col-xl-8"><div class="card"><div class="card-body">
        <form class="d-flex gap-2 mb-3 flex-wrap" method="GET"><input type="date" name="from" value="{{ request('from') }}" class="form-control" style="max-width:170px" aria-label="{{ __('From') }}"><input type="date" name="to" value="{{ request('to') }}" class="form-control" style="max-width:170px" aria-label="{{ __('To') }}"><button class="btn btn-light">{{ __('Filter') }}</button></form>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Details') }}</th><th class="text-end">{{ __('In') }}</th><th class="text-end">{{ __('Out') }}</th><th class="text-end">{{ __('Balance') }}</th><th></th></tr></thead>
            <tbody>@forelse ($rows as $r)
                @php $in = in_array($r->type, ['Deposite', 'Deposit'], true); @endphp
                <tr class="{{ $r->status === 'Reversed' ? 'text-soft text-decoration-line-through' : '' }}"><td class="text-nowrap">{{ $r->transdate }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $r->category ?? ($in ? 'deposit' : 'withdrawal'))) }}<div class="small text-soft">{{ $r->remarks }}{{ $r->reconciliation_id ? ' · reconciled' : '' }}</div></td>
                    <td class="text-end text-success">{{ $in ? Money::biz($r->amount) : '' }}</td><td class="text-end text-danger">{{ $in ? '' : Money::biz($r->amount) }}</td>
                    <td class="text-end">{{ $r->balance_after !== null ? Money::biz($r->balance_after) : '' }}</td>
                    <td>@if ($r->status !== 'Reversed' && ! $r->reconciliation_id && (! $r->reference_type || $r->reference_type === 'opening')) @can('banking.delete')<form method="POST" action="{{ route('ops.accounts.reverse', $r->id) }}" data-confirm="{{ __('Reverse this entry?:v1', ['v1' => $r->transfer_group ? ' Both sides of the transfer are reversed.' : '']) }}">@csrf<button class="btn btn-link btn-sm p-0 text-danger">{{ __('Reverse') }}</button></form>@endcan @endif</td></tr>
            @empty<tr><td colspan="6" class="text-center text-soft py-3">{{ __('No entries.') }}</td></tr>@endforelse</tbody>
        </table></div><div class="mt-3">{{ $rows->links() }}</div>
    </div></div></div>
    <div class="col-xl-4">
        @can('banking.create')
        <div class="card mb-3"><div class="card-body"><h6 class="card-title">{{ __('Cash in / cash out') }}</h6>
            <form method="POST" action="{{ route('ops.accounts.movement', $account->id) }}">@csrf
                <div class="row g-2 mb-2"><div class="col-6"><select name="direction" class="form-select" aria-label="{{ __('Direction') }}"><option value="in">{{ __('Money in') }}</option><option value="out">{{ __('Money out') }}</option></select></div>
                    <div class="col-6"><input name="amount" type="number" step="any" min="0" class="form-control" placeholder="{{ __('Amount') }}" required aria-label="{{ __('Amount') }}"></div></div>
                <div class="row g-2 mb-2"><div class="col-6"><select name="category" class="form-select" aria-label="{{ __('Category') }}">@foreach ($cats as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                    <div class="col-6"><input name="date" type="date" class="form-control" value="{{ now()->toDateString() }}" aria-label="{{ __('Date') }}"></div></div>
                <div class="mb-3"><input name="remarks" class="form-control" placeholder="{{ __('Note') }}" maxlength="500" aria-label="{{ __('Note') }}"></div>
                <button class="btn btn-primary w-100">{{ __('Record') }}</button>
            </form></div></div>
        @endcan
        @can('banking.reconcile')
        <div class="card mb-3"><div class="card-body"><h6 class="card-title">{{ __('Reconcile with statement') }}</h6>
            <form method="POST" action="{{ route('ops.accounts.reconcile', $account->id) }}">@csrf
                <div class="row g-2 mb-2"><div class="col-6"><input name="statement_date" type="date" class="form-control" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" aria-label="{{ __('Statement date') }}"></div>
                    <div class="col-6"><input name="statement_balance" type="number" step="any" class="form-control" placeholder="{{ __('Statement balance') }}" required aria-label="{{ __('Statement balance') }}"></div></div>
                <div class="mb-3"><input name="notes" class="form-control" placeholder="{{ __('Notes') }}" maxlength="500" aria-label="{{ __('Notes') }}"></div>
                <button class="btn btn-light w-100">{{ __('Reconcile') }}</button>
            </form>
            <div class="form-note mt-2">{{ __('Entries up to the statement date are locked once reconciled.') }}</div></div></div>
        @endcan
        <div class="card"><div class="card-body"><h6 class="card-title">{{ __('Reconciliations') }}</h6>
            @forelse ($reconciliations as $rc)<div class="d-flex justify-content-between border-bottom py-1 small"><span>{{ \App\Support\Prefs::date($rc->statement_date) }} · {{ $rc->user?->name }}</span><span>{{ $rc->difference ? Money::biz($rc->difference) : '' }} @include('operations.partials.status', ['status' => $rc->status])</span></div>
            @empty<p class="small text-soft mb-0">{{ __('Not reconciled yet.') }}</p>@endforelse
        </div></div>
    </div>
</div>
@endsection
