@foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'] as $key => $tone)
    @if (session($key))
        <div class="alert alert-{{ $tone }} alert-dismissible fade show" role="alert">
            {{ session($key) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
        </div>
    @endif
@endforeach
@if (session('reset_link'))
    <div class="alert alert-warning" role="alert">
        <div class="fw-bold mb-1">{{ __('One-time access reset link (valid 60 minutes, shown only once)') }}</div>
        <div class="input-group">
            <input type="text" class="form-control" readonly value="{{ session('reset_link') }}" id="resetLinkField">
            <button class="btn btn-outline-dark" type="button" onclick="navigator.clipboard && navigator.clipboard.writeText(document.getElementById('resetLinkField').value); this.textContent='Copied';">{{ __('Copy') }}</button>
        </div>
        <div class="small mt-1">{{ __('Share it only with the verified account holder (e.g. by phone call or SMS to the registered number).') }}</div>
    </div>
@endif
@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
