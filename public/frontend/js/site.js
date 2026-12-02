/* Mauzo24 marketing site: mobile menu, sticky header shadow, billing-period toggle, reveal on scroll. */
(function () {
    'use strict';
    document.documentElement.classList.remove('no-js');

    var header = document.querySelector('.site-header');
    var toggle = document.querySelector('.nav-toggle');
    if (toggle && header) {
        toggle.addEventListener('click', function () {
            var open = header.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
    var onScroll = function () { if (header) header.classList.toggle('scrolled', window.scrollY > 8); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Billing period toggle: every [data-cycle-show] element shows only for the selected cycle.
    document.querySelectorAll('[data-billing]').forEach(function (group) {
        var root = group.closest('[data-pricing]') || document;
        var apply = function (cycle) {
            group.querySelectorAll('button[data-cycle]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.cycle === cycle ? 'true' : 'false'); });
            root.querySelectorAll('[data-cycle-show]').forEach(function (el) { el.hidden = el.dataset.cycleShow !== cycle; });
            root.querySelectorAll('a[data-plan-link]').forEach(function (a) {
                try { var u = new URL(a.href); u.searchParams.set('cycle', cycle); a.href = u.toString(); } catch (e) { /* keep link */ }
            });
        };
        group.addEventListener('click', function (e) {
            var b = e.target.closest('button[data-cycle]');
            if (b) apply(b.dataset.cycle);
        });
        var first = group.querySelector('button[aria-pressed="true"]') || group.querySelector('button[data-cycle]');
        if (first) apply(first.dataset.cycle);
    });

    // Fade sections in as they scroll into view.
    var items = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
        }, { rootMargin: '0px 0px -8% 0px' });
        items.forEach(function (el) { io.observe(el); });
    } else {
        items.forEach(function (el) { el.classList.add('in'); });
    }
})();
