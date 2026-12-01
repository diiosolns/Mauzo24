{{-- System-wide theme (light / dark / auto). Include inside <head> after the theme's style.css. --}}
<link rel="stylesheet" href="{{ asset('backend/assets/css/mauzo-theme.css') }}?v={{ @filemtime(public_path('backend/assets/css/mauzo-theme.css')) }}">
<script>
    // Applied before first paint so pages never flash in the wrong theme.
    (function () {
        // Signed-in users: the preference saved on their account (same on every device); guests: this browser.
        var pref = @json(auth()->check() ? (\App\Support\Prefs::get()['theme'] ?? 'auto') : null);
        if (!pref) {
            try { pref = localStorage.getItem('m24-theme') || localStorage.getItem('m24-dashboard-theme') || 'auto'; } catch (e) { pref = 'auto'; }
        }
        if (['auto', 'light', 'dark'].indexOf(pref) < 0) { pref = 'auto'; }
        var dark = pref === 'dark' || (pref === 'auto' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-m24-theme', dark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-m24-theme-pref', pref);
    })();
</script>
