@extends($layout)
@section('title', __('Access: :v1', ['v1' => $employee->name]))
@section('subtitle', __(':v1 · position :v2', ['v1' => $employee->phone, 'v2' => $employee->role]))
@section('actions')
    <div class="d-flex gap-2"><a href="{{ route('employee.show', $employee->id) }}" class="btn btn-light">{{ __('Employee profile') }}</a><a href="{{ route('roles.index') }}" class="btn btn-light">{{ __('Roles') }}</a></div>
@endsection
@php
    $labels = ['owner' => ['Business owner', 'All permissions, always. Cannot be reduced.', 'success'],
               'rbac' => ['Role-based', 'Permissions come only from the roles below.', 'primary'],
               'legacy' => ['Legacy access', 'No role assigned yet: access is translated from the old access-rights levels. Assigning a role replaces it.', 'warning'],
               'none' => ['No access', 'Not a member of this business.', 'danger']];
    [$srcTitle, $srcText, $srcTone] = $labels[$effective->source];
@endphp

@section('content')
<div class="row g-gs">
    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-body">
            <h6>{{ __('Access source') }}</h6>
            <span class="badge text-bg-{{ $srcTone }}">{{ $srcTitle }}</span>
            <p class="small text-soft mt-2 mb-0">{{ $srcText }}</p>
            @if ($effective->legacyBasis)<p class="small mt-1 mb-0">{{ __('Basis:') }} {{ $effective->legacyBasis }}</p>@endif
            @if ($effective->source === 'legacy' && ! config('mauzo.enforce_access_rights'))
                <p class="small text-warning mt-2 mb-0">{{ __('Legacy access runs in audit mode: missing module permissions are logged, not blocked. Assign a role to enforce exact permissions.') }}</p>
            @endif
        </div></div>

        <div class="card mb-3"><div class="card-header"><h6 class="mb-0">{{ __('Assigned roles') }}</h6></div>
            <ul class="list-group list-group-flush">
                @forelse ($assignments as $a)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><a href="{{ route('roles.show', $a->role) }}">{{ $a->role->label() }}</a>
                            @unless ($a->role->is_active)<span class="badge text-bg-secondary">{{ __('disabled') }}</span>@endunless
                            <br><span class="small text-soft">{{ __('by') }} {{ $a->assigner?->name ?? 'system' }} · {{ \App\Support\Prefs::date($a->created_at) }}</span></span>
                        @unless ($isSelf || $isOwner)
                        <form method="POST" action="{{ route('employee.roles.revoke', [$employee->id, $a->role_id]) }}" data-confirm="{{ __('Revoke :v1 from :v2?', ['v1' => $a->role->name, 'v2' => $employee->name]) }}" data-confirm-button="{{ __('Revoke') }}">
                            @csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger" type="submit">{{ __('Revoke') }}</button>
                        </form>
                        @endunless
                    </li>
                @empty
                    <li class="list-group-item">@include('platform.partials.empty', ['icon' => 'ni-shield', 'title' => __('No roles assigned')])</li>
                @endforelse
            </ul>
        </div>

        @if ($isOwner)
            <div class="alert alert-info small">{{ __('The owner\'s access cannot be changed.') }}</div>
        @elseif ($isSelf)
            <div class="alert alert-warning small">{{ __('You cannot change your own roles.') }}</div>
        @else
            <form method="POST" action="{{ route('employee.roles.assign', $employee->id) }}" class="card" data-confirm="{{ __('Assign this role to :v1?', ['v1' => $employee->name]) }}" data-confirm-tone="primary" data-confirm-button="{{ __('Assign') }}">
                @csrf
                <div class="card-body">
                    <h6>{{ __('Assign a role') }}</h6>
                    @if ($available->isEmpty())
                        <p class="small text-soft mb-0">{{ __('No further roles you are allowed to assign.') }}</p>
                    @else
                        <select name="role_id" class="form-select mb-2" aria-label="{{ __('Role') }}" required>
                            @foreach ($available as $role)<option value="{{ $role->id }}">{{ $role->name }}{{ $role->is_system ? '' : ' (custom)' }}</option>@endforeach
                        </select>
                        <button class="btn btn-primary w-100" type="submit">{{ __('Assign role') }}</button>
                        <p class="small text-soft mt-2 mb-0">{{ __('Only roles whose permissions you hold yourself are listed.') }}</p>
                    @endif
                </div>
            </form>
        @endif

        @if ($legacy)
        <div class="card mt-3"><div class="card-header"><h6 class="mb-0">{{ __('Legacy access rights (kept for reference)') }}</h6></div>
            <ul class="list-group list-group-flush small">
                @foreach (array_keys(config('rbac.legacy_map')) as $module)
                    <li class="list-group-item d-flex justify-content-between py-1"><span class="text-capitalize">{{ __($module) }}</span>
                        <span>{{ ['No access', 'View only', 'View & add', 'Full access'][max(0, min(3, (int) ($legacy->{$module} ?? 0)))] }}</span></li>
                @endforeach
            </ul>
        </div>
        @endif
    </div>

    <div class="col-lg-8">
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between mb-2 flex-wrap gap-2">
                <h6 class="mb-0">{{ __('Effective permissions (') }}{{ count($effective->keys) }})</h6>
                <input type="search" class="form-control form-control-sm" style="max-width:260px" placeholder="{{ __('Filter…') }}" aria-label="{{ __('Filter permissions') }}"
                       oninput="var q=this.value.toLowerCase();document.querySelectorAll('.eff-row').forEach(function(r){r.classList.toggle('d-none', q && r.dataset.s.indexOf(q)===-1)});">
            </div>
            @foreach ($modules as $module => $perms)
                <div class="border rounded p-2 mb-2">
                    <div class="fw-bold small mb-1">{{ __($module) }}</div>
                    @foreach ($perms as $p)
                        @php $has = $effective->has($p->key); @endphp
                        <div class="d-flex justify-content-between small eff-row py-1 border-bottom" data-s="{{ strtolower($p->key.' '.$p->label) }}">
                            <span><em class="icon ni {{ $has ? 'ni-check-circle-fill text-success' : 'ni-cross-circle text-soft' }}"></em> {{ __($p->label) }} <code>{{ $p->key }}</code></span>
                            <span class="text-soft">
                                @if ($has)
                                    @if ($effective->source === 'owner') {{ __('owner') }}
                                    @elseif ($effective->source === 'legacy') {{ __('legacy') }}
                                    @else {{ implode(', ', $sources[$p->key] ?? []) }}
                                    @endif
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div></div>
    </div>
</div>
@endsection
