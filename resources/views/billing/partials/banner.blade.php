{{-- Subscription banner shared by EnsureSubscriptionAllows (warn / enforce modes). --}}
@if (!empty($subscriptionNotice))
    <div class="alert alert-{{ $subscriptionNotice['level'] }} rounded-0 mb-0 py-2 text-center small" role="status">
        {{ $subscriptionNotice['text'] }}
        @if (app(\App\Services\Tenancy\BusinessContext::class)->canManage() && Route::has('billing.index'))
            <a href="{{ route('billing.index') }}" class="alert-link ms-1">{{ __('Go to billing') }}</a>
        @endif
    </div>
@endif
