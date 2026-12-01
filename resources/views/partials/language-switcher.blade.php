{{-- Language switcher (Phase 8). Posts to language.switch; saved on the user (or the session for guests).
     $m24LangClass — button classes; $m24LangFloating — fixed bottom-left pill for guest pages. --}}
@php $m24Cur = app()->getLocale(); $m24Locales = config('preferences.locales'); @endphp
@if ($m24LangFloating ?? false)
<div class="m24-lang-floating btn-group" role="group" aria-label="{{ __('Language') }}">
    @foreach ($m24Locales as $code => $label)
    <form method="POST" action="{{ route('language.switch', $code) }}" class="d-inline">@csrf
        <button type="submit" class="btn btn-sm {{ $code === $m24Cur ? 'btn-primary' : 'btn-light' }}" lang="{{ $code }}" @if ($code === $m24Cur) aria-current="true" @endif title="{{ $label }}">{{ strtoupper($code) }}</button>
    </form>
    @endforeach
</div>
@else
<div class="dropdown">
    <button type="button" class="{{ $m24LangClass ?? 'btn btn-icon btn-md btn-zoom' }} m24-lang-toggle" data-bs-toggle="dropdown" aria-expanded="false"
            aria-label="{{ __('Language') }}: {{ $m24Locales[$m24Cur] ?? $m24Cur }}" title="{{ __('Language') }}">
        <span class="m24-lang-code">{{ strtoupper($m24Cur) }}</span>
    </button>
    <div class="dropdown-menu dropdown-menu-end">
        <h6 class="dropdown-header">{{ __('Language') }}</h6>
        @foreach ($m24Locales as $code => $label)
        <form method="POST" action="{{ route('language.switch', $code) }}">@csrf
            <button type="submit" class="dropdown-item d-flex justify-content-between align-items-center gap-3 {{ $code === $m24Cur ? 'active' : '' }}" lang="{{ $code }}" @if ($code === $m24Cur) aria-current="true" @endif>
                <span>{{ $label }}</span><small class="text-soft">{{ strtoupper($code) }}</small>
            </button>
        </form>
        @endforeach
        @auth
        <div class="dropdown-divider"></div>
        <a class="dropdown-item" href="{{ route('preferences.edit') }}"><em class="icon ni ni-setting"></em> {{ __('Preferences') }}</a>
        @endauth
    </div>
</div>
@endif
