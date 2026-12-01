@extends('layouts.business')
@php use App\Support\Money; $m = fn ($v) => Money::biz($v); $balance = (float) $sale->amounttotal - (float) $sale->amountpaid; @endphp
@section('title', ($isReturn ? __('Return') : __('Sale')).' #'.$sale->transid)
@section('subtitle')
    {{ \App\Support\Prefs::datetime($sale->transdate, false) }} · {{ $customer?->name ?? __('Walk-in customer') }} · @include('operations.partials.status', ['status' => $sale->status, 'category' => $sale->category])
@endsection
@section('actions')
<div class="d-flex flex-wrap gap-2">
    <a href="{{ route('ops.sales.receipt', $sale->transid) }}" target="_blank" rel="noopener" class="btn btn-light btn-sm"><em class="icon ni ni-printer"></em><span>{{ __('Receipt') }}</span></a>
    @can('documents.view')
    @php $posted = \App\Support\Operations\DocumentStatus::isPosted($sale->status); $liveDocs = $documents->reject(fn ($d) => $d->isVoid()); @endphp
    @if ($posted || $liveDocs->isNotEmpty())
    <div class="dropdown">
        <button type="button" class="btn btn-light btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><em class="icon ni ni-file-docs"></em><span>{{ __('Documents') }}</span></button>
        <div class="dropdown-menu dropdown-menu-end"><ul class="link-list-opt no-bdr">
            @foreach ($liveDocs as $d)
                <li><a href="{{ route('documents.show', $d->id) }}"><span>{{ \App\Support\DocLabels::get($d->doc_type) }} {{ $d->displayNumber() }}</span></a></li>
            @endforeach
            @if ($posted)
            @can('documents.create')
                @if ($isReturn)
                    @unless ($liveDocs->contains('doc_type', 'credit_note'))
                    <li><form method="POST" action="{{ route('documents.from-sale', $sale->transid) }}">@csrf<button class="dropdown-item"><span>{{ __('Credit note (PDF)') }}</span></button></form></li>
                    @endunless
                @else
                    @unless ($liveDocs->contains('doc_type', 'invoice'))
                    <li><form method="POST" action="{{ route('documents.from-sale', $sale->transid) }}">@csrf<input type="hidden" name="type" value="invoice"><button class="dropdown-item"><span>{{ __('Invoice (A4 PDF)') }}</span></button></form></li>
                    @endunless
                    @unless ($liveDocs->contains('doc_type', 'sales_receipt'))
                    <li><form method="POST" action="{{ route('documents.from-sale', $sale->transid) }}">@csrf<input type="hidden" name="type" value="sales_receipt"><button class="dropdown-item"><span>{{ __('Sales receipt (PDF)') }}</span></button></form></li>
                    @endunless
                    <li><a href="{{ route('documents.create', ['credit_note', 'sale' => $sale->transid]) }}"><span>{{ __('New credit note…') }}</span></a></li>
                    <li><a href="{{ route('documents.create', ['delivery_note', 'sale' => $sale->transid]) }}"><span>{{ __('New delivery note…') }}</span></a></li>
                @endif
            @endcan
            @endif
        </ul></div>
    </div>
    @endif
    @endcan
    @if ($sale->status === 'Pending')
        @can('sales.approve')
            <form method="POST" action="{{ route('ops.sales.approve', $sale->transid) }}" data-confirm="{{ __('Approve this sale and issue the stock?') }}" data-confirm-tone="primary" data-confirm-button="{{ __('Approve') }}">@csrf<button class="btn btn-sm btn-primary">{{ __('Approve') }}</button></form>
            <form method="POST" action="{{ route('ops.sales.reject', $sale->transid) }}" data-confirm="{{ __('Reject this sale? Any payments will be reversed.') }}" data-confirm-reason="{{ __('Reason for rejecting') }}">@csrf<button class="btn btn-sm btn-outline-danger">{{ __('Reject') }}</button></form>
        @endcan
    @elseif (! $isReturn && \App\Support\Operations\DocumentStatus::isPosted($sale->status))
        @can('sales.delete')
            <form method="POST" action="{{ route('ops.sales.cancel', $sale->transid) }}" data-confirm="{{ __('Cancel the whole sale? Stock comes back and payments are reversed (refunded).') }}" data-confirm-reason="{{ __('Reason for cancelling') }}">@csrf<button class="btn btn-sm btn-outline-danger">{{ __('Cancel sale') }}</button></form>
        @endcan
    @endif
