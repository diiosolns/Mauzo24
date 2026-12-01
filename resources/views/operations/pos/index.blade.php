@extends('layouts.business')
@section('title', __('Point of sale'))
@section('subtitle', __('Scan or search products, take payment, print the receipt.'))
@section('actions')
    <div class="d-flex gap-2 flex-wrap">
        @if ($canApprove)<a href="{{ route('ops.sales.approvals') }}" class="btn btn-light btn-sm"><em class="icon ni ni-check-circle"></em><span>{{ __('Approvals') }}</span></a>@endif
        <a href="{{ route('sales.index') }}" class="btn btn-light btn-sm"><em class="icon ni ni-list"></em><span>{{ __('Sales history') }}</span></a>
    </div>
@endsection

@section('content')
<style>
    .pos-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr); gap: 1rem; }
    @media (max-width: 991.98px) { .pos-grid { grid-template-columns: 1fr; } }
    .pos-results { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: .5rem; max-height: 60vh; overflow-y: auto; }
    .pos-product { border: 1px solid var(--bs-border-color); border-radius: 8px; padding: .55rem .65rem; text-align: left; background: var(--bs-body-bg); cursor: pointer; }
    .pos-product:hover, .pos-product:focus { border-color: var(--bs-primary, #5f38f9); outline: none; }
    .pos-product .n { font-weight: 600; font-size: .85rem; line-height: 1.2; }
    .pos-product .p { font-size: .8rem; }
    .pos-product .s { font-size: .7rem; }
    .pos-cart td, .pos-cart th { vertical-align: middle; font-size: .85rem; }
    .pos-cart input { min-width: 64px; }
    .pos-total { font-size: 1.6rem; font-weight: 700; }
    #posScanner { max-width: 420px; }
</style>
<div class="pos-grid" id="pos">
    <div class="card"><div class="card-body">
        <div class="input-group mb-2">
            <input type="search" id="posSearch" class="form-control form-control-lg" placeholder="{{ __('Scan barcode or type product name…') }}" autocomplete="off" autofocus aria-label="{{ __('Search products') }}">
            <button class="btn btn-light" type="button" id="posCamera" title="{{ __('Scan with camera') }}"><em class="icon ni ni-scan"></em></button>
        </div>
        <div id="posScanner" class="mb-2 d-none"></div>
        <div class="small text-soft mb-2" id="posHint">{{ __('Press Enter after scanning a barcode to add it straight to the cart.') }}</div>
        <div class="pos-results" id="posResults" aria-live="polite"></div>
    </div></div>

    <div class="card"><div class="card-body">
        <div class="row g-2 mb-2">
            <div class="col-sm-7">
                <label class="form-label small mb-1" for="posCustomer">{{ __('Customer') }}</label>
                <select id="posCustomer" class="form-select">
                    <option value="">{{ __('Walk-in customer (cash)') }}</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" data-limit="{{ $c->credit_limit }}" data-discount="{{ $c->discount_rate }}">{{ $c->name }}{{ $c->phone ? ' · '.$c->phone : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-5">
                <label class="form-label small mb-1" for="posLocation">{{ __('Sell from') }}</label>
                <select id="posLocation" class="form-select">
                    @foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm pos-cart mb-2">
                <thead><tr><th>{{ __('Item') }}</th><th style="width:90px">{{ __('Qty') }}</th><th style="width:110px">{{ __('Price') }}</th><th style="width:100px">{{ __('Discount') }}</th><th class="text-end">{{ __('Total') }}</th><th></th></tr></thead>
                <tbody id="posCart"><tr class="pos-empty"><td colspan="6" class="text-center text-soft py-4">{{ __('Cart is empty — scan or pick a product.') }}</td></tr></tbody>
            </table>
        </div>

        <div class="row g-2 align-items-end mb-2">
            <div class="col-sm-5">
                <label class="form-label small mb-1" for="posInvoiceDiscount">{{ __('Invoice discount') }}</label>
                <input type="number" id="posInvoiceDiscount" class="form-control" min="0" step="any" value="0">
            </div>
            <div class="col-sm-7 text-sm-end">
                <div class="small text-soft">{{ __('Subtotal') }} <span id="posGross">0</span> {{ __('· Discount') }} <span id="posDiscount">0</span>@if ($settings['tax.enabled']) · {{ $settings['tax.name'] }} {{ \App\Support\Money::qty($settings['tax.rate']) }}%{{ $settings['tax.prices_include_tax'] ? ' incl.' : '' }} <span id="posTax">0</span>@endif</div>
                <div class="pos-total">{{ __('Total') }} <span id="posTotal">0</span></div>
            </div>
        </div>

        <h6 class="mt-3 mb-2">{{ __('Payment') }}</h6>
        <div id="posPayments"></div>
        <button type="button" class="btn btn-sm btn-light mb-2" id="posAddPayment"><em class="icon ni ni-plus"></em><span>{{ __('Split payment') }}</span></button>
        <div class="d-flex justify-content-between small mb-2">
            <span>{{ __('Paid') }} <strong id="posPaid">0</strong></span>
            <span id="posChangeWrap">{{ __('Change') }} <strong id="posChange">0</strong></span>
            <span id="posCreditWrap" class="text-danger d-none">{{ __('On credit') }} <strong id="posCredit">0</strong></span>
        </div>
        <div class="alert alert-warning small py-2 d-none" id="posWarning"></div>
        <div class="mb-2"><input type="text" id="posRemarks" class="form-control form-control-sm" maxlength="500" placeholder="{{ __('Note on the receipt (optional)') }}"></div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-light" id="posClear">{{ __('Clear') }}</button>
            <button type="button" class="btn btn-primary flex-grow-1 btn-lg" id="posComplete" disabled>{{ __('Complete sale') }}</button>
        </div>
    </div></div>
</div>

<div class="m24-modal-backdrop" id="posDone" role="dialog" aria-modal="true" aria-labelledby="posDoneTitle">
    <div class="card m24-modal shadow"><div class="card-body text-center">
        <em class="icon ni ni-check-circle-fill text-success" style="font-size:2.5rem"></em>
        <h5 class="mt-2" id="posDoneTitle">{{ __('Sale completed') }}</h5>
        <p id="posDoneText" class="mb-3"></p>
        <div class="d-flex gap-2 justify-content-center">
            <a href="#" class="btn btn-light" id="posDoneReceipt" target="_blank" rel="noopener"><em class="icon ni ni-printer"></em><span>{{ __('Print receipt') }}</span></a>
            <a href="#" class="btn btn-light" id="posDoneShow">{{ __('View sale') }}</a>
            <button type="button" class="btn btn-primary" id="posNew">{{ __('New sale') }}</button>
        </div>
    </div></div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('backend/js/html5-qrcode/html5-qrcode.min.js') }}"></script>
