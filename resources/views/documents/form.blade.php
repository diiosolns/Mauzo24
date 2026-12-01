@extends('layouts.business')
@php
    $type = $doc->doc_type;
    $label = config('documents.labels.en.'.$type);
    $editing = $doc->exists;
    $priced = in_array($type, ['quotation', 'proforma', 'invoice'], true);
    $mode = old('mode', $doc->meta['mode'] ?? 'adjustment');
    $rows = old('lines', $editing ? $doc->lines->map(fn ($l) => ['product_id' => $l->product_id, 'description' => $l->description, 'unit' => $l->unit, 'qty' => $l->qty,
        'unit_price' => $l->unit_price, 'discount' => $l->discount, 'source_line_id' => $l->source_line_id, 'amount' => $l->total])->all() : []);
    $byLine = collect($rows)->filter(fn ($r) => ! empty($r['source_line_id']))->keyBy('source_line_id');
@endphp
@section('title', ($editing ? 'Edit ' : 'New ').strtolower($label).($editing ? ' '.$doc->displayNumber() : ''))
@section('subtitle')
    @if ($sale) {{ __('For sale #') }}{{ $sale->transid }}{{ $saleDoc ? ' ('.$saleDoc->number.')' : '' }} · {{ $sale->customerid ? ($customers->firstWhere('id', $sale->customerid)->name ?? '') : __('Walk-in customer') }}
    @else {{ __('Saved as a draft first: you can preview, edit and then issue it.') }} @endif
