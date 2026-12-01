{{-- Empty state (Phase 8): $icon, $title, $text, optional $action = [label, url]. --}}
<div class="m24-empty">
    <em class="icon ni {{ $icon ?? 'ni-inbox' }}" aria-hidden="true"></em>
    <div class="fw-bold text-dark">{{ $title ?? __('Nothing here yet') }}</div>
    @if (!empty($text))<div class="small mt-1">{{ $text }}</div>@endif
    @if (!empty($action))<a href="{{ $action[1] }}" class="btn btn-sm btn-primary mt-3">{{ $action[0] }}</a>@endif
</div>
