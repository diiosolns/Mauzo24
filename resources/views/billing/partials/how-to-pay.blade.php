{{-- Where to pay (Platform → Payment details). $accounts: active PlatformPaymentAccount list; $reference: text to quote. --}}
@if ($accounts->isNotEmpty())
<div class="m24-howtopay">
    <div class="row g-2">
        @foreach ($accounts as $a)
            <div class="col-sm-6">
                <div class="border rounded p-2 h-100">
                    <div class="small text-soft">{{ $a->typeLabel() }} · <span class="fw-medium text-reset">{{ $a->provider }}</span></div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="h5 mb-0" style="letter-spacing:.04em">{{ $a->account_number }}</span>
                        <button type="button" class="btn btn-xs btn-icon btn-light m24-copy" data-copy="{{ $a->account_number }}" title="{{ __('Copy') }}" aria-label="{{ __('Copy') }} {{ $a->account_number }}"><em class="icon ni ni-copy"></em></button>
                    </div>
                    <div class="small">{{ $a->account_name }}@if ($a->branch) · {{ $a->branch }}@endif @if ($a->swift_code) · SWIFT {{ $a->swift_code }}@endif</div>
                    @if ($a->instructions)<div class="small text-soft mt-1" style="white-space:pre-line">{{ $a->instructions }}</div>@endif
                </div>
            </div>
        @endforeach
    </div>
    @if (! empty($reference))<p class="small mt-2 mb-0">{{ __('Use :v1 as the payment reference where you can.', ['v1' => $reference]) }}</p>@endif
</div>
@once
<script>
document.addEventListener('click', function (e) {
    var b = e.target.closest('.m24-copy'); if (!b) return;
    navigator.clipboard && navigator.clipboard.writeText(b.dataset.copy).then(function () { var i = b.querySelector('.icon'); i.className = 'icon ni ni-check'; setTimeout(function () { i.className = 'icon ni ni-copy'; }, 1500); });
});
</script>
@endonce
@endif
