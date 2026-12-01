@extends('platform.layouts.app')
@section('title', __('Announcements'))
@section('subtitle', __('Send in-app (and e-mail, where enabled) announcements to users'))

@section('content')
<div class="row g-gs">
    <div class="col-lg-5">
        @if (!$enabled)
            <div class="alert alert-warning">{{ __('Announcements are switched off in Settings → Feature flags.') }}</div>
        @endif
        <form method="POST" action="{{ route('platform.announcements.store') }}" class="card" data-confirm="{{ __('Send this announcement now? It cannot be unsent.') }}" data-confirm-tone="primary" data-confirm-button="{{ __('Send') }}">
            @csrf
            <div class="card-body">
                <div class="mb-3"><label class="form-label" for="title">{{ __('Title') }}</label><input id="title" name="title" class="form-control" required maxlength="200" value="{{ old('title') }}"></div>
                <div class="mb-3"><label class="form-label" for="body">{{ __('Message') }}</label><textarea id="body" name="body" rows="5" class="form-control" required maxlength="5000">{{ old('body') }}</textarea></div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label" for="audience">{{ __('Audience') }}</label><select id="audience" name="audience" class="form-select">@foreach ($audiences as $k => $l)<option value="{{ $k }}" @selected(old('audience') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label" for="level">{{ __('Importance') }}</label><select id="level" name="level" class="form-select"><option value="info">{{ __('Information') }}</option><option value="warning">{{ __('Warning') }}</option><option value="critical">{{ __('Critical') }}</option></select></div>
                </div>
                <button class="btn btn-primary w-100" type="submit" @disabled(!$enabled)>{{ __('Send announcement') }}</button>
            </div>
        </form>
    </div>
    <div class="col-lg-7">
        <div class="card"><div class="card-header"><h6 class="mb-0">{{ __('Sent announcements') }}</h6></div>
            <ul class="list-group list-group-flush">
                @forelse ($announcements as $a)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between"><span class="fw-bold">{{ $a->title }}</span>@include('platform.partials.status', ['status' => $a->level === 'critical' ? 'failed' : ($a->level === 'warning' ? 'pending' : 'active')])</div>
                        <div class="small" style="white-space:pre-line">{{ \Illuminate\Support\Str::limit($a->body, 300) }}</div>
                        <div class="small text-soft mt-1">{{ $audiences[$a->audience] ?? $a->audience }} · {{ $a->recipients_count }} {{ __('recipient(s) ·') }} {{ \App\Support\Prefs::datetime($a->sent_at) }} · {{ $a->author?->name }}</div>
                    </li>
                @empty
                    <li class="list-group-item">@include('platform.partials.empty', ['icon' => 'ni-bell', 'title' => __('No announcements sent yet')])</li>
                @endforelse
            </ul>
            <div class="card-body">{{ $announcements->links() }}</div>
        </div>
    </div>
</div>
@endsection
