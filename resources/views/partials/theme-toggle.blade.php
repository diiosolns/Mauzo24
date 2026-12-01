{{-- Theme switcher: cycles Auto → Light → Dark.
     Params (always pass explicitly; names are prefixed so page variables cannot leak in):
     $m24ToggleClass — button classes, $m24ToggleLabel — show the text label. --}}
<button type="button" class="{{ $m24ToggleClass ?? 'btn btn-md btn-icon btn-zoom' }} m24-theme-toggle" data-m24-theme-toggle
        title="{{ __('Theme: system (follows your device). Click for light.') }}" aria-label="{{ __('Switch colour theme') }}">
    <em class="icon ni ni-monitor" data-m24-theme-icon></em>@if ($m24ToggleLabel ?? false)<span class="m24-theme-label" data-m24-theme-label>{{ __('System') }}</span>@endif
</button>