@endsection
@section('actions')<a href="{{ $editing ? route('documents.show', $doc->id) : route('documents.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>@endsection
@section('content')
<form method="POST" action="{{ $editing ? route('documents.update', $doc->id) : route('documents.store', $type) }}" id="docForm" novalidate>
    @csrf @if ($editing) @method('PUT') @endif
    @if ($sale)<input type="hidden" name="source_transid" value="{{ $sale->transid }}">@endif
    <div class="row g-gs">
        <div class="col-lg-8">
            <div class="card card-bordered"><div class="card-body">
                <div class="row g-3">
                    @if (! $sale)
                    <div class="col-md-6">
                        <label class="form-label" for="party_id">{{ __('Customer') }}</label>
                        <select id="party_id" name="party_id" class="form-select @error('party_id') is-invalid @enderror" required>
                            <option value="">{{ __('Choose a customer…') }}</option>
                            @foreach ($customers as $c)<option value="{{ $c->id }}" data-terms="{{ $c->payment_terms_days }}" @selected((string) old('party_id', $doc->party_id) === (string) $c->id)>{{ $c->name }}</option>@endforeach
                        </select>
                        @error('party_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-note"><a href="{{ route('customer.add') }}" target="_blank" rel="noopener">{{ __('Add a new customer') }}</a></div>
                    </div>
                    @endif
                    <div class="col-6 col-md-3"><label class="form-label" for="issue_date">{{ __('Date') }}</label><input id="issue_date" type="date" name="issue_date" class="form-control" value="{{ old('issue_date', optional($doc->issue_date)->toDateString() ?? now()->toDateString()) }}" required></div>
                    @if (in_array($type, ['invoice', 'proforma'], true))
                        <div class="col-6 col-md-3"><label class="form-label" for="due_date">{{ __('Due date') }}</label><input id="due_date" type="date" name="due_date" class="form-control @error('due_date') is-invalid @enderror" value="{{ old('due_date', optional($doc->due_date)->toDateString()) }}"><div class="form-note">{{ __('Blank = payment terms (') }}{{ $settings['documents.payment_terms_days'] }} {{ __('days or the customer\'s)') }}</div></div>
                    @elseif ($type === 'quotation')
                        <div class="col-6 col-md-3"><label class="form-label" for="valid_until">{{ __('Valid until') }}</label><input id="valid_until" type="date" name="valid_until" class="form-control" value="{{ old('valid_until', optional($doc->valid_until)->toDateString()) }}"><div class="form-note">{{ __('Blank =') }} {{ $settings['documents.quote_validity_days'] }} {{ __('days') }}</div></div>
                    @endif
                    <div class="col-md-6"><label class="form-label" for="reference">{{ $type === 'credit_note' ? __('Customer reference') : __('Reference / customer PO') }} <span class="text-soft small">{{ __('(optional)') }}</span></label><input id="reference" name="reference" maxlength="100" class="form-control" value="{{ old('reference', $doc->reference) }}"></div>
                </div>
            </div></div>

            {{-- Lines --}}
            @if ($priced)
            <div class="card card-bordered mt-3"><div class="card-body">
                <h6 class="card-title">{{ __('Items') }}</h6>
                @error('lines')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-2" id="linesTable">
                        <thead><tr><th style="min-width: 210px;">{{ __('Product / service') }}</th><th style="width: 90px;">{{ __('Qty') }}</th><th style="width: 130px;">{{ __('Unit price') }}</th><th style="width: 120px;">{{ __('Discount') }}</th><th class="text-end" style="width: 120px;">{{ __('Amount') }}</th><th></th></tr></thead>
                        <tbody id="lineRows"></tbody>
                    </table>
                </div>
                <button type="button" class="btn btn-light btn-sm" id="addLine"><em class="icon ni ni-plus"></em><span>{{ __('Add item') }}</span></button>
                <template id="lineTpl">
                    <tr data-line>
                        <td>
                            <select class="form-select form-select-sm mb-1" data-f="product_id" required><option value="">{{ __('Choose…') }}</option>
                                @foreach ($products as $pr)<option value="{{ $pr->id }}" data-price="{{ (float) ($pr->selling_price ?: $pr->unitprice) }}" data-unit="{{ $pr->unit }}" data-exempt="{{ $pr->tax_exempt ? 1 : 0 }}">{{ $pr->name }}{{ $pr->cat === 'Service' ? ' (service)' : '' }}</option>@endforeach
                            </select>
                            <input class="form-control form-control-sm" data-f="description" maxlength="255" placeholder="{{ __('Description (optional)') }}">
                        </td>
                        <td><input type="number" step="any" min="0" class="form-control form-control-sm" data-f="qty" value="1" required><input type="hidden" data-f="unit"></td>
                        <td><input type="number" step="any" min="0" class="form-control form-control-sm" data-f="unit_price" value="0" required></td>
                        <td><input type="number" step="any" min="0" class="form-control form-control-sm" data-f="discount" value="0"></td>
                        <td class="text-end text-nowrap" data-amount>0.00</td>
                        <td><button type="button" class="btn btn-sm btn-icon btn-light" data-remove aria-label="{{ __('Remove item') }}"><em class="icon ni ni-cross"></em></button></td>
                    </tr>
                </template>
            </div></div>
            @elseif ($type === 'credit_note')
            <div class="card card-bordered mt-3"><div class="card-body">
                <h6 class="card-title">{{ __('What is being credited?') }}</h6>
                <div class="d-flex flex-wrap gap-3 mb-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="mode" id="modeAdj" value="adjustment" @checked($mode !== 'return')><label class="form-check-label" for="modeAdj">{{ __('Price adjustment / allowance (no goods returned)') }}</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="mode" id="modeRet" value="return" @checked($mode === 'return')><label class="form-check-label" for="modeRet">{{ __('Goods returned') }}</label></div>
                </div>
                <p class="small text-soft">{{ __('Still creditable on this sale:') }} <strong>{{ number_format($creditable, 2) }}</strong>{{ __('. The credit first settles what the customer still owes on the sale; anything left stays as customer credit.') }}</p>
                @error('lines')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                <div id="adjSection">
                    <table class="table table-sm align-middle mb-2"><thead><tr><th>{{ __('Description') }}</th><th style="width: 170px;">{{ __('Amount (incl. tax)') }}</th><th></th></tr></thead><tbody id="adjRows"></tbody></table>
                    <button type="button" class="btn btn-light btn-sm" id="addAdj"><em class="icon ni ni-plus"></em><span>{{ __('Add line') }}</span></button>
                    <template id="adjTpl"><tr data-adj><td><input class="form-control form-control-sm" data-f="description" maxlength="255" placeholder="{{ __('e.g. Discount agreed for late delivery') }}" required></td>
                        <td><input type="number" step="any" min="0" class="form-control form-control-sm" data-f="amount" required></td>
                        <td><button type="button" class="btn btn-sm btn-icon btn-light" data-remove aria-label="{{ __('Remove line') }}"><em class="icon ni ni-cross"></em></button></td></tr></template>
                </div>
                <div id="retSection">
                    <table class="table table-sm align-middle mb-2"><thead><tr><th>{{ __('Item sold') }}</th><th class="text-end">{{ __('Sold') }}</th><th class="text-end">{{ __('Already returned') }}</th><th style="width: 130px;">{{ __('Return now') }}</th></tr></thead><tbody>
                        @foreach ($saleLines as $i => $sl)
                            @php $avail = max(0, (float) $sl->qnty - (float) $sl->returned_qty); @endphp
                            <tr><td>{{ $sl->name }}<input type="hidden" name="lines[r{{ $i }}][source_line_id]" value="{{ $sl->id }}" data-ret></td><td class="text-end">{{ rtrim(rtrim(number_format($sl->qnty, 4), '0'), '.') }}</td>
                                <td class="text-end">{{ rtrim(rtrim(number_format((float) $sl->returned_qty, 4), '0'), '.') ?: 0 }}</td>
                                <td><input type="number" step="any" min="0" max="{{ $avail }}" name="lines[r{{ $i }}][qty]" class="form-control form-control-sm" value="{{ $byLine[$sl->id]['qty'] ?? 0 }}" data-ret @disabled($avail <= 0)></td></tr>
                        @endforeach
                    </tbody></table>
                    <div class="form-check"><input type="hidden" name="restock" value="0" data-ret><input class="form-check-input" type="checkbox" id="restock" name="restock" value="1" data-ret @checked(old('restock', $doc->meta['restock'] ?? true))><label class="form-check-label" for="restock">{{ __('Put returned goods back into stock (untick if damaged)') }}</label></div>
                </div>
            </div></div>
            @else {{-- delivery note --}}
            <div class="card card-bordered mt-3"><div class="card-body">
                <h6 class="card-title">{{ __('Goods delivered') }}</h6>
                @error('lines')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                <table class="table table-sm align-middle"><thead><tr><th>{{ __('Item') }}</th><th class="text-end">{{ __('Sold') }}</th><th class="text-end">{{ __('Delivered before') }}</th><th style="width: 130px;">{{ __('Deliver now') }}</th></tr></thead><tbody>
                    @forelse (array_values($undelivered) as $i => $u)
                        <tr><td>{{ $u['name'] }}<input type="hidden" name="lines[{{ $i }}][source_line_id]" value="{{ $u['line_id'] }}"></td><td class="text-end">{{ rtrim(rtrim(number_format($u['ordered'], 4), '0'), '.') }}</td>
                            <td class="text-end">{{ rtrim(rtrim(number_format($u['delivered'], 4), '0'), '.') ?: 0 }}</td>
                            <td><input type="number" step="any" min="0" max="{{ $u['remaining'] }}" name="lines[{{ $i }}][qty]" class="form-control form-control-sm" value="{{ $byLine[$u['line_id']]['qty'] ?? $u['remaining'] }}" @disabled($u['remaining'] <= 0)></td></tr>
                    @empty
                        <tr><td colspan="4" class="text-soft">{{ __('This sale has no goods to deliver (services only).') }}</td></tr>
                    @endforelse
                </tbody></table>
            </div></div>
            @endif

            <div class="card card-bordered mt-3"><div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="notes">{{ $type === 'credit_note' ? __('Reason for the credit') : __('Notes') }}@if ($type !== 'credit_note') <span class="text-soft small">{{ __('(optional)') }}</span>@endif</label>
                        <textarea id="notes" name="notes" rows="3" maxlength="2000" class="form-control @error('notes') is-invalid @enderror" @required($type === 'credit_note')>{{ old('notes', $doc->notes) }}</textarea>@error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    @if ($type !== 'delivery_note')
                    <div class="col-md-6"><label class="form-label" for="terms">{{ __('Terms & conditions') }}</label><textarea id="terms" name="terms" rows="3" maxlength="3000" class="form-control">{{ old('terms', $doc->terms) }}</textarea></div>
                    @endif
                    <div class="col-12"><label class="form-label" for="footer">{{ __('Footer') }}</label><input id="footer" name="footer" maxlength="500" class="form-control" value="{{ old('footer', $doc->footer) }}"></div>
                </div>
            </div></div>
        </div>

        <div class="col-lg-4">
            <div class="card card-bordered position-sticky" style="top: 90px;"><div class="card-body">
                @if ($priced)
                    <h6 class="card-title">{{ __('Totals') }}</h6>
                    <div class="mb-3"><label class="form-label" for="invoice_discount">{{ __('Discount on the whole document') }}</label><input id="invoice_discount" type="number" step="any" min="0" name="invoice_discount" class="form-control" value="{{ old('invoice_discount', $doc->invoice_discount ?? 0) }}"></div>
                    <table class="table table-sm mb-2">
                        <tr><td>{{ __('Subtotal') }}</td><td class="text-end" id="tGross">0.00</td></tr>
                        <tr><td>{{ __('Discounts') }}</td><td class="text-end" id="tDisc">0.00</td></tr>
                        @if ($tax['enabled'])<tr><td>{{ $tax['name'] }} {{ $tax['rate'] }}%{{ $tax['inclusive'] ? ' (incl.)' : '' }}</td><td class="text-end" id="tTax">0.00</td></tr>@endif
                        <tr class="fw-bold"><td>{{ __('Total') }}</td><td class="text-end" id="tTotal">0.00</td></tr>
                    </table>
                    <p class="form-note">{{ __('Preview only — the server recalculates every amount when you save') }}{{ $type === 'invoice' ? ' and again when the invoice is issued' : '' }}.</p>
                @endif
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label small" for="currency">{{ __('Currency') }}</label><select id="currency" name="currency" class="form-select form-select-sm">@foreach (config('documents.currencies') as $c)<option value="{{ $c }}" @selected(old('currency', $doc->currency ?? 'TZS') === $c)>{{ $c }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label small" for="language">{{ __('Language') }}</label><select id="language" name="language" class="form-select form-select-sm">@foreach (config('documents.languages') as $k => $v)<option value="{{ $k }}" @selected(old('language', $doc->language ?? 'en') === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="form-label small" for="template_id">{{ __('Template') }}</label><select id="template_id" name="template_id" class="form-select form-select-sm"><option value="">{{ __('Business default') }}</option>@foreach ($templates as $tp)<option value="{{ $tp->id }}" @selected((string) old('template_id', $doc->template_id) === (string) $tp->id)>{{ $tp->name }}</option>@endforeach</select></div>
                </div>
                <button class="btn btn-primary w-100">{{ __('Save draft') }}</button>
                @if ($type === 'invoice')<p class="form-note mt-2">{{ __('Issuing the invoice records the sale: stock goes out and the amount is added to the customer\'s balance.') }}</p>@endif
            </div></div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('docForm');
    var tax = @json($tax), priced = @json($priced), type = @json($type);
    var initial = @json(array_values(array_filter($rows, fn ($r) => empty($r['source_line_id']))));
    function n(v) { v = parseFloat(v); return isFinite(v) ? v : 0; }
    function fmt(v) { return (Math.round(v * 100) / 100).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function reindex(container, selector) {
        Array.prototype.forEach.call(container.querySelectorAll(selector), function (tr, i) {
            Array.prototype.forEach.call(tr.querySelectorAll('[data-f]'), function (el) { el.name = 'lines[' + i + '][' + el.getAttribute('data-f') + ']'; });
        });
    }

    if (priced) {
        var body = document.getElementById('lineRows'), tpl = document.getElementById('lineTpl');
        function addRow(data) {
            var tr = tpl.content.firstElementChild.cloneNode(true);
            data = data || {};
            Object.keys(data).forEach(function (k) { var el = tr.querySelector('[data-f="' + k + '"]'); if (el && data[k] !== null && data[k] !== undefined) el.value = data[k]; });
            body.appendChild(tr); reindex(body, 'tr[data-line]'); recalc();
        }
        body.addEventListener('change', function (e) {
            if (e.target.getAttribute('data-f') === 'product_id') {
                var o = e.target.selectedOptions[0], tr = e.target.closest('tr');
                if (o && o.value) { tr.querySelector('[data-f="unit_price"]').value = o.getAttribute('data-price') || 0; tr.querySelector('[data-f="unit"]').value = o.getAttribute('data-unit') || ''; }
            }
            recalc();
        });
        body.addEventListener('input', recalc);
        body.addEventListener('click', function (e) { var b = e.target.closest('[data-remove]'); if (b) { b.closest('tr').remove(); reindex(body, 'tr[data-line]'); recalc(); } });
        document.getElementById('addLine').addEventListener('click', function () { addRow(); });
        document.getElementById('invoice_discount').addEventListener('input', recalc);
        function recalc() {
            var rows = [], gross = 0, netTotal = 0;
            Array.prototype.forEach.call(body.querySelectorAll('tr[data-line]'), function (tr) {
                var q = n(tr.querySelector('[data-f="qty"]').value), p = n(tr.querySelector('[data-f="unit_price"]').value), d = Math.min(n(tr.querySelector('[data-f="discount"]').value), q * p);
                var o = tr.querySelector('[data-f="product_id"]').selectedOptions[0];
                rows.push({ tr: tr, net: q * p - d, exempt: o && o.getAttribute('data-exempt') === '1' });
                gross += q * p; netTotal += q * p - d;
            });
            var inv = Math.min(n(document.getElementById('invoice_discount').value), netTotal), remaining = inv, taxT = 0, total = 0;
            rows.forEach(function (r, i) {
                var share = i === rows.length - 1 ? remaining : (netTotal > 0 ? Math.round(inv * r.net / netTotal * 100) / 100 : 0);
                remaining -= share; var net = r.net - share, t = 0;
                if (tax.enabled && !r.exempt) t = tax.inclusive ? net * tax.rate / (100 + tax.rate) : net * tax.rate / 100;
                var lineTotal = tax.inclusive ? net : net + t; taxT += t; total += lineTotal;
                r.tr.querySelector('[data-amount]').textContent = fmt(tax.inclusive ? r.net : r.net);
            });
            document.getElementById('tGross').textContent = fmt(gross);
            document.getElementById('tDisc').textContent = fmt(gross - netTotal + inv);
            if (document.getElementById('tTax')) document.getElementById('tTax').textContent = fmt(taxT);
            document.getElementById('tTotal').textContent = fmt(total);
        }
        (initial.length ? initial : [{}]).forEach(addRow);
    }

    if (type === 'credit_note') {
        var adjBody = document.getElementById('adjRows'), adjTpl = document.getElementById('adjTpl');
        function addAdj(data) { var tr = adjTpl.content.firstElementChild.cloneNode(true); data = data || {}; ['description', 'amount'].forEach(function (k) { if (data[k]) tr.querySelector('[data-f="' + k + '"]').value = data[k]; }); adjBody.appendChild(tr); reindex(adjBody, 'tr[data-adj]'); }
        document.getElementById('addAdj').addEventListener('click', function () { addAdj(); });
        adjBody.addEventListener('click', function (e) { var b = e.target.closest('[data-remove]'); if (b) { b.closest('tr').remove(); reindex(adjBody, 'tr[data-adj]'); } });
        function toggle() {
            var ret = document.getElementById('modeRet').checked;
            document.getElementById('retSection').classList.toggle('d-none', !ret);
            document.getElementById('adjSection').classList.toggle('d-none', ret);
            Array.prototype.forEach.call(document.querySelectorAll('[data-ret]'), function (el) { el.disabled = !ret || (el.max !== undefined && el.max === '0'); });
            Array.prototype.forEach.call(adjBody.querySelectorAll('input'), function (el) { el.disabled = ret; });
        }
        document.getElementById('modeAdj').addEventListener('change', toggle);
        document.getElementById('modeRet').addEventListener('change', toggle);
        (initial.length ? initial : [{}]).forEach(addAdj);
        toggle();
    }
})();
</script>
@endpush
