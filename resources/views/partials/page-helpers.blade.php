{{-- Small cross-page helpers for the legacy backend pages. --}}
<script>
(function () {
    // ?add=1 (from "/…/add" links) opens the page's add-record modal.
    if (new URLSearchParams(window.location.search).get('add') !== '1') { return; }
    function open() {
        var el = document.getElementById('addModal');
        if (el && window.bootstrap && window.bootstrap.Modal) { window.bootstrap.Modal.getOrCreateInstance(el).show(); }
    }
    document.readyState === 'complete' ? open() : window.addEventListener('load', open);
})();
</script>
