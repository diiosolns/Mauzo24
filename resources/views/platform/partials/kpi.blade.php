{{-- @include('platform.partials.kpi', ['label'=>..., 'value'=>..., 'icon'=>'ni-...', 'tone'=>'primary', 'sub'=>null, 'href'=>null]) --}}
<div class="card card-full h-100 m24-kpi">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="label">{{ $label }}</div>
                <div class="value mt-1">{{ $value }}</div>
                @if (!empty($sub))<div class="small text-soft mt-1">{!! $sub !!}</div>@endif
            </div>
            <div class="icon-wrap text-bg-{{ $tone ?? 'primary' }}-soft"><em class="icon ni {{ $icon }}"></em></div>
        </div>
        @if (!empty($href))<a href="{{ $href }}" class="stretched-link" aria-label="{{ $label }}"></a>@endif
    </div>
</div>
