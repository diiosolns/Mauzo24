@extends('platform.layouts.app')
@section('title', $user->name)
@section('subtitle', __(':v1 · :v2 · joined :v3', ['v1' => $user->phone, 'v2' => $user->role, 'v3' => (\App\Support\Prefs::date($user->created_at) ?? __('before tracking'))]))
@section('actions')
    <div class="d-flex gap-2 flex-wrap">
    @can('platform.users.reset_access')
        <form method="POST" action="{{ route('platform.users.reset-access', $user) }}" data-confirm="{{ __('Generate a one-time access reset link for :v1? Any earlier unused link stops working.', ['v1' => $user->name]) }}" data-confirm-tone="primary" data-confirm-button="{{ __('Generate link') }}">
            @csrf <button class="btn btn-outline-primary" type="submit"><em class="icon ni ni-lock-alt"></em><span>{{ __('Reset access') }}</span></button>
        </form>
    @endcan
    @can('platform.users.manage')
        @if (($user->status ?? 'Active') === 'Active')
            <form method="POST" action="{{ route('platform.users.suspend', $user) }}" data-confirm="{{ __('Suspend :v1? They are signed out immediately and cannot log in.', ['v1' => $user->name]) }}" data-confirm-reason="{{ __('Reason for suspension') }}" data-confirm-button="{{ __('Suspend') }}">
                @csrf <button class="btn btn-warning" type="submit">{{ __('Suspend account') }}</button>
            </form>
        @else
            <form method="POST" action="{{ route('platform.users.reactivate', $user) }}" data-confirm="{{ __('Reactivate :v1?', ['v1' => $user->name]) }}" data-confirm-tone="success" data-confirm-button="{{ __('Reactivate') }}">
                @csrf <button class="btn btn-success" type="submit">{{ __('Reactivate account') }}</button>
            </form>
        @endif
    @endcan
    </div>
@endsection

@section('content')
<div class="row g-gs mb-4">
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <div class="d-flex justify-content-between mb-2"><h6 class="mb-0">{{ __('Account') }}</h6>@include('platform.partials.status', ['status' => $user->status ?? 'Active'])</div>
            <dl class="row small mb-0">
                <dt class="col-5">{{ __('Username') }}</dt><dd class="col-7">{{ $user->username }}</dd>
                <dt class="col-5">{{ __('E-mail') }}</dt><dd class="col-7">{{ $user->email ?: '—' }}</dd>
                <dt class="col-5">{{ __('Active business') }}</dt><dd class="col-7">{{ $user->businessid }}</dd>
                <dt class="col-5">{{ __('Last login') }}</dt><dd class="col-7">{{ \App\Support\Prefs::datetime($user->last_login_at) ?? '—' }} {{ $user->last_login_ip }}</dd>
                @if ($user->suspended_at)<dt class="col-5">{{ __('Suspended') }}</dt><dd class="col-7">{{ \App\Support\Prefs::datetime($user->suspended_at) }}<br>{{ $user->suspension_reason }}</dd>@endif
            </dl>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h6>{{ __('Platform roles') }}</h6>
            @if (empty($platformRoles))<p class="small text-soft">{{ __('No platform access. This is an ordinary business user.') }}</p>@endif
            <ul class="list-unstyled small mb-3">
                @foreach ($explicitRoles as $r)
                    <li class="d-flex justify-content-between align-items-center border-bottom py-1">
                        <span>{{ app(\App\Services\Platform\PlatformAccess::class)->roleLabel($r->role) }}<br><span class="text-soft">{{ __('granted by') }} {{ $r->grantor?->name ?? 'console' }}</span></span>
                        @can('platform.roles.manage')
                        <form method="POST" action="{{ route('platform.users.roles.revoke', [$user, $r->role]) }}" data-confirm="{{ __('Revoke :v1 from :v2?', ['v1' => app(\App\Services\Platform\PlatformAccess::class)->roleLabel($r->role), 'v2' => $user->name]) }}">
                            @csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger" type="submit">{{ __('Revoke') }}</button>
                        </form>
                        @endcan
                    </li>
                @endforeach
                @if (in_array($user->role, config('platform.legacy_admin_roles'), true))<li class="py-1">{{ __('Platform owner (legacy users.role = admin)') }}</li>@endif
            </ul>
            @can('platform.roles.manage')
            <form method="POST" action="{{ route('platform.users.roles.grant', $user) }}" class="d-flex gap-2" data-confirm="{{ __('Grant this platform role to :v1? It gives access to the platform administration area.', ['v1' => $user->name]) }}" data-confirm-tone="primary" data-confirm-button="{{ __('Grant') }}">
                @csrf
                <select name="role" class="form-select form-select-sm" aria-label="{{ __('Role to grant') }}">
                    @foreach ($assignableRoles as $k => $r)<option value="{{ $k }}">{{ $r['label'] }}</option>@endforeach
                </select>
                <button class="btn btn-sm btn-primary" type="submit">{{ __('Grant') }}</button>
            </form>
            <div class="small text-soft mt-1">{{ __('Only a platform owner can grant the platform owner role.') }}</div>
            @endcan
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h6>{{ __('Businesses') }}</h6>
            <ul class="list-unstyled small mb-0">
                @foreach ($owned as $b)
                    <li class="border-bottom py-1"><a href="{{ route('platform.businesses.show', $b) }}">{{ $b->name }}</a> <span class="text-soft">{{ $b->businessid }}</span> <span class="badge text-bg-primary-soft">{{ __('Owner') }}</span></li>
                @endforeach
                @foreach ($memberships->reject(fn ($m) => $owned->contains('businessid', $m->businessid)) as $m)
                    <li class="border-bottom py-1">@if($m->business)<a href="{{ route('platform.businesses.show', $m->business) }}">{{ $m->business->name }}</a>@else {{ $m->businessid }} @endif <span class="badge text-bg-light">{{ __((string) $m->role) }}</span> @include('platform.partials.status', ['status' => $m->status])</li>
                @endforeach
                @if ($owned->isEmpty() && $memberships->isEmpty())<li class="text-soft">{{ __('No business memberships.') }}</li>@endif
            </ul>
            <div class="small text-soft mt-2">{{ __('Ownership transfers are done from the business page.') }}</div>
        </div></div>
    </div>
