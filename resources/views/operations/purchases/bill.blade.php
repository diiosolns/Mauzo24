@extends('layouts.business')
@php use App\Support\Money; $m = fn ($v) => Money::biz($v); $balance = (float) $bill->amounttotal - (float) $bill->amountpaid; @endphp
@section('title', ($isReturn ? 'Debit note' : 'Supplier invoice').' #'.$bill->transid)
@section('subtitle')
    {{ $supplier?->name ?? __('Unknown supplier') }} · {{ \Carbon\Carbon::parse($bill->transdate)->format('d M Y') }}{{ $bill->external_ref ? ' · supplier ref. '.$bill->external_ref : '' }} · @include('operations.partials.status', ['status' => $bill->status, 'category' => $bill->category])
@endsection
@section('actions')
<div class="d-flex gap-2 flex-wrap">
    @if ($grn)<a href="{{ route('ops.grn.show', $grn->id) }}" class="btn btn-sm btn-light">{{ $grn->grn_number }}</a>@endif
    @if (! $isReturn && \App\Support\Operations\DocumentStatus::isPosted($bill->status))
        @can('purchases.delete')<form method="POST" action="{{ route('ops.bills.cancel', $bill->transid) }}" data-confirm="{{ __('Cancel this supplier invoice? Its stock is taken back out.') }}" data-confirm-reason="{{ __('Reason') }}">@csrf<button class="btn btn-sm btn-outline-danger">{{ __('Cancel invoice') }}</button></form>@endcan
    @endif