</div>
@endsection

@section('content')
<div class="row g-gs">
    <div class="col-xl-8">
        <div class="card mb-4"><div class="card-body">
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>{{ __('Item') }}</th><th class="text-end">{{ __('Qty') }}</th><th class="text-end">{{ __('Price') }}</th><th class="text-end">{{ __('Discount') }}</th><th class="text-end">{{ __('Tax') }}</th><th class="text-end">{{ __('Amount') }}</th>@unless($isReturn)<th class="text-end">{{ __('Returned') }}</th>@endunless</tr></thead>
                <tbody>
                @foreach ($lines as $l)
                    <tr><td>{{ $l->name }}</td><td class="text-end">{{ Money::qty($l->qnty) }}</td><td class="text-end">{{ $m($l->unit_price ?? $l->unit_cost) }}</td>
                        <td class="text-end">{{ $l->discount_amount ? $m($l->discount_amount) : '—' }}</td><td class="text-end">{{ $l->tax_amount ? $m($l->tax_amount) : '—' }}</td>
                        <td class="text-end">{{ $m((float) $l->total_amount + (float) $l->tax_amount) }}</td>@unless($isReturn)<td class="text-end">{{ $l->returned_qty ? Money::qty($l->returned_qty) : '—' }}</td>@endunless</tr>
                @endforeach
                </tbody>
                <tfoot>
                    @if ((float) $sale->discount)<tr><td colspan="5" class="text-end text-soft">{{ __('Discount given') }}</td><td class="text-end">{{ $m($sale->discount) }}</td></tr>@endif
                    @if ((float) $sale->tax)<tr><td colspan="5" class="text-end text-soft">{{ __('Tax') }}</td><td class="text-end">{{ $m($sale->tax) }}</td></tr>@endif
                    <tr><th colspan="5" class="text-end">{{ __('Total') }}</th><th class="text-end">{{ $m($sale->amounttotal) }}</th></tr>
                    <tr><td colspan="5" class="text-end text-soft">{{ $isReturn ? __('Refunded / applied') : __('Paid') }}</td><td class="text-end">{{ $m(abs((float) $sale->amountpaid)) }}</td></tr>
                    <tr><th colspan="5" class="text-end">{{ $isReturn ? __('Customer credit remaining') : __('Balance due') }}</th><th class="text-end {{ abs($balance) > 0.009 ? 'text-danger' : '' }}">{{ $m(abs($balance)) }}</th></tr>
                </tfoot>
            </table></div>
            @if ($sale->remarks)<p class="small text-soft mt-2 mb-0">{{ $sale->remarks }}</p>@endif
            @if ($sale->cancel_reason)<div class="alert alert-danger small mt-2 mb-0">{{ __((string) $sale->status) }} {{ __('by user #') }}{{ $sale->cancelled_by }} {{ __('on') }} {{ $sale->cancelled_at }}: {{ $sale->cancel_reason }}</div>@endif
        </div></div>

        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">{{ __('Payments') }}</h6>
            @forelse ($payments as $p)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                    <span><strong>{{ $p->receipt_no }}</strong> · {{ $methods[$p->method] ?? ucfirst(str_replace('_', ' ', $p->method)) }}{{ $p->account ? ' → '.$p->account->accname : '' }}{{ $p->reference ? ' · '.$p->reference : '' }}
                        <span class="text-soft">· {{ \App\Support\Prefs::datetime($p->paid_at) }} · {{ $p->user?->name }}</span></span>
                    <span class="text-nowrap">{{ $p->direction === 'out' ? '−' : '' }}{{ $m($p->amount) }} @include('operations.partials.status', ['status' => $p->status])
                        @if (isset($receipts[$p->id]))
                            <a href="{{ route('documents.show', $receipts[$p->id]) }}" class="btn btn-link btn-sm p-0 ms-2">{{ __('Receipt') }}</a>
                        @elseif ($p->status === 'active' && $p->direction === 'in' && $p->method !== 'credit_note')
                            @can('documents.create')<form method="POST" action="{{ route('documents.from-payment', $p->id) }}" class="d-inline">@csrf<button class="btn btn-link btn-sm p-0 ms-2">{{ __('Receipt') }}</button></form>@endcan
                        @endif
                        @if ($p->status === 'active')
                            @can('invoices.manage')
                            <form method="POST" action="{{ route('ops.payments.reverse', $p->id) }}" class="d-inline" data-confirm="{{ __('Reverse payment :v1?', ['v1' => $p->receipt_no]) }}" data-confirm-reason="{{ __('Reason') }}">@csrf<button class="btn btn-link btn-sm p-0 ms-2 text-danger">{{ __('Reverse') }}</button></form>
                            @endcan
                        @endif
                    </span>
                </div>
            @empty
                <p class="small text-soft mb-0">{{ (float) $sale->amountpaid ? __('Paid at the time of sale (recorded before payment tracking).') : __('No payments recorded.') }}</p>
            @endforelse
        </div></div>

        @if ($related->isNotEmpty())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">{{ __('Related documents') }}</h6>
            @foreach ($related as $r)
                <a href="{{ route('ops.sales.show', $r->transid) }}" class="d-flex justify-content-between border-bottom py-2 small text-reset">
                    <span>#{{ $r->transid }} · {{ $r->category === 'Return' ? __('Return') : ($r->source === 'exchange' ? __('Exchange sale') : __('Sale')) }} · {{ \App\Support\Prefs::date($r->transdate) }}</span>
                    <span>{{ $m($r->amounttotal) }} @include('operations.partials.status', ['status' => $r->status])</span>
                </a>
            @endforeach
        </div></div>
        @endif
    </div>

    <div class="col-xl-4">
        @if (! $isReturn && $balance > 0.009 && in_array($sale->status, ['Closed', 'Open', 'Pending'], true))
            @can('receivables.manage')
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">{{ __('Receive payment') }}</h6>
                <form method="POST" action="{{ route('ops.sales.payment', $sale->transid) }}">
                    @csrf
                    <div class="mb-2"><label class="form-label small" for="pay_amount">{{ __('Amount') }}</label><input id="pay_amount" name="amount" type="number" step="any" min="0" max="{{ $balance }}" value="{{ round($balance, 2) }}" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label small" for="pay_method">{{ __('Method') }}</label><select id="pay_method" name="method" class="form-select">@foreach ($methods as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                    <div class="row g-0 mb-2">@include('operations.partials.account-select', ['label' => __('Into account'), 'wrapperClass' => 'col-12'])</div>
                    <div class="mb-3"><input name="reference" class="form-control form-control-sm" placeholder="{{ __('Reference (optional)') }}" maxlength="100"></div>
                    <button class="btn btn-primary w-100">{{ __('Record payment') }}</button>
                </form>
            </div></div>
            @endcan
        @endif

        @if (! $isReturn && \App\Support\Operations\DocumentStatus::isPosted($sale->status) && $lines->contains(fn ($l) => (float) $l->qnty > (float) $l->returned_qty))
            @can('sales.refund')
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">{{ __('Return / exchange') }}</h6>
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabReturn" type="button">{{ __('Return') }}</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabExchange" type="button">{{ __('Exchange') }}</button></li>
                </ul>
                <div class="tab-content">
                    <form method="POST" action="{{ route('ops.sales.return', $sale->transid) }}" class="tab-pane fade show active" id="tabReturn" data-confirm="{{ __('Record this return?') }}" data-confirm-tone="primary">
                        @csrf
                        @foreach ($lines as $l) @if ((float) $l->qnty > (float) $l->returned_qty)
                            <div class="d-flex align-items-center gap-2 mb-2 small"><span class="flex-grow-1">{{ $l->name }} <span class="text-soft">{{ __('(max') }} {{ Money::qty((float) $l->qnty - (float) $l->returned_qty) }})</span></span>
                                <input type="number" name="qty[{{ $l->id }}]" class="form-control form-control-sm" style="width:90px" min="0" max="{{ (float) $l->qnty - (float) $l->returned_qty }}" step="any" value="0" aria-label="{{ __('Quantity to return') }}"></div>
                        @endif @endforeach
                        <div class="mb-2"><input name="reason" class="form-control form-control-sm" placeholder="{{ __('Reason (required)') }}" required maxlength="500"></div>
                        <div class="mb-2">
                            <div class="form-check"><input class="form-check-input" type="radio" name="settlement" value="refund" id="setRefund" checked><label class="form-check-label small" for="setRefund">{{ __('Refund the customer') }}</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="settlement" value="credit" id="setCredit"><label class="form-check-label small" for="setCredit">{{ __('Keep as customer credit') }}</label></div>
                        </div>
                        <div class="row g-2 mb-2"><div class="col-12"><label class="form-label" for="refund_method">{{ __('Refund method') }}</label><select name="refund_method" id="refund_method" class="form-select form-select-sm" aria-label="{{ __('Refund method') }}">@foreach ($methods as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                            @include('operations.partials.account-select', ['name' => 'refund_account_id', 'label' => __('From account'), 'wrapperClass' => 'col-12'])</div>
                        <div class="form-check mb-3"><input type="hidden" name="restock" value="0"><input class="form-check-input" type="checkbox" name="restock" value="1" id="restock" checked><label class="form-check-label small" for="restock">{{ __('Put items back into stock (untick if damaged)') }}</label></div>
                        <button class="btn btn-outline-primary w-100">{{ __('Record return') }}</button>
                    </form>
                    <form method="POST" action="{{ route('ops.sales.exchange', $sale->transid) }}" class="tab-pane fade" id="tabExchange" data-confirm="{{ __('Process this exchange?') }}" data-confirm-tone="primary">
                        @csrf
                        <p class="small text-soft">{{ __('Items coming back:') }}</p>
                        @foreach ($lines as $l) @if ((float) $l->qnty > (float) $l->returned_qty)
                            <div class="d-flex align-items-center gap-2 mb-2 small"><span class="flex-grow-1">{{ $l->name }}</span>
                                <input type="number" name="qty[{{ $l->id }}]" class="form-control form-control-sm" style="width:90px" min="0" max="{{ (float) $l->qnty - (float) $l->returned_qty }}" step="any" value="0" aria-label="{{ __('Quantity returned') }}"></div>
                        @endif @endforeach
                        <p class="small text-soft mt-3">{{ __('New item:') }}</p>
                        <div class="row g-2 mb-2">
                            <div class="col-12"><select name="items[0][product_id]" class="form-select form-select-sm" required aria-label="{{ __('New product') }}" onchange="var o=this.selectedOptions[0]; this.form.querySelector('[name=&quot;items[0][unit_price]&quot;]').value=o.dataset.price||0;">
                                <option value="">{{ __('Choose product') }}</option>@foreach ($products as $p)<option value="{{ $p->id }}" data-price="{{ $p->selling_price ?? $p->unitprice }}">{{ $p->name }}{{ $p->cat !== 'Service' ? ' ('.Money::qty($p->qnty).')' : '' }}</option>@endforeach</select></div>
                            <div class="col-6"><input type="number" name="items[0][qty]" class="form-control form-control-sm" min="0.001" step="any" value="1" aria-label="{{ __('Quantity') }}"></div>
                            <div class="col-6"><input type="number" name="items[0][unit_price]" class="form-control form-control-sm" min="0" step="any" placeholder="{{ __('Price') }}" aria-label="{{ __('Price') }}"></div>
                        </div>
                        <div class="row g-2 mb-2"><div class="col-6"><select name="pay_method" class="form-select form-select-sm" aria-label="{{ __('Top-up method') }}">@foreach ($methods as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                            <div class="col-6"><input type="number" name="pay_amount" class="form-control form-control-sm" min="0" step="any" placeholder="{{ __('Top-up paid') }}" aria-label="{{ __('Top-up amount') }}"></div></div>
                        <div class="mb-3"><input name="reason" class="form-control form-control-sm" placeholder="{{ __('Reason (required)') }}" required maxlength="500"></div>
                        <button class="btn btn-outline-primary w-100">{{ __('Exchange') }}</button>
                    </form>
                </div>
            </div></div>
            @endcan
        @endif

        @if ($audit->isNotEmpty())
        <div class="card"><div class="card-body">
            <h6 class="card-title">{{ __('History') }}</h6>
            @foreach ($audit as $a)<div class="small border-bottom py-1"><span class="text-soft">{{ $a->created_at }}</span> · {{ str_replace(['.', '_'], ' ', $a->event) }}</div>@endforeach
        </div></div>
        @endif
    </div>
</div>
@endsection