<script>
(function () {
    'use strict';
    var TAX = { enabled: @json((bool) $settings['tax.enabled']), rate: @json((float) $settings['tax.rate']), inclusive: @json((bool) $settings['tax.prices_include_tax']) };
    var METHODS = @json($methods), ACCOUNTS = @json($accounts->map(fn ($a) => ['id' => $a->id, 'name' => $a->accname.' · '.$a->bank, 'kind' => $a->kind])->values());
    var URLS = { search: @json(route('ops.pos.products')), store: @json(route('ops.pos.store')) };
    var CSRF = @json(csrf_token());
    var cart = [], searchTimer = null, key = newKey();
    var $ = function (id) { return document.getElementById(id); };
    function newKey() { return (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2); }
    function money(v) { return Math.round(Number(v) || 0).toLocaleString(); }
    function r2(v) { return Math.round((Number(v) || 0) * 100) / 100; }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); }

    // ── product search & barcode ──
    function search(q, addExact) {
        fetch(URLS.search + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); }).then(function (d) {
                if (addExact && d.exact && d.results.length) { add(d.results[0]); $('posSearch').value = ''; renderResults([]); return; }
                renderResults(d.results);
            });
    }
    function renderResults(list) {
        $('posResults').innerHTML = list.length ? list.map(function (p, i) {
            return '<button type="button" class="pos-product" data-i="' + i + '"><div class="n">' + esc(p.name) + '</div><div class="p">' + money(p.price) + '</div>'
                + '<div class="s ' + (!p.is_service && p.stock <= 0 ? 'text-danger' : 'text-soft') + '">' + (p.is_service ? @json(__('Service')) : @json(__('Stock')) + ' ' + p.stock + (p.unit ? ' ' + esc(p.unit) : '')) + '</div></button>';
        }).join('') : '<div class="text-soft small">' + @json(__('No products found.')) + '</div>';
        Array.prototype.forEach.call($('posResults').querySelectorAll('.pos-product'), function (b) { b.onclick = function () { add(list[b.dataset.i]); $('posSearch').focus(); }; });
    }
    $('posSearch').addEventListener('input', function () { clearTimeout(searchTimer); var q = this.value.trim(); searchTimer = setTimeout(function () { search(q, false); }, 200); });
    $('posSearch').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); search(this.value.trim(), true); } });
    search('', false);

    // ── camera scanner (html5-qrcode, bundled locally) ──
    var scanner = null;
    $('posCamera').onclick = function () {
        var box = $('posScanner');
        if (scanner) { scanner.clear(); scanner = null; box.classList.add('d-none'); return; }
        if (!window.Html5QrcodeScanner) { $('posHint').textContent = @json(__('Camera scanning is not available in this browser.')); return; }
        box.classList.remove('d-none');
        scanner = new Html5QrcodeScanner('posScanner', { fps: 10, qrbox: 220 }, false);
        scanner.render(function (text) { search(text, true); }, function () {});
    };

    // ── cart ──
    function customerDiscount() { var o = $('posCustomer').selectedOptions[0]; return o && o.dataset.discount ? Number(o.dataset.discount) : 0; }
    function add(p) {
        var line = cart.find(function (l) { return l.id === p.id; });
        if (line) { line.qty += 1; } else {
            cart.push({ id: p.id, name: p.name, qty: 1, price: p.price, discount: 0, stock: p.stock, service: p.is_service, exempt: p.tax_exempt, pct: customerDiscount() });
        }
        render();
    }
    function totals() {
        var gross = 0, net = 0, lines = cart.map(function (l) {
            var g = r2(l.qty * l.price), d = Math.min(r2(l.discount + g * (l.pct || 0) / 100), g);
            gross += g; net += g - d; return { g: g, d: d, n: g - d, exempt: l.exempt };
        });
        var inv = Math.min(Math.max(0, Number($('posInvoiceDiscount').value) || 0), r2(net)), rem = inv, tax = 0, rev = 0;
        lines.forEach(function (x, i) {
            var share = i === lines.length - 1 ? rem : (net > 0 ? r2(inv * x.n / net) : 0); share = Math.min(share, x.n);
            x.n = r2(x.n - share); x.d = r2(x.d + share); rem = r2(rem - share);
            var t = 0; if (TAX.enabled && TAX.rate > 0 && !x.exempt) { t = TAX.inclusive ? r2(x.n * TAX.rate / (100 + TAX.rate)) : r2(x.n * TAX.rate / 100); }
            x.tax = t; x.total = TAX.inclusive ? x.n : r2(x.n + t); tax += t; rev += TAX.inclusive ? x.n - t : x.n;
        });
        return { lines: lines, gross: r2(gross), discount: r2(gross - net + inv), tax: r2(tax), total: r2(rev + tax) };
    }
    function render() {
        var t = totals(), body = $('posCart');
        if (!cart.length) { body.innerHTML = '<tr><td colspan="6" class="text-center text-soft py-4">' + @json(__('Cart is empty — scan or pick a product.')) + '</td></tr>'; }
        else {
            body.innerHTML = cart.map(function (l, i) {
                var low = !l.service && l.qty > l.stock;
                return '<tr><td>' + esc(l.name) + (low ? '<div class="small text-danger">' + @json(__('Only :n in stock')).replace(':n', l.stock) + '</div>' : '') + (l.pct ? '<div class="small text-soft">' + @json(__('Customer discount')) + ' ' + l.pct + '%</div>' : '') + '</td>'
                    + '<td><input type="number" class="form-control form-control-sm" min="0.001" step="any" value="' + l.qty + '" data-f="qty" data-i="' + i + '" aria-label="' + @json(__('Quantity')) + '"></td>'
                    + '<td><input type="number" class="form-control form-control-sm" min="0" step="any" value="' + l.price + '" data-f="price" data-i="' + i + '" aria-label="' + @json(__('Price')) + '"></td>'
                    + '<td><input type="number" class="form-control form-control-sm" min="0" step="any" value="' + l.discount + '" data-f="discount" data-i="' + i + '" aria-label="' + @json(__('Line discount')) + '"></td>'
                    + '<td class="text-end">' + money(t.lines[i].total) + '</td>'
                    + '<td><button type="button" class="btn btn-sm btn-icon btn-light" data-del="' + i + '" aria-label="' + @json(__('Remove')) + '"><em class="icon ni ni-cross"></em></button></td></tr>';
            }).join('');
            Array.prototype.forEach.call(body.querySelectorAll('input'), function (inp) {
                inp.onchange = function () { cart[inp.dataset.i][inp.dataset.f] = Math.max(0, Number(inp.value) || 0); if (inp.dataset.f === 'qty' && !cart[inp.dataset.i].qty) cart.splice(inp.dataset.i, 1); render(); };
            });
            Array.prototype.forEach.call(body.querySelectorAll('[data-del]'), function (b) { b.onclick = function () { cart.splice(b.dataset.del, 1); render(); }; });
        }
        $('posGross').textContent = money(t.gross); $('posDiscount').textContent = money(t.discount);
        if ($('posTax')) $('posTax').textContent = money(t.tax);
        $('posTotal').textContent = money(t.total);
        var rows = $('posPayments').querySelectorAll('.pos-pay');
        if (rows.length === 1 && !rows[0].dataset.touched) rows[0].querySelector('[data-p=amount]').value = t.total || '';
        payments();
    }
    $('posInvoiceDiscount').oninput = render;
    $('posCustomer').onchange = function () { var pct = customerDiscount(); cart.forEach(function (l) { l.pct = pct; }); render(); };

    // ── payments ──
    function payRow() {
        var div = document.createElement('div');
        div.className = 'row g-2 mb-2 pos-pay';
        div.innerHTML = '<div class="col-4"><select class="form-select form-select-sm" data-p="method">' + Object.keys(METHODS).map(function (k) { return '<option value="' + k + '">' + esc(METHODS[k]) + '</option>'; }).join('') + '</select></div>'
            + '<div class="col-3"><input type="number" class="form-control form-control-sm" min="0" step="any" placeholder="' + @json(__('Amount')) + '" data-p="amount" aria-label="' + @json(__('Amount')) + '"></div>'
            + '<div class="col-4"><select class="form-select form-select-sm" data-p="account_id"><option value="">' + @json(__('No account')) + '</option>' + ACCOUNTS.map(function (a) { return '<option value="' + a.id + '" data-kind="' + (a.kind || '') + '">' + esc(a.name) + '</option>'; }).join('') + '</select></div>'
            + '<div class="col-1"><button type="button" class="btn btn-sm btn-icon btn-light" aria-label="' + @json(__('Remove payment')) + '"><em class="icon ni ni-cross"></em></button></div>'
            + '<div class="col-12"><input type="text" class="form-control form-control-sm d-none" maxlength="100" placeholder="' + @json(__('Reference (transaction ID, cheque no.)')) + '" data-p="reference"></div>';
        $('posPayments').appendChild(div);
        var method = div.querySelector('[data-p=method]'), account = div.querySelector('[data-p=account_id]');
        function autoAccount() {
            var kind = method.value === 'cash' ? 'cash' : (method.value === 'mobile_money' ? 'mobile_money' : 'bank');
            var match = ACCOUNTS.find(function (a) { return a.kind === kind; }); if (match && !account.dataset.touched) account.value = match.id;
            div.querySelector('[data-p=reference]').classList.toggle('d-none', method.value === 'cash');
        }
        method.onchange = function () { autoAccount(); payments(); }; account.onchange = function () { account.dataset.touched = 1; };
        div.querySelector('[data-p=amount]').oninput = function () { div.dataset.touched = 1; payments(); };
        div.querySelector('button').onclick = function () { if ($('posPayments').children.length > 1) { div.remove(); payments(); } };
        autoAccount();
        return div;
    }
    function payments() {
        var t = totals(), paid = 0, cash = 0;
        Array.prototype.forEach.call(document.querySelectorAll('.pos-pay'), function (row) {
            var a = Number(row.querySelector('[data-p=amount]').value) || 0; paid += a; if (row.querySelector('[data-p=method]').value === 'cash') cash += a;
        });
        var change = Math.max(0, Math.min(cash, paid - t.total)), credit = Math.max(0, r2(t.total - paid));
        $('posPaid').textContent = money(paid); $('posChange').textContent = money(change); $('posCredit').textContent = money(credit);
        $('posCreditWrap').classList.toggle('d-none', credit <= 0); $('posChangeWrap').classList.toggle('d-none', change <= 0);
        var warn = '', cust = $('posCustomer').selectedOptions[0];
        if (credit > 0 && !$('posCustomer').value) warn = @json(__('Choose a customer to sell on credit, or take full payment.'));
        else if (credit > 0 && cust.dataset.limit && credit > Number(cust.dataset.limit)) warn = @json(__('This credit is above the customer\'s limit; the sale will be held for approval.'));
        else if (paid - cash > t.total + 0.009) warn = @json(__('Non-cash payments are more than the total.'));
        $('posWarning').textContent = warn; $('posWarning').classList.toggle('d-none', !warn);
        $('posComplete').disabled = !cart.length || (credit > 0 && !$('posCustomer').value) || (paid - cash > t.total + 0.009);
    }
    $('posAddPayment').onclick = function () { payRow(); payments(); };
    payRow();

    // ── submit ──
    $('posComplete').onclick = function () {
        var btn = this; btn.disabled = true; btn.textContent = 'Saving…';
        var body = {
            customer_id: $('posCustomer').value || null, location_id: $('posLocation').value || null, remarks: $('posRemarks').value || null,
            invoice_discount: Number($('posInvoiceDiscount').value) || 0, idempotency_key: key,
            items: cart.map(function (l) { return { product_id: l.id, qty: l.qty, unit_price: l.price, discount: r2(l.discount + l.qty * l.price * (l.pct || 0) / 100) }; }),
            payments: Array.prototype.map.call(document.querySelectorAll('.pos-pay'), function (row) {
                return { method: row.querySelector('[data-p=method]').value, amount: Number(row.querySelector('[data-p=amount]').value) || 0,
                    account_id: row.querySelector('[data-p=account_id]').value || null, reference: row.querySelector('[data-p=reference]').value || null };
            }).filter(function (p) { return p.amount > 0; })
        };
        fetch(URLS.store, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF }, body: JSON.stringify(body) })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) {
                btn.textContent = @json(__('Complete sale'));
                if (!res.ok) { $('posWarning').textContent = res.j.message || @json(__('The sale could not be saved.')); $('posWarning').classList.remove('d-none'); btn.disabled = false; return; }
                $('posDoneTitle').textContent = res.j.status === 'Pending' ? @json(__('Held for approval')) : @json(__('Sale completed'));
                $('posDoneText').textContent = res.j.message;
                $('posDoneReceipt').href = res.j.receipt_url; $('posDoneShow').href = res.j.show_url;
                $('posDone').classList.add('show');
            })
            .catch(function () { btn.textContent = @json(__('Complete sale')); btn.disabled = false; $('posWarning').textContent = @json(__('Network error — check the connection and try again (the sale will not be duplicated).')); $('posWarning').classList.remove('d-none'); });
    };
    function reset() {
        cart = []; key = newKey(); $('posInvoiceDiscount').value = 0; $('posRemarks').value = ''; $('posCustomer').value = '';
        $('posPayments').innerHTML = ''; payRow(); render(); $('posDone').classList.remove('show'); $('posSearch').focus();
    }
    $('posNew').onclick = reset; $('posClear').onclick = reset;
    render();
})();
</script>
@endpush