</div>
@endsection
@section('content')
<div class="row g-gs">
    <div class="col-xl-8">
        <div class="card mb-4"><div class="card-body"><div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>{{ __('Item') }}</th><th class="text-end">{{ __('Qty') }}</th><th class="text-end">{{ __('Unit cost') }}</th><th class="text-end">{{ __('Amount') }}</th>@unless($isReturn)<th class="text-end">{{ __('Returned') }}</th>@endunless</tr></thead>
            <tbody>@foreach ($lines as $l)<tr><td>{{ $l->name }}</td><td class="text-end">{{ Money::qty($l->qnty) }}</td><td class="text-end">{{ $m($l->unit_cost) }}</td><td class="text-end">{{ $m($l->total_amount) }}</td>@unless($isReturn)<td class="text-end">{{ $l->returned_qty ? Money::qty($l->returned_qty) : '—' }}</td>@endunless</tr>@endforeach</tbody>
            <tfoot><tr><th colspan="3" class="text-end">{{ __('Total') }}</th><th class="text-end">{{ $m($bill->amounttotal) }}</th></tr>
                <tr><td colspan="3" class="text-end text-soft">{{ __('Paid') }}</td><td class="text-end">{{ $m($bill->amountpaid) }}</td></tr>
                <tr><th colspan="3" class="text-end">{{ $isReturn ? __('Credit with supplier') : __('Balance due') }}</th><th class="text-end {{ abs($balance) > 0.009 ? 'text-danger' : '' }}">{{ $m(abs($balance)) }}</th></tr></tfoot>
        </table></div>@if ($bill->cancel_reason)<div class="alert alert-danger small mt-2 mb-0">{{ __('Cancelled:') }} {{ $bill->cancel_reason }}</div>@endif</div></div>
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">{{ __('Payments') }}</h6>
            @forelse ($payments as $p)
                <div class="d-flex justify-content-between border-bottom py-2 small"><span><strong>{{ $p->receipt_no }}</strong> · {{ $methods[$p->method] ?? $p->method }}{{ $p->account ? ' ← '.$p->account->accname : '' }}{{ $p->reference ? ' · '.$p->reference : '' }} <span class="text-soft">· {{ optional($p->paid_at)->format('d M Y') }}</span></span>
                    <span>{{ $m($p->amount) }} @include('operations.partials.status', ['status' => $p->status])
                        @if ($p->status === 'active') @can('invoices.manage')<form method="POST" action="{{ route('ops.payments.reverse', $p->id) }}" class="d-inline" data-confirm="{{ __('Reverse this payment?') }}" data-confirm-reason="{{ __('Reason') }}">@csrf<button class="btn btn-link btn-sm p-0 ms-2 text-danger">{{ __('Reverse') }}</button></form>@endcan @endif</span></div>
            @empty <p class="small text-soft mb-0">{{ __('No payments recorded.') }}</p> @endforelse
        </div></div>
        @if ($related->isNotEmpty())<div class="card"><div class="card-body"><h6 class="card-title">{{ __('Related') }}</h6>
            @foreach ($related as $r)<a href="{{ route('ops.bills.show', $r->transid) }}" class="d-flex justify-content-between border-bottom py-1 small text-reset"><span>#{{ $r->transid }} · {{ $r->category === 'Return' ? __('Debit note') : __('Invoice') }}</span><span>{{ $m($r->amounttotal) }}</span></a>@endforeach
        </div></div>@endif
    </div>
    <div class="col-xl-4">
        @if (! $isReturn && $balance > 0.009 && \App\Support\Operations\DocumentStatus::isPosted($bill->status))
            @can('purchases.pay')
            <div class="card mb-4"><div class="card-body"><h6 class="card-title">{{ __('Pay this invoice') }}</h6>
                <form method="POST" action="{{ route('ops.bills.payment', $bill->transid) }}">@csrf
                    <div class="mb-2"><input name="amount" type="number" step="any" min="0" max="{{ $balance }}" value="{{ round($balance, 2) }}" class="form-control" required aria-label="{{ __('Amount') }}"></div>
                    <div class="mb-2"><select name="method" class="form-select" aria-label="{{ __('Method') }}">@foreach ($methods as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                    <div class="row g-0 mb-2">@include('operations.partials.account-select', ['wrapperClass' => 'col-12'])</div>
                    <div class="mb-3"><input name="reference" class="form-control form-control-sm" maxlength="100" placeholder="{{ __('Reference (optional)') }}"></div>
                    <button class="btn btn-primary w-100">{{ __('Record payment') }}</button>
                </form></div></div>
            @endcan
        @endif
        @if (! $isReturn && \App\Support\Operations\DocumentStatus::isPosted($bill->status) && $lines->contains(fn ($l) => (float) $l->qnty > (float) $l->returned_qty))
            @can('purchases.update')
            <div class="card"><div class="card-body"><h6 class="card-title">{{ __('Return to supplier') }}</h6>
                <form method="POST" action="{{ route('ops.bills.return', $bill->transid) }}" data-confirm="{{ __('Return these items to the supplier?') }}" data-confirm-tone="primary">@csrf
                    @foreach ($lines as $l) @if ((float) $l->qnty > (float) $l->returned_qty)
                        <div class="d-flex align-items-center gap-2 mb-2 small"><span class="flex-grow-1">{{ $l->name }}</span><input type="number" name="qty[{{ $l->id }}]" class="form-control form-control-sm" style="width:90px" min="0" max="{{ (float) $l->qnty - (float) $l->returned_qty }}" step="any" value="0" aria-label="{{ __('Quantity') }}"></div>
                    @endif @endforeach
                    <div class="mb-2"><input name="reason" class="form-control form-control-sm" placeholder="{{ __('Reason (required)') }}" required maxlength="500"></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="settlement" value="credit" id="sc" checked><label class="form-check-label small" for="sc">{{ __('Deduct from what we owe') }}</label></div>
                    <div class="form-check mb-2"><input class="form-check-input" type="radio" name="settlement" value="refund" id="sr"><label class="form-check-label small" for="sr">{{ __('Supplier refunds us') }}</label></div>
                    <div class="row g-2 mb-3"><div class="col-12"><select name="refund_method" class="form-select form-select-sm" aria-label="{{ __('Refund method') }}">@foreach ($methods as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                        @include('operations.partials.account-select', ['name' => 'refund_account_id', 'label' => 'Into account', 'wrapperClass' => 'col-12'])</div>
                    <button class="btn btn-outline-primary w-100">{{ __('Record return') }}</button>
                </form></div></div>
            @endcan
        @endif
    </div>
</div>
@endsection
