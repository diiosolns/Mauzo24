{{-- Theme switcher behaviour. Include once per page, before </body>. --}}
<script>
(function () {
    'use strict';
    var root = document.documentElement;
    var order = ['auto', 'light', 'dark'];
    var meta = {
        auto: { icon: 'ni-monitor', label: @json(__('System')), title: @json(__('Theme: system (follows your device). Click for light.')) },
        light: { icon: 'ni-sun', label: @json(__('Light')), title: @json(__('Theme: light. Click for dark.')) },
        dark: { icon: 'ni-moon', label: @json(__('Dark')), title: @json(__('Theme: dark. Click for system.')) }
    };
    var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    function pref() { var p = root.getAttribute('data-m24-theme-pref') || 'auto'; return order.indexOf(p) < 0 ? 'auto' : p; }
    function render() {
        var m = meta[pref()];
        document.querySelectorAll('[data-m24-theme-toggle]').forEach(function (btn) {
            btn.title = m.title;
            btn.setAttribute('aria-label', m.title);
            var icon = btn.querySelector('[data-m24-theme-icon]');
            if (icon) { icon.className = 'icon ni ' + m.icon; }
            var label = btn.querySelector('[data-m24-theme-label]');
            if (label) { label.textContent = m.label; }
        });
    }
    function apply(p, animate) {
        var dark = p === 'dark' || (p === 'auto' && mq && mq.matches);
        var before = root.getAttribute('data-m24-theme');
        if (animate) { root.classList.add('m24-theme-animating'); setTimeout(function () { root.classList.remove('m24-theme-animating'); }, 300); }
        root.setAttribute('data-m24-theme', dark ? 'dark' : 'light');
        root.setAttribute('data-m24-theme-pref', p);
        render();
        if (before !== root.getAttribute('data-m24-theme')) {
            window.dispatchEvent(new CustomEvent('m24:themechange', { detail: { theme: dark ? 'dark' : 'light', preference: p } }));
        }
    }
    // Charts (Chart.js, theme bundle) follow the theme: text and grid colours, existing charts updated in place.
    function chartDefaults() {
        if (!window.Chart || !window.Chart.defaults) { return; }
        var dark = root.getAttribute('data-m24-theme') === 'dark';
        window.Chart.defaults.color = dark ? '#a3b1c6' : '#6b7280';
        window.Chart.defaults.borderColor = dark ? 'rgba(255,255,255,.08)' : 'rgba(0,0,0,.08)';
        var inst = window.Chart.instances || {};
        Object.keys(inst).forEach(function (k) {
            var c = inst[k];
            if (!c || !c.options || c.canvas && c.canvas.closest && c.canvas.closest('.m24d')) { return; } // dashboard redraws itself
            Object.values(c.options.scales || {}).forEach(function (sc) {
                if (sc.ticks) { sc.ticks.color = window.Chart.defaults.color; }
                if (sc.grid) { sc.grid.color = window.Chart.defaults.borderColor; }
            });
            if (c.options.plugins && c.options.plugins.legend && c.options.plugins.legend.labels) { c.options.plugins.legend.labels.color = window.Chart.defaults.color; }
            c.update('none');
        });
    }
    window.addEventListener('m24:themechange', chartDefaults);
    window.addEventListener('load', chartDefaults);
    chartDefaults();

    window.m24Theme = {
        get: pref,
        set: function (p) {
            try { localStorage.setItem('m24-theme', p); localStorage.removeItem('m24-dashboard-theme'); } catch (e) {}
            apply(p, true);
            @auth
            // Save on the account so every device opens in the same theme.
            var t = document.querySelector('meta[name="csrf-token"]');
            fetch(@json(route('preferences.theme')), { method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': t ? t.content : @json(csrf_token()) },
                body: JSON.stringify({ theme: p }) }).catch(function () {});
            @endauth
        }
    };
    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('[data-m24-theme-toggle]') : null;
        if (!btn) { return; }
        e.preventDefault();
        window.m24Theme.set(order[(order.indexOf(pref()) + 1) % order.length]);
    });
    if (mq) {
        var onChange = function () { if (pref() === 'auto') { apply('auto', true); } };
        mq.addEventListener ? mq.addEventListener('change', onChange) : mq.addListener(onChange);
    }
    // Keep several open tabs in sync.
    window.addEventListener('storage', function (e) { if (e.key === 'm24-theme' && e.newValue) { apply(e.newValue, true); } });
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', render) : render();
})();
</script>
