@extends('layouts.business')
@section('title', __('New purchase order'))
@section('content')
<form method="POST" action="{{ route('ops.po.store') }}" class="card"><div class="card-body">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
    <div class="row g-3 mb-3">
        <div class="col-md-4"><label class="form-label" for="supplier_id">{{ __('Supplier') }}</label><select id="supplier_id" name="supplier_id" class="form-select" required data-searchable>
            <option value="">{{ __('Choose supplier') }}</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected((string) old('supplier_id', $selectedSupplier) === (string) $s->id)>{{ $s->name }}</option>@endforeach</select>
            @if ($suppliers->isEmpty())<div class="form-note">{{ __('Add a supplier first under Customers') }} &amp; {{ __('suppliers.') }}</div>@endif</div>
        <div class="col-md-3"><label class="form-label" for="order_date">{{ __('Order date') }}</label><input id="order_date" type="date" name="order_date" value="{{ old('order_date', now()->toDateString()) }}" class="form-control"></div>
        <div class="col-md-3"><label class="form-label" for="expected_date">{{ __('Expected delivery') }}</label><input id="expected_date" type="date" name="expected_date" value="{{ old('expected_date') }}" class="form-control"></div>
        <div class="col-md-2"><label class="form-label" for="location_id">{{ __('Deliver to') }}</label><select id="location_id" name="location_id" class="form-select">@foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
    </div>
    <table class="table table-sm" id="poLines"><thead><tr><th>{{ __('Product') }}</th><th style="width:140px">{{ __('Quantity') }}</th><th style="width:160px">{{ __('Unit cost') }}</th><th class="text-end" style="width:140px">{{ __('Amount') }}</th><th></th></tr></thead><tbody></tbody>
        <tfoot><tr><th colspan="3" class="text-end">{{ __('Total') }}</th><th class="text-end" id="poTotal">0</th><th></th></tr></tfoot></table>
    <button type="button" class="btn btn-sm btn-light mb-3" id="poAdd"><em class="icon ni ni-plus"></em><span>{{ __('Add line') }}</span></button>
    <div class="mb-3"><label class="form-label" for="notes">{{ __('Notes') }}</label><textarea id="notes" name="notes" rows="2" class="form-control" maxlength="1000">{{ old('notes') }}</textarea></div>
    <div class="d-flex gap-2 justify-content-end"><button name="action" value="draft" class="btn btn-light">{{ __('Save draft') }}</button><button name="action" value="order" class="btn btn-primary">{{ __('Create order') }}</button></div>
</div></form>
<template id="poRow"><tr>
    <td><select class="form-select form-select-sm" data-f="product_id" required><option value="">{{ __('Choose product') }}</option>@foreach ($products as $p)<option value="{{ $p->id }}" data-cost="{{ round(\App\Services\Inventory\StockLedger::averageCost($p), 2) }}">{{ $p->name }}</option>@endforeach</select></td>
    <td><input type="number" class="form-control form-control-sm" data-f="qty" min="0.001" step="any" required></td>
    <td><input type="number" class="form-control form-control-sm" data-f="unit_cost" min="0" step="any" required></td>
    <td class="text-end" data-amount>0</td><td><button type="button" class="btn btn-sm btn-icon btn-light" data-del aria-label="{{ __('Remove') }}"><em class="icon ni ni-cross"></em></button></td>
</tr></template>
@endsection
@push('scripts')
<script>
(function () {
    var tbody = document.querySelector('#poLines tbody'), tpl = document.getElementById('poRow'), n = 0;
    function total() { var t = 0; tbody.querySelectorAll('tr').forEach(function (tr) { var a = (Number(tr.querySelector('[data-f=qty]').value) || 0) * (Number(tr.querySelector('[data-f=unit_cost]').value) || 0); tr.querySelector('[data-amount]').textContent = Math.round(a).toLocaleString(); t += a; }); document.getElementById('poTotal').textContent = Math.round(t).toLocaleString(); }
    function add() {
        var row = tpl.content.firstElementChild.cloneNode(true), i = n++;
        row.querySelectorAll('[data-f]').forEach(function (el) { el.name = 'lines[' + i + '][' + el.dataset.f + ']'; el.oninput = total; });
        row.querySelector('[data-f=product_id]').onchange = function () { var c = this.selectedOptions[0].dataset.cost; var u = row.querySelector('[data-f=unit_cost]'); if (c && !u.value) u.value = c; total(); };
        row.querySelector('[data-del]').onclick = function () { if (tbody.children.length > 1) { row.remove(); total(); } };
        tbody.appendChild(row);
    }
    document.getElementById('poAdd').onclick = add; add();
})();
</script>
@endpush
