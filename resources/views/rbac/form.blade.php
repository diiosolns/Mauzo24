@extends($layout)
@php $creating = ! $role->exists; @endphp
@section('title', $creating ? __('New role') : __('Edit role: :v1', ['v1' => $role->name]))
@section('subtitle', __('Select permissions by module. You can only grant permissions you hold yourself.'))
@section('actions')<a href="{{ $creating ? $r('index') : $r('show', $role) }}" class="btn btn-light">{{ __('Cancel') }}</a>@endsection

@section('content')
<form method="POST" action="{{ $creating ? $r('store') : $r('update', $role) }}" id="roleForm">
    @csrf @unless ($creating) @method('PUT') @endunless
    <div class="row g-gs">
        <div class="col-lg-4">
            <div class="card"><div class="card-body">
                <div class="mb-3"><label class="form-label" for="name">{{ __('Role name *') }}</label><input id="name" name="name" class="form-control" required maxlength="100" value="{{ old('name', $role->name) }}"></div>
                <div class="mb-3"><label class="form-label" for="description">{{ __('Description') }}</label><textarea id="description" name="description" rows="3" class="form-control" maxlength="500">{{ old('description', $role->description) }}</textarea></div>
                <div class="small text-soft mb-3"><span id="selCount">0</span> {{ __('permission(s) selected') }}</div>
                <button class="btn btn-primary w-100" type="submit">{{ $creating ? __('Create role') : __('Save changes') }}</button>
            </div></div>
        </div>
        <div class="col-lg-8">
            <div class="card"><div class="card-body">
                <div class="d-flex gap-2 mb-3 flex-wrap">
                    <input type="search" id="permSearch" class="form-control" placeholder="{{ __('Search permissions (e.g. delete, sales, export)') }}" aria-label="{{ __('Search permissions') }}" style="max-width:360px">
                    <button type="button" class="btn btn-light btn-sm" id="selectAllVisible">{{ __('Select all shown') }}</button>
                    <button type="button" class="btn btn-light btn-sm" id="clearAllVisible">{{ __('Clear all shown') }}</button>
                </div>
                <div id="permMatrix">
                @foreach ($modules as $module => $perms)
                    <fieldset class="border rounded p-2 mb-2 perm-module" data-module="{{ \Illuminate\Support\Str::slug($module) }}">
                        <legend class="float-none w-auto px-2 mb-0 small fw-bold d-flex align-items-center gap-2">
                            <input type="checkbox" class="form-check-input module-toggle" aria-label="{{ __('Select all :v1', ['v1' => __($module)]) }}"> {{ __($module) }}
                        </legend>
                        <div class="row">
                            @foreach ($perms as $p)
                                @php $allowed = in_array($p->key, $grantable, true); $checked = in_array($p->key, $selected, true); @endphp
                                <div class="col-md-6 perm-row" data-search="{{ strtolower($p->key.' '.$p->label.' '.$module) }}">
                                    <div class="form-check">
                                        <input class="form-check-input perm-box" type="checkbox" name="permissions[]" value="{{ $p->key }}" id="p_{{ $p->id }}" @checked($checked) @disabled(! $allowed)>
                                        <label class="form-check-label small {{ $allowed ? '' : 'text-soft' }}" for="p_{{ $p->id }}">
                                            {{ __($p->label) }} <code class="small">{{ $p->key }}</code>
                                            @unless ($allowed)<span class="badge text-bg-light" title="{{ __('You do not hold this permission') }}">{{ __('locked') }}</span>@endunless
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                </div>
                <div class="d-none" id="noMatch">@include('platform.partials.empty', ['icon' => 'ni-search', 'title' => __('No permission matches your search')])</div>
            </div></div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var boxes = function () { return Array.prototype.slice.call(document.querySelectorAll('.perm-box')); };
    function refresh() {
        document.getElementById('selCount').textContent = boxes().filter(function (b) { return b.checked; }).length;
        document.querySelectorAll('.perm-module').forEach(function (m) {
            var own = Array.prototype.slice.call(m.querySelectorAll('.perm-box:not([disabled])'));
            var t = m.querySelector('.module-toggle');
            t.checked = own.length > 0 && own.every(function (b) { return b.checked; });
            t.indeterminate = !t.checked && own.some(function (b) { return b.checked; });
            t.disabled = own.length === 0;
        });
    }
    document.getElementById('permMatrix').addEventListener('change', function (e) {
        if (e.target.classList.contains('module-toggle')) {
            e.target.closest('.perm-module').querySelectorAll('.perm-row:not(.d-none) .perm-box:not([disabled])').forEach(function (b) { b.checked = e.target.checked; });
        }
        refresh();
    });
    document.getElementById('permSearch').addEventListener('input', function () {
        var q = this.value.trim().toLowerCase(), any = false;
        document.querySelectorAll('.perm-module').forEach(function (m) {
            var shown = 0;
            m.querySelectorAll('.perm-row').forEach(function (row) {
                var hit = !q || row.dataset.search.indexOf(q) !== -1;
                row.classList.toggle('d-none', !hit); if (hit) shown++;
            });
            m.classList.toggle('d-none', shown === 0); if (shown) any = true;
        });
        document.getElementById('noMatch').classList.toggle('d-none', any);
    });
    function setVisible(v) {
        document.querySelectorAll('.perm-module:not(.d-none) .perm-row:not(.d-none) .perm-box:not([disabled])').forEach(function (b) { b.checked = v; });
        refresh();
    }
    document.getElementById('selectAllVisible').onclick = function () { setVisible(true); };
    document.getElementById('clearAllVisible').onclick = function () { setVisible(false); };
    refresh();
})();
</script>
@endpush
