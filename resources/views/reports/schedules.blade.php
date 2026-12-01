@extends('layouts.business')
@section('title', __('Scheduled reports'))
@section('subtitle', __('Reports e-mailed automatically. They run with the permissions of the person who scheduled them.'))
@section('actions')<a href="{{ route('reports.index') }}" class="btn btn-light"><em class="icon ni ni-arrow-left"></em><span>{{ __('Reports') }}</span></a>@endsection
@section('content')
@php $days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday']; @endphp
<div class="row g-gs">
    <div class="col-xl-7">
        <div class="card card-bordered"><div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>{{ __('Report') }}</th><th>{{ __('When') }}</th><th>{{ __('Recipients') }}</th><th>{{ __('Last run') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($schedules as $s)
                    @php $r = app(\App\Reports\ReportRegistry::class)->find($s->report_key); @endphp
                    <tr class="{{ $s->is_active ? '' : 'text-soft' }}">
                        <td>{{ $r ? __($r->title) : $s->report_key }}<div class="small text-soft">{{ config('reports.schedules.periods.'.($s->filters['period'] ?? ''), $s->filters['period'] ?? '') }} · {{ strtoupper($s->format) }} {{ __('· by') }} {{ $s->user->name ?? '—' }}</div></td>
                        <td class="small">{{ $s->describeTiming() }}@if ($s->is_active && $s->next_run_at)<div class="text-soft">{{ __('Next') }} {{ $s->next_run_at->format('d M H:i') }}</div>@else<div><span class="badge text-bg-secondary-soft">{{ __('Paused') }}</span></div>@endif</td>
                        <td class="small text-break">{{ $s->recipients }}</td>
                        <td class="small">{{ $s->last_run_at?->format('d M H:i') ?? '—' }}@if ($s->last_status)<div><span class="badge text-bg-{{ in_array($s->last_status, ['sent', 'queued'], true) ? 'success' : 'danger' }}-soft">{{ $s->last_status }}</span></div>@endif
                            @if ($s->last_error)<div class="text-danger">{{ \Illuminate\Support\Str::limit($s->last_error, 90) }}</div>@endif</td>
                        <td class="text-end text-nowrap">
                            @if ($s->user_id === auth()->id() || $canManage)
                                <form method="POST" action="{{ route('reports.schedules.run', $s->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-light" title="{{ __('Send now') }}">{{ __('Send now') }}</button></form>
                                <form method="POST" action="{{ route('reports.schedules.toggle', $s->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-light">{{ $s->is_active ? __('Pause') : __('Resume') }}</button></form>
                                <form method="POST" action="{{ route('reports.schedules.destroy', $s->id) }}" class="d-inline" data-confirm="{{ __('Delete this scheduled report?') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger">{{ __('Delete') }}</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-soft py-5">{{ __('No scheduled reports yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div></div>
        <p class="small text-soft mt-2">{{ __('Scheduled reports need the server\'s scheduler (one cron line on cPanel:') }} <code>{{ __('* * * * * php artisan schedule:run') }}</code>).</p>
    </div>
    <div class="col-xl-5">
        <div class="card card-bordered"><div class="card-body">
            <h6 class="card-title">{{ __('New scheduled report') }}</h6>
            <form method="POST" action="{{ route('reports.schedules.store') }}">@csrf
                <label class="form-label" for="s_report">{{ __('Report') }}</label>
                <select id="s_report" name="report_key" class="form-select mb-2 @error('report_key') is-invalid @enderror" required>
                    <option value="">{{ __('Choose…') }}</option>
                    @foreach (collect($reports)->groupBy(fn ($r) => $r->group) as $g => $list)
                        <optgroup label="{{ config('reports.groups.'.$g.'.label') }}">@foreach ($list as $r)<option value="{{ $r->key }}" @selected(old('report_key', $prefill['report']) === $r->key)>{{ __($r->title) }}</option>@endforeach</optgroup>
                    @endforeach
                </select>
                @foreach ($prefill['filters'] as $k => $v)@if ($v !== null && $v !== '')<input type="hidden" name="filters[{{ $k }}]" value="{{ $v }}">@endif @endforeach
                @if (array_filter($prefill['filters']))<p class="small text-soft">{{ __('The filters from the report page are kept:') }} {{ collect($prefill['filters'])->filter()->map(fn ($v, $k) => $k.' = '.$v)->implode(', ') }}</p>@endif
                <div class="row g-2">
                    <div class="col-6"><label class="form-label" for="s_period">{{ __('Period covered') }}</label><select id="s_period" name="period" class="form-select">
                        @foreach (config('reports.schedules.periods') as $k => $l)<option value="{{ $k }}" @selected(old('period', array_key_exists((string) $prefill['period'], config('reports.schedules.periods')) ? $prefill['period'] : 'last_7_days') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label" for="s_format">{{ __('Format') }}</label><select id="s_format" name="format" class="form-select">@foreach (config('reports.exports.formats') as $k => $l)<option value="{{ $k }}" @selected(old('format', 'xlsx') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label" for="s_freq">{{ __('Frequency') }}</label><select id="s_freq" name="frequency" class="form-select">@foreach (config('reports.schedules.frequencies') as $k => $l)<option value="{{ $k }}" @selected(old('frequency', 'weekly') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label" for="s_time">{{ __('Time') }}</label><input id="s_time" type="time" name="send_time" value="{{ old('send_time', '07:00') }}" class="form-control" required></div>
                    <div class="col-6" data-freq="weekly"><label class="form-label" for="s_dow">{{ __('Day of week') }}</label><select id="s_dow" name="day_of_week" class="form-select">@foreach ($days as $k => $l)<option value="{{ $k }}" @selected((int) old('day_of_week', 1) === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-6" data-freq="monthly"><label class="form-label" for="s_dom">{{ __('Day of month') }}</label><input id="s_dom" type="number" min="1" max="28" name="day_of_month" value="{{ old('day_of_month', 1) }}" class="form-control"></div>
                    <div class="col-12"><label class="form-label" for="s_to">{{ __('Send to') }}</label><textarea id="s_to" name="recipients" rows="2" class="form-control @error('recipients') is-invalid @enderror" placeholder="owner@example.com, accountant@example.com" required>{{ old('recipients', auth()->user()->email) }}</textarea>
                        @error('recipients')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="form-note">{{ __('Up to') }} {{ config('reports.schedules.max_recipients') }} {{ __('addresses, separated by commas.') }}</div></div>
                </div>
                <button class="btn btn-primary mt-3">{{ __('Schedule report') }}</button>
            </form>
        </div></div>
    </div>
</div>
@endsection
@push('scripts')
<script>
(function () {
    var f = document.getElementById('s_freq');
    function sync() { document.querySelectorAll('[data-freq]').forEach(function (el) { el.classList.toggle('d-none', el.getAttribute('data-freq') !== f.value); }); }
    f && f.addEventListener('change', sync); sync();
})();
</script>
@endpush