</div>

<div class="row g-gs">
    <div class="col-lg-6">
        <div class="card"><div class="card-header"><h6 class="mb-0">{{ __('Login activity') }}</h6></div>
            <div class="table-responsive"><table class="table mb-0 small">
                <thead class="table-light"><tr><th>{{ __('Time') }}</th><th>{{ __('Event') }}</th><th>{{ __('IP') }}</th><th>{{ __('Device') }}</th></tr></thead>
                <tbody>@forelse ($logins as $l)
                    <tr class="{{ in_array($l->event, ['auth.login_failed', 'auth.lockout', 'auth.login_blocked_suspended']) ? 'table-warning' : '' }}"><td>{{ \App\Support\Prefs::datetime($l->created_at) }}</td><td>{{ str_replace('auth.', '', $l->event) }}</td><td>{{ $l->ip_address }}</td><td class="text-truncate" style="max-width:180px" title="{{ $l->user_agent }}">{{ $l->user_agent }}</td></tr>
                @empty <tr><td colspan="4">@include('platform.partials.empty', ['icon' => 'ni-signin', 'title' => __('No sign-ins recorded')])</td></tr> @endforelse</tbody>
            </table></div>
        </div>
        <div class="card mt-3"><div class="card-header"><h6 class="mb-0">{{ __('Administrative actions on this account') }}</h6></div>
            <ul class="list-group list-group-flush small">@forelse ($subjectEvents as $e)
                <li class="list-group-item d-flex justify-content-between"><span>{{ $e->event }} @if(!empty($e->meta['reason'] ?? null))<span class="text-soft">— {{ $e->meta['reason'] }}</span>@endif</span><span class="text-soft">{{ \App\Support\Prefs::datetime($e->created_at) }}</span></li>
            @empty <li class="list-group-item">@include('platform.partials.empty', ['title' => __('No administrative actions')])</li> @endforelse</ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card"><div class="card-header"><h6 class="mb-0">{{ __('Account activity') }}</h6></div>
            <div class="table-responsive"><table class="table mb-0 small">
                <thead class="table-light"><tr><th>{{ __('Time') }}</th><th>{{ __('Event') }}</th><th>{{ __('Business') }}</th></tr></thead>
                <tbody>@forelse ($activity as $a)
                    <tr><td>{{ \App\Support\Prefs::datetime($a->created_at) }}</td><td>{{ $a->event }}</td><td>{{ $a->businessid ?: 'platform' }}</td></tr>
                @empty <tr><td colspan="3">@include('platform.partials.empty', ['icon' => 'ni-activity', 'title' => __('No activity recorded')])</td></tr> @endforelse</tbody>
            </table></div>
            <div class="card-body">{{ $activity->links() }}</div>
        </div>
    </div>
</div>
@endsection
