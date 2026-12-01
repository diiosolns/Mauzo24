@extends($layout)
@section('title', $scope === 'platform' ? __('Platform roles') : __('Roles & permissions'))
@section('subtitle', $scope === 'platform' ? __('What each platform staff role may do') : __('Control what each employee can see and do in this business'))
@section('actions')
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ $r('history') }}" class="btn btn-light"><em class="icon ni ni-history"></em><span>{{ __('Change history') }}</span></a>
        <a href="{{ $r('create') }}" class="btn btn-primary"><em class="icon ni ni-plus"></em><span>{{ __('New role') }}</span></a>
    </div>
@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-6"><label class="form-label small" for="q">{{ __('Search roles') }}</label><input type="search" id="q" name="q" class="form-control" value="{{ request('q') }}" placeholder="{{ __('Name or description') }}"></div>
            <div class="col-md-3"><label class="form-label small" for="status">{{ __('Status') }}</label>
                <select id="status" name="status" class="form-select"><option value="">{{ __('All') }}</option><option value="active" @selected(request('status')==='active')>{{ __('Enabled') }}</option><option value="disabled" @selected(request('status')==='disabled')>{{ __('Disabled') }}</option></select></div>
            <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit">{{ __('Filter') }}</button><a href="{{ $r('index') }}" class="btn btn-light">{{ __('Reset') }}</a></div>
        </form>
    </div>
    @if ($roles->isEmpty())
        @include('platform.partials.empty', ['icon' => 'ni-shield', 'title' => __('No roles match'), 'text' => __('Create a role or clear the filters.')])
    @else
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>{{ __('Role') }}</th><th>{{ __('Type') }}</th><th>{{ __('Permissions') }}</th><th>{{ $scope === 'platform' ? __('Staff') : __('Employees') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
        <tbody>
        @foreach ($roles as $role)
            <tr>
                <td><a href="{{ $r('show', $role) }}" class="fw-medium">{{ $role->label() }}</a><div class="small text-soft">{{ \Illuminate\Support\Str::limit($role->description, 90) }}</div></td>
                <td>@if ($role->is_system)<span class="badge text-bg-light">{{ __('System') }}</span>@else<span class="badge text-bg-primary-soft">{{ __('Custom') }}</span>@endif</td>
                <td><span class="fw-bold">{{ $role->permissions_count }}</span><span class="text-soft small"> / {{ $total }}</span></td>
                <td>{{ $counts[$role->id] ?? 0 }}</td>
                <td>@include('platform.partials.status', ['status' => $role->is_active ? 'active' : 'inactive'])</td>
                <td class="text-end text-nowrap">
                    <a href="{{ $r('show', $role) }}" class="btn btn-sm btn-outline-primary">{{ __('View') }}</a>
                    @unless ($role->is_system)<a href="{{ $r('edit', $role) }}" class="btn btn-sm btn-outline-secondary">{{ __('Edit') }}</a>@endunless
                    <a href="{{ $r('create', ['copy' => $role->id]) }}" class="btn btn-sm btn-outline-secondary">{{ __('Copy') }}</a>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    @endif
</div>
@if ($scope === 'business')
<p class="small text-soft mt-3">{{ __('System roles are templates shared by every business and cannot be changed — copy one to customise it. The business owner always has every permission. Employees with no role assigned keep their previous (legacy) access.') }}</p>
@endif
@endsection
