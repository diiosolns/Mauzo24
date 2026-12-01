<div class="m24-empty">
    <em class="icon ni {{ $icon ?? 'ni-inbox' }}"></em>
    <div class="fw-bold text-dark">{{ $title ?? __('Nothing here yet') }}</div>
    @if (!empty($text))<div class="small mt-1">{{ $text }}</div>@endif
</div>
