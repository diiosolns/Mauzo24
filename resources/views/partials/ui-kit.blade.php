{{--
  Phase 8 — shared interface behaviour for every signed-in layout (legacy backend, business and platform).
    • toasts for flash messages (skipped when the page already shows the same alert)
    • loading state on submitted forms (button disabled + spinner; restored on back navigation)
    • searchable selects: <select data-searchable> (Select2, theme aware; native change events still fire)
    • global search dropdown (#m24GlobalSearch), "/" focuses it; ↑/↓/Enter/Escape keyboard support
  Opt out per form with data-no-loading, per select with data-no-search.
--}}
@php
    $m24Toasts = [];
    foreach (['success' => 'success', 'status' => 'success', 'info' => 'info'] as $k => $tone) {
        $v = session($k);
        if (is_string($v) && $v !== '' && ! in_array($v, ['password-updated', 'profile-updated', 'verification-link-sent'], true)) {
            $m24Toasts[] = ['tone' => $tone, 'text' => $v];
        }
    }
@endphp
<style>
.m24-skip-link{position:absolute;left:-9999px;top:8px;z-index:2000;padding:.5rem 1rem;border-radius:.375rem;background:var(--bs-primary,#2563eb);color:#fff}
.m24-skip-link:focus{left:8px;color:#fff}
.m24-toasts{position:fixed;top:76px;right:16px;z-index:1090;display:flex;flex-direction:column;gap:.5rem;max-width:min(380px,calc(100vw - 32px))}
.m24-toast{display:flex;gap:.6rem;align-items:flex-start;padding:.7rem .9rem;border-radius:.5rem;background:var(--m24-surface,#fff);color:var(--m24-text,#1f2937);
  border:1px solid var(--m24-border,rgba(0,0,0,.08));border-left:4px solid var(--m24-toast-accent,#16a34a);box-shadow:0 8px 24px rgba(0,0,0,.14);
  opacity:0;transform:translateY(-6px);transition:opacity .2s ease,transform .2s ease}
.m24-toast.show{opacity:1;transform:none}
.m24-toast[data-tone=info]{--m24-toast-accent:#0284c7}.m24-toast[data-tone=danger]{--m24-toast-accent:#dc2626}.m24-toast[data-tone=warning]{--m24-toast-accent:#d97706}
.m24-toast .btn-close{margin-left:auto;flex:0 0 auto}
html[data-m24-theme=dark] .m24-toast .btn-close{filter:invert(1) grayscale(100%) brightness(200%)}
.m24-btn-loading{position:relative;pointer-events:none;opacity:.8}
.m24-btn-loading::after{content:"";display:inline-block;width:1em;height:1em;margin-left:.5em;vertical-align:-.15em;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:m24spin .7s linear infinite}
@keyframes m24spin{to{transform:rotate(360deg)}}
@media (prefers-reduced-motion:reduce){.m24-btn-loading::after{animation:none}.m24-toast{transition:none}}
.m24-search{position:relative;min-width:0}
.m24-search .form-control{padding-left:2.1rem}
.m24-search .m24-search-icon{position:absolute;left:.65rem;top:50%;transform:translateY(-50%);opacity:.6;pointer-events:none}
.m24-search-results{max-height:min(60vh,460px);overflow-y:auto}
.m24-search-results .m24-sr-group{font-size:.7rem;text-transform:uppercase;letter-spacing:.04em;opacity:.7;padding:.5rem .9rem .2rem}
.m24-search-results a{display:flex;gap:.6rem;align-items:center;padding:.45rem .9rem;color:inherit;text-decoration:none;min-width:0}
.m24-search-results a .m24-sr-text{min-width:0}
.m24-search-results a .m24-sr-text span{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.m24-search-results a[aria-selected=true],.m24-search-results a:hover{background:var(--m24-surface-2,rgba(37,99,235,.08))}
.m24-search-results .m24-sr-empty{padding:.8rem .9rem;opacity:.75}
.m24-lang-code{font-weight:700;font-size:.78rem;letter-spacing:.03em}
.m24-lang-floating{position:fixed;left:16px;bottom:16px;z-index:1050;box-shadow:0 2px 8px rgba(0,0,0,.15);border-radius:.375rem}
.m24-lang-floating form+form .btn{border-top-left-radius:0;border-bottom-left-radius:0}
.m24-lang-floating form:first-child .btn{border-top-right-radius:0;border-bottom-right-radius:0}
.m24-breadcrumb{font-size:.8rem;margin-bottom:.35rem}
.m24-breadcrumb .breadcrumb{margin:0;flex-wrap:wrap}
:focus-visible{outline:2px solid var(--bs-primary,#2563eb);outline-offset:2px}
/* Responsive guards: no page-level horizontal scroll from wide tables or long words. */
.nk-content img{max-width:100%;height:auto}
.nk-content .card-body{overflow-wrap:anywhere}
.nk-content table{overflow-wrap:normal}
.select2-container{max-width:100%}
html[data-m24-theme=dark] .select2-container--default .select2-selection--single,
html[data-m24-theme=dark] .select2-container--default .select2-selection--multiple,
html[data-m24-theme=dark] .select2-dropdown{background:var(--m24-surface,#18212f);border-color:var(--m24-border,#334155);color:var(--m24-text,#e5e7eb)}
html[data-m24-theme=dark] .select2-container--default .select2-selection--single .select2-selection__rendered{color:var(--m24-text,#e5e7eb)}
html[data-m24-theme=dark] .select2-search__field{background:var(--m24-surface-2,#1f2a3b);color:var(--m24-text,#e5e7eb);border-color:var(--m24-border,#334155)}
html[data-m24-theme=dark] .select2-container--default .select2-results__option--highlighted[aria-selected]{background:var(--bs-primary,#2563eb);color:#fff}
html[data-m24-theme=dark] .select2-container--default .select2-results__option[aria-selected=true]{background:var(--m24-surface-3,#263246)}
.select2-container .select2-selection--single{height:calc(1.5em + .75rem + 2px)}
.select2-container .select2-selection--single .select2-selection__rendered{line-height:calc(1.5em + .75rem)}
.select2-container .select2-selection--single .select2-selection__arrow{height:calc(1.5em + .75rem)}
</style>
<div class="m24-toasts" id="m24Toasts" role="status" aria-live="polite" aria-atomic="false"></div>
<script>
window.M24 = window.M24 || {};
(function (M24) {
    var T = {
        close: @json(__('Close')), searching: @json(__('Searching…')), all: @json(__('See all results')),
        min: @json(__('Type at least 2 characters')), failed: @json(__('Search is not available right now.'))
    };

    // ── Toasts ────────────────────────────────────────────────────────────────
    M24.toast = function (text, tone, ms) {
        var box = document.getElementById('m24Toasts'); if (!box || !text) return;
        var el = document.createElement('div');
        el.className = 'm24-toast'; el.dataset.tone = tone || 'success';
        el.setAttribute('role', tone === 'danger' ? 'alert' : 'status');
        var span = document.createElement('div'); span.textContent = text; el.appendChild(span);
        var x = document.createElement('button'); x.type = 'button'; x.className = 'btn-close btn-sm'; x.setAttribute('aria-label', T.close);
        x.onclick = function () { el.remove(); }; el.appendChild(x);
        box.appendChild(el);
        requestAnimationFrame(function () { el.classList.add('show'); });
        setTimeout(function () { el.classList.remove('show'); setTimeout(function () { el.remove(); }, 250); }, ms || 5000);
    };
    var flashes = @json($m24Toasts);
    document.addEventListener('DOMContentLoaded', function () {
        flashes.forEach(function (f) {
            var shown = Array.prototype.some.call(document.querySelectorAll('.alert'), function (a) { return a.textContent.indexOf(f.text) !== -1; });
            if (!shown) M24.toast(f.text, f.tone);
        });
    });

    // ── Loading state on form submit ─────────────────────────────────────────
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || !(form instanceof HTMLFormElement) || form.hasAttribute('data-no-loading')) return;
        if ((form.getAttribute('method') || 'get').toLowerCase() === 'get' && !form.hasAttribute('data-loading')) return;
        var btn = e.submitter || form.querySelector('button[type=submit],input[type=submit]');
        if (!btn || btn.classList.contains('m24-btn-loading')) return;
        // Keep the clicked button's name/value (disabled buttons are not submitted).
        if (btn.name) { var h = document.createElement('input'); h.type = 'hidden'; h.name = btn.name; h.value = btn.value; h.dataset.m24Clone = '1'; form.appendChild(h); }
        btn.classList.add('m24-btn-loading'); btn.setAttribute('aria-busy', 'true');
        setTimeout(function () { btn.disabled = true; }, 0);
        // Downloads / new tabs do not navigate away: restore the button.
        if (form.target === '_blank' || form.hasAttribute('data-download')) setTimeout(function () { reset(btn); }, 4000);
    });
    function reset(btn) { btn.classList.remove('m24-btn-loading'); btn.removeAttribute('aria-busy'); btn.disabled = false; }
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('.m24-btn-loading').forEach(reset);
        document.querySelectorAll('input[data-m24-clone]').forEach(function (i) { i.remove(); });
    });

    // ── Searchable selects (Select2) ─────────────────────────────────────────
    M24.searchable = function (root) {
        var $ = window.jQuery; if (!$ || !$.fn.select2) return;
        $(root || document).find('select').each(function () {
            var s = this;
            if (s.multiple || s.hasAttribute('data-no-search') || $(s).hasClass('select2-hidden-accessible') || $(s).hasClass('js-select2')) return;
            if (!s.hasAttribute('data-searchable')) return;   // opt-in: legacy pages bind native change events
            var modal = $(s).closest('.modal');
            // Select2 triggers jQuery events only: re-dispatch a native change for addEventListener code.
            $(s).on('select2:select select2:unselect select2:clear', function () { s.dispatchEvent(new Event('change', { bubbles: true })); });
            $(s).select2({ width: '100%', dropdownParent: modal.length ? modal : $(document.body),
                language: { noResults: function () { return @json(__('No results')); }, searching: function () { return T.searching; } } });
            // Select2 hides the original; keep its label working for screen readers and clicks.
            if (s.id) {
                var lbl = document.querySelector('label[for="' + s.id + '"]');
                if (lbl) { lbl.id = lbl.id || s.id + '-m24lbl'; $(s).next('.select2').find('.select2-selection').attr('aria-labelledby', lbl.id); }
            }
        });
    };
    window.addEventListener('load', function () { M24.searchable(document); });

    // Theme selects (Choices.js via NioApp.Select): translate its built-in texts.
    var CH = { noResultsText: @json(__('No results')), noChoicesText: @json(__('No choices to choose from')), itemSelectText: '',
        loadingText: @json(__('Loading…')), removeItem: @json(__('Remove item')) };
    if (window.Choices && window.Choices.defaults && window.Choices.defaults.options) {
        Object.assign(window.Choices.defaults.options, { noResultsText: CH.noResultsText, noChoicesText: CH.noChoicesText, itemSelectText: '', loadingText: CH.loadingText });
    }
    function fixChoices(root) {
        (root.querySelectorAll ? root : document).querySelectorAll('.choices__button').forEach(function (b) {
            if (b.textContent === 'Remove item') { b.textContent = CH.removeItem; }
            var a = b.getAttribute('aria-label'); if (a && a.indexOf('Remove item') === 0) { b.setAttribute('aria-label', CH.removeItem + a.slice(11)); }
        });
    }
    if (window.MutationObserver) {
        new MutationObserver(function (ms) { ms.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) fixChoices(n.parentNode || n); }); }); })
            .observe(document.documentElement, { childList: true, subtree: true });
    }
    document.addEventListener('shown.bs.modal', function (e) { M24.searchable(e.target); });

    // ── Global search ────────────────────────────────────────────────────────
    function initSearch() {
        var input = document.getElementById('m24GlobalSearch'), out = document.getElementById('m24SearchResults');
        if (!input || !out) return;
        var timer = null, ctrl = null, active = -1;
        function links() { return out.querySelectorAll('a[data-sr]'); }
        function mark(i) { var l = links(); l.forEach(function (a, j) { a.setAttribute('aria-selected', j === i ? 'true' : 'false'); }); active = i; if (l[i]) { l[i].scrollIntoView({ block: 'nearest' }); input.setAttribute('aria-activedescendant', l[i].id); } }
        function msg(t) { out.innerHTML = ''; var d = document.createElement('div'); d.className = 'm24-sr-empty'; d.textContent = t; out.appendChild(d); }
        function render(data) {
            out.innerHTML = ''; active = -1; input.removeAttribute('aria-activedescendant');
            if (!data.groups.length) { msg(data.empty || T.min); return; }
            var n = 0;
            data.groups.forEach(function (g) {
                var h = document.createElement('div'); h.className = 'm24-sr-group'; h.textContent = g.label; h.setAttribute('role', 'presentation'); out.appendChild(h);
                g.items.forEach(function (it) {
                    var a = document.createElement('a'); a.href = it.url; a.dataset.sr = '1'; a.id = 'm24sr' + (n++); a.setAttribute('role', 'option');
                    var i = document.createElement('em'); i.className = 'icon ni ' + it.icon + ' text-primary'; i.setAttribute('aria-hidden', 'true');
                    var t = document.createElement('div'); t.className = 'm24-sr-text';
                    var a1 = document.createElement('span'); a1.className = 'fw-medium'; a1.textContent = it.title;
                    var a2 = document.createElement('span'); a2.className = 'small text-soft'; a2.textContent = it.subtitle;
                    t.appendChild(a1); t.appendChild(a2); a.appendChild(i); a.appendChild(t); out.appendChild(a);
                });
            });
            var all = document.createElement('a'); all.href = data.all_url; all.dataset.sr = '1'; all.id = 'm24sr' + n; all.setAttribute('role', 'option');
            all.className = 'border-top justify-content-center fw-medium'; all.textContent = T.all; out.appendChild(all);
        }
        function run() {
            var q = input.value.trim();
            if (q.length < 2) { msg(T.min); return; }
            if (ctrl) ctrl.abort(); ctrl = window.AbortController ? new AbortController() : null;
            msg(T.searching);
            fetch(input.dataset.url + '?json=1&q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined })
                .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                .then(render).catch(function (e) { if (e.name !== 'AbortError') msg(T.failed); });
        }
        input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(run, 250); });
        input.addEventListener('keydown', function (e) {
            var l = links();
            if (e.key === 'ArrowDown') { e.preventDefault(); mark(Math.min(active + 1, l.length - 1)); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); mark(Math.max(active - 1, 0)); }
            else if (e.key === 'Enter') { e.preventDefault(); if (l[active]) { location.href = l[active].href; } else if (input.value.trim().length >= 2) { location.href = input.dataset.url + '?q=' + encodeURIComponent(input.value.trim()); } }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
            var t = e.target; if (t.closest && t.closest('input,textarea,select,[contenteditable=true]')) return;
            e.preventDefault();
            var toggle = document.querySelector('[data-m24-search-toggle]:not(.d-none)') || document.querySelector('[data-m24-search-toggle]');
            if (toggle && window.bootstrap) { window.bootstrap.Dropdown.getOrCreateInstance(toggle).show(); }
            setTimeout(function () { input.focus(); }, 50);
        });
        document.addEventListener('shown.bs.dropdown', function (e) { if (e.target.hasAttribute && e.target.hasAttribute('data-m24-search-toggle')) setTimeout(function () { input.focus(); }, 30); });
    }
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', initSearch) : initSearch();
})(window.M24);
</script>
