@extends('platform.layouts.app')
@section('title', __('Users'))
@section('subtitle', __('Every account on the platform — business owners, employees and platform staff'))

@section('content')
<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4"><label class="form-label small" for="q">{{ __('Search') }}</label>
                <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Name, phone, e-mail, username or business ID') }}"></div>
            <div class="col-6 col-md-2"><label class="form-label small" for="role">{{ __('Business role') }}</label>
                <select id="role" name="role" class="form-select"><option value="">{{ __('Any') }}</option>@foreach (['Owner', 'Worker', 'Worker2', 'admin'] as $r)<option @selected(request('role') === $r)>{{ $r }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><label class="form-label small" for="status">{{ __('Account') }}</label>
                <select id="status" name="status" class="form-select"><option value="">{{ __('Any') }}</option>@foreach (['Active', 'Suspended'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><label class="form-label small" for="platform_role">{{ __('Platform role') }}</label>
                <select id="platform_role" name="platform_role" class="form-select"><option value="">—</option><option value="any" @selected(request('platform_role') === 'any')>{{ __('Any platform role') }}</option>
                    @foreach (config('platform.roles') as $k => $r)<option value="{{ $k }}" @selected(request('platform_role') === $k)>{{ $r['label'] }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit">{{ __('Filter') }}</button><a href="{{ route('platform.users.index') }}" class="btn btn-light">{{ __('Reset') }}</a></div>
        </form>
    </div>
    @if ($users->isEmpty())
        @include('platform.partials.empty', ['icon' => 'ni-users', 'title' => __('No users match these filters')])
    @else
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>{{ __('User') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Business role') }}</th><th>{{ __('Platform roles') }}</th><th>{{ __('Account') }}</th><th>{{ __('Last login') }}</th><th></th></tr></thead>
        <tbody>
        @foreach ($users as $u)
            <tr>
                <td><div class="fw-medium">{{ $u->name }}</div><div class="small text-soft">{{ $u->email ?: '—' }}</div></td>
                <td>{{ $u->phone }}</td>
                <td>{{ __((string) $u->role) }}<div class="small text-soft">{{ $u->businessid }}</div></td>
                <td class="small">
                    @foreach ($roles[$u->id] ?? [] as $r)<span class="badge text-bg-primary-soft">{{ app(\App\Services\Platform\PlatformAccess::class)->roleLabel($r->role) }}</span> @endforeach
                    @if (in_array($u->role, config('platform.legacy_admin_roles'), true))<span class="badge text-bg-primary-soft">{{ __('Platform owner (legacy)') }}</span>@endif
                </td>
                <td>@include('platform.partials.status', ['status' => $u->status ?? 'Active'])</td>
                <td class="small">{{ $u->last_login_at?->diffForHumans() ?? '—' }}</td>
                <td class="text-end"><a href="{{ route('platform.users.show', $u) }}" class="btn btn-sm btn-outline-primary">{{ __('Open') }}</a></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="card-body">{{ $users->links() }}</div>
    @endif
</div>
@endsection
