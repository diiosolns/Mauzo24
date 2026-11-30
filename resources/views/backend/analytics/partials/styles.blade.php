<script>
    // Apply the saved dashboard theme before paint (auto = follow the OS).
    (function () {
        var pref = 'auto';
        try { pref = localStorage.getItem('m24-dashboard-theme') || 'auto'; } catch (e) {}
        var dark = pref === 'dark' || (pref === 'auto' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-m24-theme', dark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-m24-theme-pref', pref);
    })();
</script>
<style>
    /* Phase 4 dashboard: tokens for light and dark themes. The theme attribute is
       set on <html> by the dashboard script (auto = follows the OS setting). */
    :root {
        --m24d-bg: #f5f6fa; --m24d-card: #ffffff; --m24d-border: #e5e9f2; --m24d-text: #364a63; --m24d-soft: #8091a7;
        --m24d-primary: #5f38f9; --m24d-success: #1ee0ac; --m24d-info: #09c2de; --m24d-warning: #f4bd0e; --m24d-danger: #e85347; --m24d-purple: #816bff;
        --m24d-grid: rgba(128, 145, 167, .15); --m24d-shadow: 0 1px 3px rgba(43, 55, 72, .07);
    }
    html[data-m24-theme="dark"] {
        --m24d-bg: #0f1622; --m24d-card: #18212f; --m24d-border: #2a3446; --m24d-text: #dbe2ee; --m24d-soft: #8a9bb3;
        --m24d-grid: rgba(138, 155, 179, .14); --m24d-shadow: 0 1px 3px rgba(0, 0, 0, .4);
    }
    html[data-m24-theme="dark"] body, html[data-m24-theme="dark"] .nk-content, html[data-m24-theme="dark"] .nk-wrap { background: var(--m24d-bg) !important; color: var(--m24d-text); }
    html[data-m24-theme="dark"] .nk-header { background: var(--m24d-card) !important; border-color: var(--m24d-border) !important; }
    html[data-m24-theme="dark"] .nk-header, html[data-m24-theme="dark"] .nk-header a, html[data-m24-theme="dark"] .nk-block-title,
    html[data-m24-theme="dark"] .nk-content h1, html[data-m24-theme="dark"] .nk-content h2, html[data-m24-theme="dark"] .nk-content h6 { color: var(--m24d-text); }
    html[data-m24-theme="dark"] .modal-content, html[data-m24-theme="dark"] .form-select, html[data-m24-theme="dark"] .form-control {
        background-color: var(--m24d-card); color: var(--m24d-text); border-color: var(--m24d-border); }
    html[data-m24-theme="dark"] .btn-light { background: #243045; border-color: #2f3b52; color: var(--m24d-text); }
    html[data-m24-theme="dark"] .text-soft { color: var(--m24d-soft) !important; }
    html[data-m24-theme="dark"] .nk-footer { background: var(--m24d-bg) !important; border-color: var(--m24d-border) !important; }
    html[data-m24-theme="dark"] .select2-container--default .select2-selection--single,
    html[data-m24-theme="dark"] .select2-dropdown { background: var(--m24d-card); border-color: var(--m24d-border); color: var(--m24d-text); }

    .m24d { color: var(--m24d-text); }
    .m24d-section-title { font-size: .75rem; letter-spacing: .06em; text-transform: uppercase; color: var(--m24d-soft); margin: .25rem 0 .6rem; }
    .m24d-card { background: var(--m24d-card); border: 1px solid var(--m24d-border); border-radius: 10px; padding: 1rem 1.1rem; box-shadow: var(--m24d-shadow); color: var(--m24d-text); }
    .m24d-card-title { font-size: .95rem; margin-bottom: .75rem; color: var(--m24d-text); display: flex; align-items: center; gap: .35rem; flex-wrap: wrap; }
    .m24d-kpi { cursor: help; }
    .m24d-kpi-label { font-size: .75rem; color: var(--m24d-soft); text-transform: uppercase; letter-spacing: .04em; }
    .m24d-kpi-value { font-size: clamp(1.05rem, 1.6vw, 1.4rem); font-weight: 700; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .m24d-kpi-sub { font-size: .75rem; color: var(--m24d-soft); display: flex; gap: .35rem; align-items: center; flex-wrap: wrap; margin-top: .15rem; }
    .m24d-icon { width: 38px; height: 38px; flex: 0 0 38px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; }
    .m24d-tone-primary { background: rgba(95, 56, 249, .12); color: var(--m24d-primary); }
    .m24d-tone-success { background: rgba(30, 224, 172, .14); color: #0fac81; }
    .m24d-tone-info { background: rgba(9, 194, 222, .13); color: #0797ad; }
    .m24d-tone-warning { background: rgba(244, 189, 14, .16); color: #b88b00; }
    .m24d-tone-danger { background: rgba(232, 83, 71, .13); color: var(--m24d-danger); }
    .m24d-tone-purple { background: rgba(129, 107, 255, .14); color: var(--m24d-purple); }
    .m24d-badge { display: inline-flex; align-items: center; gap: 2px; font-size: .7rem; font-weight: 600; padding: 1px 6px; border-radius: 20px; }
    .m24d-up { background: rgba(30, 224, 172, .15); color: #0c9b74; }
    .m24d-down { background: rgba(232, 83, 71, .14); color: var(--m24d-danger); }
    .m24d-flat { background: rgba(128, 145, 167, .15); color: var(--m24d-soft); }
    .m24d-chip { display: inline-flex; align-items: center; gap: .3rem; background: rgba(95, 56, 249, .08); color: var(--m24d-primary); border-radius: 20px; padding: 3px 10px; font-size: .8rem; }
    .m24d-chip-info { background: rgba(9, 194, 222, .1); color: #0797ad; }
    .m24d-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
    .m24d-tabs { display: inline-flex; background: rgba(128, 145, 167, .1); border-radius: 8px; padding: 3px; flex-wrap: wrap; }
    .m24d-tabs button { border: 0; background: transparent; color: var(--m24d-soft); font-size: .8rem; padding: 4px 10px; border-radius: 6px; }
    .m24d-tabs button.active { background: var(--m24d-card); color: var(--m24d-text); box-shadow: var(--m24d-shadow); font-weight: 600; }
    .m24d-chart { position: relative; height: 260px; }
    .m24d-chart-lg { height: 320px; }
    .m24d-chart canvas { opacity: 0; transition: opacity .25s; }
    .m24d-chart.ready canvas { opacity: 1; }
    .m24d-chart.ready .m24d-skeleton, .m24d-chart.empty .m24d-skeleton { display: none; }
    .m24d-chart.empty canvas { display: none; }
    .m24d-skeleton { position: absolute; inset: 0; border-radius: 8px; background: linear-gradient(90deg, rgba(128,145,167,.08) 25%, rgba(128,145,167,.18) 50%, rgba(128,145,167,.08) 75%); background-size: 200% 100%; animation: m24dShimmer 1.2s infinite; }
    .m24d-chart.loading::after { content: ''; position: absolute; inset: 0; background: rgba(128, 145, 167, .08); border-radius: 8px; }
    @keyframes m24dShimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
    .m24d-empty { text-align: center; color: var(--m24d-soft); padding: 2.2rem 1rem; }
    .m24d-empty .ni { font-size: 2rem; opacity: .5; display: block; margin-bottom: .35rem; }
    .m24d-row { display: flex; justify-content: space-between; gap: .75rem; font-size: .85rem; padding: .35rem 0; border-bottom: 1px dashed var(--m24d-border); }
    .m24d-row:last-of-type { border-bottom: 0; }
    .m24d-row > span:first-child { min-width: 0; }
    .m24d-insight { border-left-width: 4px; }
    .m24d-insight-ok { border-left-color: var(--m24d-success); }
    .m24d-insight-warning { border-left-color: var(--m24d-warning); }
    .m24d-insight-danger { border-left-color: var(--m24d-danger); }
    .m24d-table { color: var(--m24d-text); --bs-table-bg: transparent; font-size: .85rem; }
    .m24d-table th { color: var(--m24d-soft); font-weight: 500; font-size: .75rem; text-transform: uppercase; border-bottom-color: var(--m24d-border); }
    .m24d-table td { border-bottom-color: var(--m24d-border); vertical-align: middle; }
    .m24d-status { font-size: .72rem; padding: 2px 8px; border-radius: 20px; white-space: nowrap; }
    .m24d-status-paid { background: rgba(30, 224, 172, .15); color: #0c9b74; }
    .m24d-status-partial { background: rgba(244, 189, 14, .18); color: #9a7400; }
    .m24d-status-unpaid { background: rgba(232, 83, 71, .14); color: var(--m24d-danger); }
    .m24d-loading { position: fixed; inset: 0; background: rgba(15, 22, 34, .25); display: none; align-items: center; justify-content: center; z-index: 1900; }
    .m24d-loading.show { display: flex; }
    .min-w-0 { min-width: 0; }
    @media (max-width: 575.98px) {
        .m24d-card { padding: .8rem; }
        .m24d-chart { height: 220px; }
        .m24d-chart-lg { height: 260px; }
        .m24d-kpi .m24d-icon { display: none; }
        .m24d-kpi-value { white-space: normal; overflow-wrap: anywhere; font-size: 1.05rem; }
    }
</style>
