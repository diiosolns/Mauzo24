{{-- One KPI card. $key, $label, $icon, $tone, $value (formatted), $hint (definition, tooltip), $sub (context line), $growth (?float), $na (not applicable) --}}
<div class="col-6 col-md-4 col-xl-3">
    <div class="m24d-card m24d-kpi h-100" data-kpi="{{ $key }}" title="{{ $hint }}">
        <div class="d-flex align-items-start gap-2">
            <span class="m24d-icon m24d-tone-{{ $tone }}"><em class="icon ni {{ $icon }}"></em></span>
            <div class="flex-grow-1 min-w-0">
                <div class="m24d-kpi-label">{{ $label }}</div>
                <div class="m24d-kpi-value" data-value>{{ ($na ?? false) ? '—' : $value }}</div>
                <div class="m24d-kpi-sub">
                    @if ($na ?? false)
                        <span class="text-soft">{{ __('Not part of the selected filters') }}</span>
                    @else
                        @isset($growth)
                            @if ($growth !== null)
                                <span class="m24d-badge {{ $growth >= 0 ? 'm24d-up' : 'm24d-down' }}" title="{{ __('Compared with the previous period of the same length') }}">
                                    <em class="icon ni {{ $growth >= 0 ? 'ni-arrow-up' : 'ni-arrow-down' }}"></em>{{ \App\Support\Prefs::number(abs($growth), 1) }}%
                                </span>
                            @else
                                <span class="m24d-badge m24d-flat" title="{{ __('No data in the previous period') }}">{{ __('new') }}</span>
                            @endif
                        @endisset
                        <span>{{ $sub ?? '' }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
