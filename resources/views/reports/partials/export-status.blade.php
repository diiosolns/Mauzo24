@php $tone = ['completed' => 'success', 'queued' => 'info', 'running' => 'warning', 'failed' => 'danger', 'expired' => 'secondary'][$e->status] ?? 'secondary'; @endphp
<span class="text-nowrap">
    <span class="badge text-bg-{{ $tone }}-soft">{{ ['completed' => 'Ready', 'queued' => 'Queued', 'running' => 'Generating…', 'failed' => 'Failed', 'expired' => 'Expired'][$e->status] ?? $e->status }}</span>
    @if ($e->isReady())<a href="{{ route($downloadRoute, $e->uuid) }}" class="ms-1"><em class="icon ni ni-download"></em> {{ __('Download') }}</a>@endif
</span>
