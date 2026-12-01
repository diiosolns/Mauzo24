@extends('platform.layouts.app')
@section('title', __('Business categories & types'))
@section('subtitle', __('Reference lists used when businesses register'))

@section('content')
<div class="row g-gs">
    <div class="col-xl-5">
        <div class="card mb-3">
            <div class="card-header"><h6 class="mb-0">{{ __('Business types') }}</h6></div>
            @if ($types->isEmpty())
                @include('platform.partials.empty', ['icon' => 'ni-list', 'title' => __('No business types yet'), 'text' => __('Add the first one below.')])
            @else
            <ul class="list-group list-group-flush">
                @foreach ($types as $t)
                <li class="list-group-item">
                    <form method="POST" action="{{ route('platform.catalog.types.update', $t) }}" class="row g-2 align-items-center">
                        @csrf @method('PUT')
                        <div class="col-5"><input name="type" class="form-control form-control-sm" value="{{ $t->type }}" required aria-label="{{ __('Type name') }}"></div>
                        <div class="col-3"><select name="status" class="form-select form-select-sm" aria-label="{{ __('Status') }}"><option @selected($t->status==='Active')>{{ __('Active') }}</option><option @selected($t->status==='Inactive')>{{ __('Inactive') }}</option></select></div>
                        <input type="hidden" name="remarks" value="{{ $t->remarks }}">
                        <div class="col-4 d-flex gap-1 justify-content-end">
                            <span class="badge text-bg-light align-self-center" title="{{ __('Businesses using this type') }}">{{ $usage[$t->id] ?? 0 }}</span>
                            <button class="btn btn-sm btn-outline-primary" type="submit">{{ __('Save') }}</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('platform.catalog.types.destroy', $t) }}" class="mt-1 text-end" data-confirm="{{ __('Delete the type \':v1\'?', ['v1' => $t->type]) }}">
                        @csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger p-0" type="submit">{{ __('Delete') }}</button>
                    </form>
                </li>
                @endforeach
            </ul>
            @endif
        </div>
        <form method="POST" action="{{ route('platform.catalog.types.store') }}" class="card">
            @csrf
            <div class="card-body">
                <h6>{{ __('Add business type') }}</h6>
                <div class="row g-2">
                    <div class="col-7"><label class="form-label small" for="new_type">{{ __('Name') }}</label><input id="new_type" name="type" class="form-control" required maxlength="200"></div>
                    <div class="col-5"><label class="form-label small" for="new_type_status">{{ __('Status') }}</label><select id="new_type_status" name="status" class="form-select"><option>{{ __('Active') }}</option><option>{{ __('Inactive') }}</option></select></div>
                    <div class="col-12"><label class="form-label small" for="new_type_remarks">{{ __('Remarks') }}</label><input id="new_type_remarks" name="remarks" class="form-control" maxlength="1000"></div>
                </div>
                <button class="btn btn-primary mt-3" type="submit">{{ __('Add type') }}</button>
            </div>
        </form>
    </div>

    <div class="col-xl-7">
        <div class="card mb-3">
            <div class="card-header"><h6 class="mb-0">{{ __('Categories') }}</h6></div>
            @if ($categories->isEmpty())
                @include('platform.partials.empty', ['icon' => 'ni-tags', 'title' => __('No categories yet')])
            @else
            <div class="table-responsive"><table class="table mb-0 small">
                <thead class="table-light"><tr><th>{{ __('Type') }}</th><th>{{ __('Category') }}</th><th>{{ __('Sub-category') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
                <tbody>
                @foreach ($categories as $c)
                    <tr>
                        <td colspan="5" class="p-0">
                            <form method="POST" action="{{ route('platform.catalog.categories.update', $c) }}" class="d-flex flex-wrap gap-2 align-items-center p-2">
                                @csrf @method('PUT')
                                <select name="typeid" class="form-select form-select-sm" style="max-width:150px" aria-label="{{ __('Type') }}">@foreach ($types as $t)<option value="{{ $t->id }}" @selected($c->typeid === $t->id)>{{ __((string) $t->type) }}</option>@endforeach</select>
                                <input name="category" class="form-control form-control-sm" style="max-width:170px" value="{{ $c->category }}" required aria-label="{{ __('Category') }}">
                                <input name="sub_category" class="form-control form-control-sm" style="max-width:150px" value="{{ $c->sub_category }}" aria-label="{{ __('Sub-category') }}">
                                <select name="status" class="form-select form-select-sm" style="max-width:110px" aria-label="{{ __('Status') }}"><option @selected($c->status==='Active')>{{ __('Active') }}</option><option @selected($c->status==='Inactive')>{{ __('Inactive') }}</option></select>
                                <input type="hidden" name="remarks" value="{{ $c->remarks }}">
                                <button class="btn btn-sm btn-outline-primary" type="submit">{{ __('Save') }}</button>
                            </form>
                            <form method="POST" action="{{ route('platform.catalog.categories.destroy', $c) }}" class="px-2 pb-2" data-confirm="{{ __('Delete category \':v1\'?', ['v1' => $c->category]) }}">
                                @csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger p-0" type="submit">{{ __('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            @endif
        </div>
        <form method="POST" action="{{ route('platform.catalog.categories.store') }}" class="card">
            @csrf
            <div class="card-body">
                <h6>{{ __('Add category') }}</h6>
                <div class="row g-2">
                    <div class="col-md-4"><label class="form-label small" for="cat_type">{{ __('Business type') }}</label><select id="cat_type" name="typeid" class="form-select" required>@foreach ($types as $t)<option value="{{ $t->id }}">{{ __((string) $t->type) }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label small" for="cat_name">{{ __('Category') }}</label><input id="cat_name" name="category" class="form-control" required maxlength="200"></div>
                    <div class="col-md-4"><label class="form-label small" for="cat_sub">{{ __('Sub-category') }}</label><input id="cat_sub" name="sub_category" class="form-control" maxlength="200"></div>
                    <div class="col-md-8"><label class="form-label small" for="cat_remarks">{{ __('Remarks') }}</label><input id="cat_remarks" name="remarks" class="form-control" maxlength="1000"></div>
                    <div class="col-md-4"><label class="form-label small" for="cat_status">{{ __('Status') }}</label><select id="cat_status" name="status" class="form-select"><option>{{ __('Active') }}</option><option>{{ __('Inactive') }}</option></select></div>
                </div>
                <button class="btn btn-primary mt-3" type="submit" @disabled($types->isEmpty())>{{ __('Add category') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
