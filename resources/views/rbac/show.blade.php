@extends($layout)
@section('title', $role->name)
@section('subtitle', $role->description)
@php $held = $role->permissionKeys(); $canEdit = ! $role->is_system && array_diff($held, $grantable) === []; @endphp
@section('actions')
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ $r('index') }}" class="btn btn-light">{{ __('All roles') }}</a>
        @if ($canEdit)
            <a href="{{ $r('edit', $role) }}" class="btn btn-outline-primary"><em class="icon ni ni-edit"></em><span>{{ __('Edit') }}</span></a>
            <form method="POST" action="{{ $r('toggle', $role) }}" data-confirm="{{ __(':v1 the role :v2? :v3', ['v1' => $role->is_active ? __('Disable') : __('Enable'), 'v2' => $role->name, 'v3' => $role->is_active ? __('Everyone holding it loses these permissions immediately.') : '']) }}" data-confirm-tone="{{ $role->is_active ? 'danger' : 'success' }}" data-confirm-button="{{ $role->is_active ? __('Disable') : __('Enable') }}">
                @csrf <button type="submit" class="btn {{ $role->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}">{{ $role->is_active ? __('Disable') : __('Enable') }}</button>
            </form>
        @endif
        <form method="POST" action="{{ $r('copy', $role) }}" class="d-flex gap-2" data-confirm="{{ __('Create an editable copy of :v1?', ['v1' => $role->name]) }}" data-confirm-tone="primary" data-confirm-button="{{ __('Copy') }}">
            @csrf <input type="text" name="name" class="form-control" value="Copy of {{ $role->name }}" maxlength="100" aria-label="{{ __('Name for the copy') }}" required>
            <button type="submit" class="btn btn-outline-secondary text-nowrap">{{ __('Copy role') }}</button>
        </form>
        @if ($canEdit && collect($members)->isEmpty())
            <form method="POST" action="{{ $r('destroy', $role) }}" data-confirm="{{ __('Delete the role :v1? This cannot be undone.', ['v1' => $role->name]) }}" data-confirm-button="{{ __('Delete') }}">
                @csrf @method('DELETE') <button type="submit" class="btn btn-outline-danger">{{ __('Delete') }}</button>
            </form>
        @endif
    </div>
@endsection

@section('content')
<div class="row g-gs">
    <div class="col-lg-8">
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between mb-3">
                <h6 class="mb-0">{{ __('Permissions (') }}{{ count($held) }})</h6>
                <span>@if($role->is_system)<span class="badge text-bg-light">{{ __('System') }}</span>@endif @include('platform.partials.status', ['status' => $role->is_active ? 'active' : 'inactive'])</span>
            </div>
            @foreach ($modules as $module => $perms)
                @php $on = $perms->filter(fn ($p) => in_array($p->key, $held, true)); @endphp
                <div class="border rounded p-2 mb-2">
                    <div class="d-flex justify-content-between"><span class="fw-bold small">{{ __($module) }}</span><span class="small text-soft">{{ $on->count() }}/{{ $perms->count() }}</span></div>
                    <div class="row small mt-1">
                        @foreach ($perms as $p)
                            <div class="col-md-6"><em class="icon ni {{ in_array($p->key, $held, true) ? 'ni-check-circle-fill text-success' : 'ni-cross-circle text-soft' }}"></em>
                                <span class="{{ in_array($p->key, $held, true) ? '' : 'text-soft' }}">{{ __($p->label) }}</span> <code class="small">{{ $p->key }}</code></div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card"><div class="card-header"><h6 class="mb-0">{{ __('Holders') }}</h6></div>
            <ul class="list-group list-group-flush">
                @forelse ($members as $m)
                    <li class="list-group-item d-flex justify-content-between"><a href="{{ $m['url'] }}">{{ $m['user']->name }}</a><span class="small text-soft">{{ $m['user']->phone }}</span></li>
                @empty
                    <li class="list-group-item">@include('platform.partials.empty', ['icon' => 'ni-users', 'title' => __('Nobody holds this role')])</li>
                @endforelse
            </ul>
        </div>
        @if (! $canEdit && ! $role->is_system)
            <div class="alert alert-warning small mt-3">{{ __('This role contains permissions you do not hold, so you cannot change it.') }}</div>
        @endif
    </div>
</div>
@endsection
