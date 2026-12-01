@extends($layout)
@section('title', __('Export history'))
@section('subtitle', __('Report files you exported. Files are kept for :v1 days, then removed; the history stays.', ['v1' => config('reports.exports.keep_days')]))
@section('actions')<a href="{{ route($indexRoute) }}" class="btn btn-light"><em class="icon ni ni-arrow-left"></em><span>{{ __('Reports') }}</span></a>@endsection
@section('content')
@if ($exports->getCollection()->contains(fn ($e) => $e->isPending()))<meta http-equiv="refresh" content="8">@endif
@if ($canAll)
<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link {{ $all ? '' : 'active' }}" href="{{ request()->fullUrlWithQuery(['who' => null]) }}">{{ __('My exports') }}</a></li>
    <li class="nav-item"><a class="nav-link {{ $all ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['who' => 'all']) }}">{{ __('Everyone\'s') }}</a></li>
</ul>
@endif
<div class="card card-bordered"><div class="table-responsive">
<table class="table table-sm align-middle mb-0">
    <thead class="table-light"><tr><th>{{ __('Requested') }}</th><th>{{ __('Report') }}</th><th>{{ __('Period') }}</th><th>{{ __('Format') }}</th>@if ($all)<th>{{ __('By') }}</th>@endif<th class="text-end">{{ __('Rows') }}</th><th class="text-end">{{ __('Size') }}</th><th>{{ __('Status') }}</th><th>{{ __('Expires') }}</th></tr></thead>
    <tbody>
    @forelse ($exports as $e)
        <tr class="{{ request('ready') === $e->uuid ? 'table-success' : '' }}">
            <td class="text-nowrap">{{ \App\Support\Prefs::datetime($e->created_at) }}@if ($e->schedule_id)<div class="small text-soft">{{ __('Scheduled') }}</div>@endif</td>
            <td>{{ __($e->report_title) }}</td>
            <td class="small text-nowrap">{{ \App\Support\Prefs::date($e->filters['from'] ?? $e->created_at) }} – {{ \App\Support\Prefs::date($e->filters['to'] ?? $e->created_at) }}</td>
            <td>{{ strtoupper($e->format) }}</td>
            @if ($all)<td class="small">{{ $e->user->name ?? '—' }}</td>@endif
            <td class="text-end">{{ $e->row_count !== null ? \App\Support\Prefs::number($e->row_count) : '' }}</td>
            <td class="text-end text-nowrap small">{{ $e->file_size ? \App\Support\Prefs::number($e->file_size / 1024, 1).' KB' : '' }}</td>
            <td>@include('reports.partials.export-status', ['e' => $e, 'downloadRoute' => $downloadRoute])@if ($e->status === 'failed')<div class="small text-danger">{{ \Illuminate\Support\Str::limit($e->error, 120) }}</div>@endif</td>
            <td class="small text-nowrap">{{ \App\Support\Prefs::date($e->expires_at) }}</td>
        </tr>
    @empty
        <tr><td colspan="9" class="text-center text-soft py-5">{{ __('No exports yet. Open a report and choose Excel, PDF or CSV.') }}</td></tr>
    @endforelse
    </tbody>
</table></div>
@if ($exports->hasPages())<div class="card-inner">{{ $exports->links() }}</div>@endif
</div>
@if ($exports->getCollection()->contains(fn ($e) => $e->isPending()))<p class="small text-soft mt-2">{{ __('Large exports are generated in the background; this page refreshes automatically.') }}</p>@endif
@endsection
