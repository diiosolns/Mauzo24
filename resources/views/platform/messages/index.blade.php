@extends('platform.layouts.app')
@section('title', __('Website messages'))
@section('subtitle', __('Messages sent from the contact form on the website'))

@section('content')
<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-sm-5"><label class="form-label" for="q">{{ __('Search') }}</label><input id="q" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('Name, phone, e-mail, business or text') }}"></div>
            <div class="col-sm-4"><label class="form-label" for="status">{{ __('Status') }}</label>
                <select id="status" name="status" class="form-select">
                    <option value="">{{ __('All') }} ({{ $counts['all'] }})</option>
                    <option value="new" @selected($status === 'new')>{{ __('New') }} ({{ $counts['new'] }})</option>
                    <option value="handled" @selected($status === 'handled')>{{ __('Handled') }}</option>
                </select></div>
            <div class="col-sm-3"><button class="btn btn-primary w-100">{{ __('Filter') }}</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-middle mb-0">
            <thead><tr><th>{{ __('Received') }}</th><th>{{ __('From') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Message') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>
            @forelse ($messages as $m)
                <tr class="{{ $m->status === 'new' ? 'fw-medium' : '' }}">
                    <td class="text-nowrap small">{{ \App\Support\Prefs::datetime($m->created_at) }}</td>
                    <td><a href="{{ route('platform.messages.show', $m) }}">{{ $m->name }}</a>
                        <div class="small text-soft">{{ $m->business_name }}{{ $m->business_name && ($m->phone || $m->email) ? ' · ' : '' }}{{ $m->phone ?: $m->email }}</div></td>
                    <td class="small">{{ $m->subjectLabel() }}</td>
                    <td class="small">{{ \Illuminate\Support\Str::limit($m->message, 90) }}</td>
                    <td>@include('platform.partials.status', ['status' => $m->status === 'new' ? 'pending' : 'active']) <span class="small">{{ $m->status === 'new' ? __('New') : __('Handled') }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5">@include('platform.partials.empty', ['icon' => 'ni-chat', 'title' => __('No messages yet')])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body">{{ $messages->links() }}</div>
</div>
@endsection
