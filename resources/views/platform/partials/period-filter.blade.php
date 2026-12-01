{{-- Requires $period (App\Support\Platform\Period). Preserves other query params passed in $keep. --}}
<form method="GET" class="row g-2 align-items-end" id="periodFilter">
    @foreach (($keep ?? []) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
    <div class="col-sm-auto">
        <label class="form-label small mb-1" for="periodSelect">{{ __('Period') }}</label>
        <select name="period" id="periodSelect" class="form-select form-select-sm" onchange="document.getElementById('customRange').classList.toggle('d-none', this.value!=='custom'); if(this.value!=='custom') this.form.submit();">
            @foreach (\App\Support\Platform\Period::OPTIONS as $k => $label)
                <option value="{{ $k }}" @selected($period->key === $k)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-auto d-flex gap-2 {{ $period->key === 'custom' ? '' : 'd-none' }}" id="customRange">
        <div><label class="form-label small mb-1">{{ __('From') }}</label><input type="date" name="from" class="form-control form-control-sm" value="{{ $period->from->toDateString() }}"></div>
        <div><label class="form-label small mb-1">{{ __('To') }}</label><input type="date" name="to" class="form-control form-control-sm" value="{{ $period->to->toDateString() }}"></div>
        <div class="align-self-end"><button class="btn btn-sm btn-primary" type="submit">{{ __('Apply') }}</button></div>
    </div>
    <div class="col-sm-auto small text-soft align-self-center">{{ \App\Support\Prefs::date($period->from) }} – {{ \App\Support\Prefs::date($period->to) }}</div>
</form>
