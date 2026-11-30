{{-- Shared Phase 2 component styles (platform + business layouts). --}}
<style>
        .m24-kpi .icon-wrap { width: 44px; height: 44px; border-radius: 10px; display:flex; align-items:center; justify-content:center; font-size: 1.35rem; }
        .m24-kpi .value { font-size: 1.45rem; font-weight: 700; line-height: 1.2; }
        .m24-kpi .label { font-size: .8rem; color: #8091a7; text-transform: uppercase; letter-spacing: .4px; }
        .m24-chart { position: relative; height: 280px; }
        .m24-empty { padding: 2.5rem 1rem; text-align: center; color: #8091a7; }
        .m24-empty .ni { font-size: 2.5rem; opacity: .5; display:block; margin-bottom: .5rem; }
        .m24-modal-backdrop { position: fixed; inset: 0; background: rgba(16, 25, 36, .55); z-index: 2000; display: none; align-items: center; justify-content: center; padding: 16px; }
        .m24-modal-backdrop.show { display: flex; }
        .m24-modal { max-width: 460px; width: 100%; }
</style>
