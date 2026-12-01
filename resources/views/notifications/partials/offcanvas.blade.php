{{-- Real notification panel for the business layout (replaces the template's demo content). --}}
@include('platform.partials.styles')
@php $recent = auth()->check() ? auth()->user()->notifications()->limit(10)->get() : collect(); @endphp
<div class="offcanvas offcanvas-end offcanvas-size-lg" id="notificationOffcanvas">
    <div class="offcanvas-header border-bottom border-light">
        <h5 class="offcanvas-title" id="offcanvasTopLabel">{{ __('Notifications') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Close') }}"></button>
    </div>
    <div class="offcanvas-body" data-simplebar>
        @if ($recent->isEmpty())
            @include('platform.partials.empty', ['icon' => 'ni-bell-off', 'title' => __('No notifications yet'), 'text' => __('Subscription, payment and security updates will appear here.')])
        @else
            <ul class="nk-schedule">
                @foreach ($recent as $n)
                    <li class="nk-schedule-item">
                        <div class="nk-schedule-item-inner">
                            <div class="nk-schedule-symbol {{ $n->read_at ? '' : 'active' }}"></div>
                            <div class="nk-schedule-content">
                                <span class="smaller">{{ $n->created_at?->diffForHumans() }}</span>
                                <div class="h6"><a href="{{ route('notifications.open', $n->id) }}" class="text-reset">{{ $n->data['title'] ?? __('Notification') }}</a></div>
                                <div class="small">{{ $n->data['message'] ?? '' }}</div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
        <div class="d-flex gap-2 mt-3">
            <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-primary">{{ __('Open notification centre') }}</a>
            <a href="{{ route('notifications.preferences') }}" class="btn btn-sm btn-light">{{ __('Preferences') }}</a>
        </div>
    </div>
</div>
