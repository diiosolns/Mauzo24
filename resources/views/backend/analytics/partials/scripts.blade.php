<script>
(function () {
    'use strict';
    var D = @json($d);
    var C = D.charts || {};
    var currency = D.business.currency || 'TZS';
    var trendUrl = @json(route('dashboard.trend', \Illuminate\Support\Arr::except($filter->toQuery(), ['granularity'])));
    var charts = {};
    var trendView = 'sales';
    var trend = C.trend || null;

    // ── helpers ──
    function css(name) { return getComputedStyle(document.documentElement).getPropertyValue(name).trim(); }
    function money(v) { return currency + ' ' + Math.round(Number(v) || 0).toLocaleString(); }
    function compact(v) {
        var a = Math.abs(v), s = v < 0 ? '-' : '';
        if (a >= 1e9) return s + (a / 1e9).toFixed(1).replace(/\.0$/, '') + 'B';
        if (a >= 1e6) return s + (a / 1e6).toFixed(1).replace(/\.0$/, '') + 'M';
        if (a >= 1e3) return s + (a / 1e3).toFixed(1).replace(/\.0$/, '') + 'K';
        return s + Math.round(a);
    }
    function sum(arr) { return (arr || []).reduce(function (a, b) { return a + (Number(b) || 0); }, 0); }
    function hasData() { for (var i = 0; i < arguments.length; i++) { if ((arguments[i] || []).some(function (v) { return Number(v) !== 0; })) return true; } return false; }
    function alpha(hex, a) { var h = hex.replace('#', ''); if (h.length === 3) h = h.replace(/(.)/g, '$1$1'); var n = parseInt(h, 16); return 'rgba(' + (n >> 16 & 255) + ',' + (n >> 8 & 255) + ',' + (n & 255) + ',' + a + ')'; }
    function colors() {
        return { primary: css('--m24d-primary') || '#5f38f9', success: css('--m24d-success') || '#1ee0ac', info: css('--m24d-info') || '#09c2de',
            warning: css('--m24d-warning') || '#f4bd0e', danger: css('--m24d-danger') || '#e85347', purple: css('--m24d-purple') || '#816bff',
            text: css('--m24d-text') || '#364a63', soft: css('--m24d-soft') || '#8091a7', grid: css('--m24d-grid') || 'rgba(128,145,167,.15)' };
    }
    function palette(c) { return [c.primary, c.success, c.info, c.warning, c.danger, c.purple, '#7c8ea6', '#22b8cf', '#f7836b', '#a0e5c5']; }
    function box(key) { return document.querySelector('[data-chart="' + key + '"]'); }
    function setEmpty(key, title) {
        var el = box(key); if (!el) return;
        el.classList.add('empty'); el.classList.remove('ready');
        var e = el.querySelector('.m24d-empty');
        if (!e) { e = document.createElement('div'); e.className = 'm24d-empty'; el.appendChild(e); }
        e.innerHTML = '<em class="icon ni ni-bar-chart"></em><div class="fw-medium">' + title + '</div><div class="small">Nothing recorded for the selected filters.</div>';
    }
    function draw(key, canvasId, config) {
        var el = box(key); if (!el) return;
        el.classList.remove('empty'); var e = el.querySelector('.m24d-empty'); if (e) e.remove();
        if (charts[key]) charts[key].destroy();
        charts[key] = new Chart(document.getElementById(canvasId), config);
        el.classList.add('ready'); el.classList.remove('loading');
    }
    function base(c, opts) {
        opts = opts || {};
        var o = { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: opts.legend !== false, position: 'bottom', labels: { color: c.text, boxWidth: 12, usePointStyle: true } },
                tooltip: { callbacks: { label: function (ctx) {
                    var v = ctx.parsed && typeof ctx.parsed === 'object' ? (opts.horizontal ? ctx.parsed.x : ctx.parsed.y) : ctx.parsed;
                    return ' ' + (ctx.dataset.label ? ctx.dataset.label + ': ' : (ctx.label ? ctx.label + ': ' : '')) + (opts.units ? Number(v).toLocaleString() + ' units' : money(v));
                } } } } };
        if (opts.axes !== false) {
            var valueAxis = { beginAtZero: true, grid: { color: c.grid }, ticks: { color: c.soft, callback: function (v) { return opts.units ? Number(v).toLocaleString() : compact(v); } } };
            var catAxis = { grid: { display: false }, ticks: { color: c.soft, maxRotation: 0, autoSkip: true, autoSkipPadding: 12 } };
            o.scales = opts.horizontal ? { x: valueAxis, y: catAxis } : { x: catAxis, y: valueAxis };
            if (opts.horizontal) o.indexAxis = 'y';
        }
        return o;
    }

    // ── charts ──
    function drawTrend() {
        if (!trend || !box('trend')) return;
        var c = colors(), t = trend, ds, note = '';
        var line = function (label, data, color, fill) { return { type: 'line', label: label, data: data, borderColor: color, backgroundColor: alpha(color, .12), fill: !!fill, tension: .35, pointRadius: t.labels.length > 40 ? 0 : 2, borderWidth: 2 }; };
        var bar = function (label, data, color) { return { type: 'bar', label: label, data: data, backgroundColor: alpha(color, .75), borderRadius: 4, maxBarThickness: 28 }; };
        if (trendView === 'sales_expenses' && t.expenses) {
            ds = [bar('Revenue', t.revenue, c.primary), bar('Operating expenses', t.expenses, c.danger)];
            note = 'Revenue (sales + other income) against operating expenses.';
        } else if (trendView === 'revenue_profit') {
            ds = [bar('Revenue', t.revenue, c.primary), line('Gross profit', t.gross_profit, c.success)];
            if (t.operating_profit) ds.push(line('Est. operating profit', t.operating_profit, c.purple));
            note = 'Gross profit = revenue − cost of goods sold; operating profit also deducts expenses.';
        } else if (trendView === 'income_expenditure' && t.expenditure) {
            ds = [line('Income (revenue)', t.revenue, c.success, true), line('Cash received', t.cash_received, c.info), line('Expenditure (purchases + expenses)', t.expenditure, c.danger, true)];
            note = 'Expenditure includes stock purchases (cash spent), so it is not the same as cost for profit.';
        } else {
            ds = [line('Revenue', t.revenue, c.primary, true), line('Cash received', t.cash_received, c.info)];
            note = 'Revenue is what was sold; cash received is what was collected on those sales.';
        }
        document.querySelector('[data-trend-note]').textContent = note;
        if (!hasData.apply(null, ds.map(function (d) { return d.data; }))) { setEmpty('trend', 'No activity in this period'); return; }
        draw('trend', 'chTrend', { type: 'bar', data: { labels: t.labels, datasets: ds }, options: base(c) });
    }

    function drawDoughnut(key, id, labels, values, title) {
        var c = colors();
        if (!values.length || sum(values) === 0) { setEmpty(key, title); return; }
        draw(key, id, { type: 'doughnut', data: { labels: labels, datasets: [{ data: values, backgroundColor: palette(c), borderColor: css('--m24d-card') || '#fff', borderWidth: 2 }] },
            options: Object.assign(base(c, { axes: false }), { cutout: '62%' }) });
    }

    function drawAll() {
        if (!window.Chart) return;
        drawTrend();
        var c = colors();
        if (C.sales_by_category) {
            var cats = C.sales_by_category.slice(0, 6), rest = sum(C.sales_by_category.slice(6).map(function (r) { return r.revenue; }));
            var cl = cats.map(function (r) { return r.category; }), cv = cats.map(function (r) { return r.revenue; });
            if (rest > 0) { cl.push('Other'); cv.push(rest); }
            drawDoughnut('category', 'chCategory', cl, cv, 'No sales in this period');
        }
        if (C.payment_methods) {
            drawDoughnut('payments', 'chPayments', C.payment_methods.map(function (r) { return r.label; }), C.payment_methods.map(function (r) { return r.amount; }), 'No payments in this period');
        }
        if (C.receivables_aging) {
            var al = Object.keys(C.receivables_aging), av = al.map(function (k) { return C.receivables_aging[k]; });
            if (!hasData(av)) setEmpty('aging', 'Nothing outstanding');
            else draw('aging', 'chAging', { type: 'bar', data: { labels: al, datasets: [{ label: 'Outstanding', data: av,
                backgroundColor: [c.success, c.warning, '#f7a23b', c.danger, '#b0302a'].map(function (x) { return alpha(x, .8); }), borderRadius: 4 }] }, options: base(c, { legend: false }) });
        }
        if (C.top_products) {
            if (!C.top_products.length) setEmpty('products', 'No product sales in this period');
            else draw('products', 'chProducts', { type: 'bar', data: { labels: C.top_products.map(function (p) { return p.name; }),
                datasets: [{ label: 'Revenue', data: C.top_products.map(function (p) { return p.revenue; }), backgroundColor: alpha(c.primary, .8), borderRadius: 4, maxBarThickness: 18 },
                           { label: 'Gross profit', data: C.top_products.map(function (p) { return p.gross_profit; }), backgroundColor: alpha(c.success, .8), borderRadius: 4, maxBarThickness: 18 }] },
                options: base(c, { horizontal: true }) });
        }
        if (C.inventory_movement) {
            var mv = C.inventory_movement;
            if (!hasData(mv.in_qty, mv.out_qty)) setEmpty('movement', 'No stock movement in this period');
            else draw('movement', 'chMovement', { type: 'bar', data: { labels: mv.labels, datasets: [
                { label: 'Stock in (purchased)', data: mv.in_qty, backgroundColor: alpha(c.info, .8), borderRadius: 4, maxBarThickness: 22 },
                { label: 'Stock out (sold)', data: mv.out_qty, backgroundColor: alpha(c.warning, .85), borderRadius: 4, maxBarThickness: 22 }] }, options: base(c, { units: true }) });
        }
        if (C.comparison) {
            var cmp = C.comparison;
            draw('comparison', 'chComparison', { type: 'bar', data: { labels: cmp.map(function (b) { return b.name; }), datasets: [
                { label: 'Revenue', data: cmp.map(function (b) { return b.revenue; }), backgroundColor: alpha(c.primary, .8), borderRadius: 4, maxBarThickness: 26 },
                { label: 'Gross profit', data: cmp.map(function (b) { return b.gross_profit; }), backgroundColor: alpha(c.success, .8), borderRadius: 4, maxBarThickness: 26 },
                { label: 'Expenses', data: cmp.map(function (b) { return b.expenses; }), backgroundColor: alpha(c.danger, .75), borderRadius: 4, maxBarThickness: 26 }] }, options: base(c) });
        }
    }

    // ── trend tabs & granularity (fetches fresh series from the server) ──
    document.querySelectorAll('[data-trend-view]').forEach(function (b) {
        b.addEventListener('click', function () {
            document.querySelectorAll('[data-trend-view]').forEach(function (x) { x.classList.remove('active'); });
            b.classList.add('active'); trendView = b.getAttribute('data-trend-view'); drawTrend();
        });
    });
    document.querySelectorAll('[data-granularity]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (b.classList.contains('active')) return;
            var el = box('trend'); el.classList.add('loading');
            document.querySelectorAll('[data-granularity]').forEach(function (x) { x.classList.remove('active'); });
            b.classList.add('active');
            fetch(trendUrl + (trendUrl.indexOf('?') >= 0 ? '&' : '?') + 'granularity=' + b.getAttribute('data-granularity'), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                .then(function (json) { trend = json; drawTrend(); })
                .catch(function () { el.classList.remove('loading'); setEmpty('trend', 'Could not load the chart. Please refresh the page.'); });
        });
    });

    // ── theme toggle: auto → light → dark ──
    var order = ['auto', 'light', 'dark'], labels = { auto: 'Auto', light: 'Light', dark: 'Dark' };
    function applyTheme(pref) {
        var dark = pref === 'dark' || (pref === 'auto' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-m24-theme', dark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-m24-theme-pref', pref);
        var lbl = document.querySelector('#m24dTheme [data-theme-label]'); if (lbl) lbl.textContent = labels[pref];
        drawAll();
    }
    var themeBtn = document.getElementById('m24dTheme');
    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var cur = document.documentElement.getAttribute('data-m24-theme-pref') || 'auto';
            var next = order[(order.indexOf(cur) + 1) % order.length];
            try { localStorage.setItem('m24-dashboard-theme', next); } catch (e) {}
            applyTheme(next);
        });
        var l = themeBtn.querySelector('[data-theme-label]'); if (l) l.textContent = labels[document.documentElement.getAttribute('data-m24-theme-pref') || 'auto'];
    }
    if (window.matchMedia) {
        var mq = window.matchMedia('(prefers-color-scheme: dark)');
        var onChange = function () { if ((document.documentElement.getAttribute('data-m24-theme-pref') || 'auto') === 'auto') applyTheme('auto'); };
        mq.addEventListener ? mq.addEventListener('change', onChange) : mq.addListener(onChange);
    }

    // ── filters modal: custom range fields, customer search, loading overlay ──
    var period = document.getElementById('fPeriod');
    function toggleRange() { document.querySelectorAll('[data-custom-range]').forEach(function (el) { el.style.display = period.value === 'custom' ? '' : 'none'; el.querySelector('input').disabled = period.value !== 'custom'; }); }
    if (period) { period.addEventListener('change', toggleRange); toggleRange(); }
    var form = document.getElementById('m24dFilterForm');
    if (form) form.addEventListener('submit', function (e) {
        var f = document.getElementById('fFrom'), t = document.getElementById('fTo');
        if (period.value === 'custom' && f.value && t.value && f.value > t.value) { e.preventDefault(); t.setCustomValidity('"To" must be on or after "From"'); t.reportValidity(); t.setCustomValidity(''); return; }
        Array.prototype.forEach.call(form.elements, function (el) { if (el.name && !el.value && el.tagName === 'SELECT' && el.name !== 'business') el.disabled = true; });
    });
    document.querySelectorAll('form[data-loading]').forEach(function (f) { f.addEventListener('submit', function () { document.getElementById('m24dLoading').classList.add('show'); }); });
    window.addEventListener('pageshow', function () { document.getElementById('m24dLoading').classList.remove('show'); });
    var cust = document.getElementById('fCustomer');
    if (cust && window.jQuery && jQuery.fn.select2) {
        jQuery(cust).select2({ dropdownParent: jQuery('#m24dFilters'), width: '100%', allowClear: true, placeholder: 'All customers & suppliers', minimumInputLength: 0,
            ajax: { url: cust.getAttribute('data-search-url'), dataType: 'json', delay: 250, data: function (p) { return { q: p.term || '' }; }, processResults: function (d) { return d; } } });
    } else if (cust) {
        // Without select2: load the first matches once so the list is usable.
        fetch(cust.getAttribute('data-search-url'), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
            d.results.forEach(function (o) { if (!cust.querySelector('option[value="' + o.id + '"]')) { var op = document.createElement('option'); op.value = o.id; op.textContent = o.text; cust.appendChild(op); } });
        }).catch(function () {});
    }

    // ── boot: Chart.js ships in the theme bundle; fall back to the CDN build if missing ──
    function boot() {
        if (window.Chart) { drawAll(); return; }
        var s = document.createElement('script');
        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js';
        s.onload = drawAll;
        s.onerror = function () { document.querySelectorAll('[data-chart]').forEach(function (el) { setEmpty(el.getAttribute('data-chart'), 'Charts could not be loaded'); }); };
        document.head.appendChild(s);
    }
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', boot) : boot();
})();
</script>
