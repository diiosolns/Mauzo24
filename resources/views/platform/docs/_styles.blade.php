@push('styles')
<style>
    .m24-doc { max-width: 920px; line-height: 1.65; font-size: .95rem; }
    .m24-doc h1 { font-size: 1.6rem; margin: 0 0 1rem; }
    .m24-doc h2 { font-size: 1.25rem; margin: 2rem 0 .75rem; padding-top: .5rem; border-top: 1px solid var(--bs-border-color, #e5e9f2); scroll-margin-top: 90px; }
    .m24-doc h3 { font-size: 1.05rem; margin: 1.5rem 0 .5rem; scroll-margin-top: 90px; }
    .m24-doc h4 { font-size: .98rem; margin: 1.25rem 0 .5rem; }
    .m24-doc p, .m24-doc ul, .m24-doc ol { margin-bottom: .85rem; }
    .m24-doc li { margin-bottom: .25rem; }
    .m24-doc code { font-size: .85em; padding: .1em .35em; border-radius: 4px; background: rgba(95, 56, 249, .08); color: inherit; }
    .m24-doc pre { padding: .9rem 1rem; border-radius: 8px; background: #0f1430; color: #e6e8f5; overflow-x: auto; font-size: .82rem; }
    .m24-doc pre code { background: none; padding: 0; color: inherit; }
    .m24-doc blockquote { border-left: 3px solid #5f38f9; padding: .25rem 0 .25rem 1rem; color: var(--bs-secondary-color, #526484); }
    .m24-doc .m24-doc-table { overflow-x: auto; margin-bottom: 1rem; }
    .m24-doc table { font-size: .85rem; }
    .m24-doc table th { white-space: nowrap; }
    .m24-doc-toc { position: sticky; top: 90px; max-height: calc(100vh - 110px); overflow-y: auto; font-size: .85rem; }
    .m24-doc-toc a { display: block; padding: .2rem 0; color: inherit; opacity: .8; }
    .m24-doc-toc a:hover { opacity: 1; color: #5f38f9; }
    .m24-doc-toc .lvl-3 { padding-left: .85rem; font-size: .8rem; }
    html[data-m24-theme="dark"] .m24-doc code { background: rgba(124, 92, 255, .18); }
    html[data-m24-theme="dark"] .m24-doc pre { background: #0b0f1e; border: 1px solid var(--m24-border, #2c3850); }
    html[data-m24-theme="dark"] .m24-doc h2 { border-top-color: var(--m24-border, #2c3850); }
    @media print { .nk-sidebar, .nk-header, .nk-footer, .m24-doc-toc, .m24-doc-actions { display: none !important; } }
</style>
@endpush
