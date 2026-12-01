@extends('layouts.business')
@section('title', $po ? __('Receive goods · :v1', ['v1' => $po->po_number]) : __('Receive goods'))
@section('subtitle', __('Adds the stock and creates the supplier invoice. Leave a quantity at 0 for items not delivered.'))
@section('content')
<form method="POST" action="{{ route('ops.grn.store') }}" class="card"><div class="card-body">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
    @if ($po)<input type="hidden" name="purchase_order_id" value="{{ $po->id }}"><input type="hidden" name="supplier_id" value="{{ $po->supplier_id }}">@endif
    <div class="row g-3 mb-3">
        <div class="col-md-4"><label class="form-label" for="supplier_id">{{ __('Supplier') }}</label>
            @if ($po)<input class="form-control" value="{{ $po->supplier?->name }}" disabled>
            @else<select id="supplier_id" name="supplier_id" class="form-select" required><option value="">{{ __('Choose supplier') }}</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected((string) old('supplier_id', request('supplier')) === (string) $s->id)>{{ $s->name }}</option>@endforeach</select>@endif</div>
        <div class="col-md-3"><label class="form-label" for="supplier_invoice_no">{{ __('Supplier\'s invoice no.') }}</label><input id="supplier_invoice_no" name="supplier_invoice_no" class="form-control" maxlength="100" value="{{ old('supplier_invoice_no') }}"></div>
        <div class="col-md-2"><label class="form-label" for="received_date">{{ __('Received on') }}</label><input id="received_date" type="date" name="received_date" class="form-control" value="{{ old('received_date', now()->toDateString()) }}"></div>
        <div class="col-md-3"><label class="form-label" for="due_date">{{ __('Payment due') }}</label><input id="due_date" type="date" name="due_date" class="form-control" value="{{ old('due_date') }}"><div class="form-note">{{ __('Blank = supplier terms') }}</div></div>
        <div class="col-md-4"><label class="form-label" for="location_id">{{ __('Into location') }}</label><select id="location_id" name="location_id" class="form-select">@foreach ($locations as $l)<option value="{{ $l->id }}" @selected($po && $po->location_id === $l->id)>{{ $l->name }}</option>@endforeach</select></div>
    </div>
    <div class="table-responsive"><table class="table table-sm" id="grnLines">
        <thead><tr><th>{{ __('Product') }}</th>@if ($po)<th class="text-end">{{ __('Outstanding') }}</th>@endif<th style="width:120px">{{ __('Qty received') }}</th><th style="width:130px">{{ __('Unit cost') }}</th><th style="width:130px">{{ __('Batch no.') }}</th><th style="width:150px">{{ __('Expiry') }}</th>@unless($po)<th></th>@endunless</tr></thead>
        <tbody>
        @if ($po)
            @foreach ($po->lines as $i => $l) @if ($l->outstanding() > 0)
                <tr><td>{{ $l->description }}<input type="hidden" name="lines[{{ $i }}][product_id]" value="{{ $l->product_id }}"><input type="hidden" name="lines[{{ $i }}][purchase_order_line_id]" value="{{ $l->id }}"></td>
                    <td class="text-end">{{ \App\Support\Money::qty($l->outstanding()) }}</td>
                    <td><input type="number" name="lines[{{ $i }}][qty]" class="form-control form-control-sm" min="0" max="{{ $l->outstanding() }}" step="any" value="{{ $l->outstanding() }}" aria-label="{{ __('Quantity received') }}"></td>
                    <td><input type="number" name="lines[{{ $i }}][unit_cost]" class="form-control form-control-sm" min="0" step="any" value="{{ $l->unit_cost }}" required aria-label="{{ __('Unit cost') }}"></td>
                    <td><input name="lines[{{ $i }}][batch_no]" class="form-control form-control-sm" maxlength="80" aria-label="{{ __('Batch') }}"></td>
                    <td><input type="date" name="lines[{{ $i }}][expiry_date]" class="form-control form-control-sm" aria-label="{{ __('Expiry') }}"></td></tr>
            @endif @endforeach
        @endif
        </tbody>
    </table></div>
    @unless ($po)<button type="button" class="btn btn-sm btn-light mb-3" id="grnAdd"><em class="icon ni ni-plus"></em><span>{{ __('Add line') }}</span></button>@endunless
    <div class="row g-3 mb-3">
        <div class="col-md-12"><h6 class="mb-0">{{ __('Pay now') }} <span class="small text-soft fw-normal">{{ __('(optional)') }}</span></h6></div>
        <div class="col-md-3"><input type="number" name="pay_amount" class="form-control" min="0" step="any" placeholder="{{ __('Amount paid') }}" aria-label="{{ __('Amount paid') }}"></div>
        <div class="col-md-3"><select name="pay_method" class="form-select" aria-label="{{ __('Payment method') }}">@foreach ($methods as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
        @include('operations.partials.account-select', ['name' => 'pay_account_id', 'wrapperClass' => 'col-md-6'])
    </div>
    <div class="mb-3"><label class="form-label" for="notes">{{ __('Notes') }}</label><textarea id="notes" name="notes" rows="2" class="form-control" maxlength="1000"></textarea></div>
    <div class="text-end"><button class="btn btn-primary">{{ __('Receive goods') }}</button></div>
</div></form>
@unless ($po)
<template id="grnRow"><tr>
    <td><select class="form-select form-select-sm" data-f="product_id" required><option value="">{{ __('Choose product') }}</option>@foreach ($products as $p)<option value="{{ $p->id }}" data-cost="{{ round(\App\Services\Inventory\StockLedger::averageCost($p), 2) }}">{{ $p->name }}</option>@endforeach</select></td>
    <td><input type="number" class="form-control form-control-sm" data-f="qty" min="0" step="any" required></td>
    <td><input type="number" class="form-control form-control-sm" data-f="unit_cost" min="0" step="any" required></td>
    <td><input class="form-control form-control-sm" data-f="batch_no" maxlength="80"></td><td><input type="date" class="form-control form-control-sm" data-f="expiry_date"></td>
    <td><button type="button" class="btn btn-sm btn-icon btn-light" data-del aria-label="{{ __('Remove') }}"><em class="icon ni ni-cross"></em></button></td>
</tr></template>
@endunless
@endsection
@unless ($po)
@push('scripts')
<script>
(function () {
    var tbody = document.querySelector('#grnLines tbody'), tpl = document.getElementById('grnRow'), n = 0;
    function add() {
        var row = tpl.content.firstElementChild.cloneNode(true), i = n++;
        row.querySelectorAll('[data-f]').forEach(function (el) { el.name = 'lines[' + i + '][' + el.dataset.f + ']'; });
        row.querySelector('[data-f=product_id]').onchange = function () { var c = this.selectedOptions[0].dataset.cost, u = row.querySelector('[data-f=unit_cost]'); if (c && !u.value) u.value = c; };
        row.querySelector('[data-del]').onclick = function () { if (tbody.children.length > 1) row.remove(); };
        tbody.appendChild(row);
    }
    document.getElementById('grnAdd').onclick = add; add();
})();
</script>
@endpush
@endunless
