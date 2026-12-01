@extends($layout)
@section('title', __('Notifications'))
@section('subtitle', __(':v1 unread', ['v1' => $unread]))
@section('actions')
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('notifications.index') }}" class="btn btn-sm {{ request('filter') ? 'btn-light' : 'btn-primary' }}">{{ __('All') }}</a>
        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="btn btn-sm {{ request('filter') === 'unread' ? 'btn-primary' : 'btn-light' }}">{{ __('Unread') }}</a>
        @if ($unread)
            <form method="POST" action="{{ route('notifications.read-all') }}">@csrf <button class="btn btn-sm btn-outline-primary" type="submit">{{ __('Mark all as read') }}</button></form>
        @endif
        <a href="{{ route('notifications.preferences') }}" class="btn btn-sm btn-light"><em class="icon ni ni-setting"></em><span>{{ __('Preferences') }}</span></a>
    </div>
@endsection

@section('content')
<div class="card">
    @if ($notifications->isEmpty())
        @include('platform.partials.empty', ['icon' => 'ni-bell-off', 'title' => request('filter') === 'unread' ? __('You are all caught up') : __('No notifications yet'), 'text' => __('Subscription, payment and security updates will appear here.')])
    @else
    <ul class="list-group list-group-flush">
        @foreach ($notifications as $n)
            @php $d = $n->data; $tone = ['success' => 'success', 'warning' => 'warning', 'danger' => 'danger'][$d['level'] ?? 'info'] ?? 'info'; @endphp
            <li class="list-group-item d-flex gap-3 align-items-start {{ $n->read_at ? '' : 'bg-primary-soft bg-opacity-10' }}">
                <span class="badge rounded-pill text-bg-{{ $tone }} mt-1" style="width:10px;height:10px;padding:0" aria-hidden="true"></span>
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <a href="{{ route('notifications.open', $n->id) }}" class="fw-bold text-reset">{{ $d['title'] ?? __('Notification') }}</a>
                        <span class="small text-soft" title="{{ $n->created_at }}">{{ $n->created_at?->diffForHumans() }}</span>
                    </div>
                    <div class="small" style="white-space:pre-line">{{ $d['message'] ?? '' }}</div>
                </div>
                <form method="POST" action="{{ $n->read_at ? route('notifications.unread', $n->id) : route('notifications.read', $n->id) }}">
                    @csrf <button class="btn btn-sm btn-link p-0" type="submit">{{ $n->read_at ? __('Mark unread') : __('Mark read') }}</button>
                </form>
            </li>
        @endforeach
    </ul>
    <div class="card-body">{{ $notifications->links() }}</div>
    @endif
</div>
@endsection
