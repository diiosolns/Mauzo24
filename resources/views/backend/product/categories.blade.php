@extends('layouts.business')
@section('title', __('Product categories'))
@section('subtitle', __('Group your products (for example Drinks, Stationery, Spare parts). Products are listed on the Products page.'))
@section('actions')
<div class="d-flex gap-2 flex-wrap">
    @can('inventory.adjust')<button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#categoryModal" data-mode="add"><em class="icon ni ni-plus"></em><span>{{ __('Add category') }}</span></button>@endcan
    <a href="{{ route('product.index') }}" class="btn btn-light btn-sm"><em class="icon ni ni-package"></em><span>{{ __('Products') }}</span></a>
</div>
@endsection

@section('content')
<div class="card">
    <div class="table-responsive">
        <table class="table table-middle mb-0">
            <thead class="table-light"><tr>
                <th>{{ __('Category') }}</th>
                <th class="text-end">{{ __('Products') }}</th>
                <th class="text-end">{{ __('Stock value') }}</th>
                <th class="text-end">{{ __('Actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($categories as $c)
                <tr>
                    <td>
                        <span class="fw-medium">{{ $c['name'] }}</span>
                        @unless ($c['listed'])<span class="badge text-bg-warning-soft ms-1" title="{{ __('Used by products but not in the category list') }}">{{ __('Not in list') }}</span>@endunless
                    </td>
                    <td class="text-end">
                        @if ($c['products'] > 0)<a href="{{ route('product.index', ['category' => $c['name']]) }}">{{ \App\Support\Prefs::number($c['products']) }}</a>@else <span class="text-soft">0</span>@endif
                    </td>
                    <td class="text-end">{{ \App\Support\Prefs::number($c['value']) }}</td>
                    <td class="text-end text-nowrap">
                        @if ($c['listed'])
                            @can('inventory.adjust')
                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#categoryModal" data-mode="edit" data-id="{{ $c['id'] }}" data-name="{{ $c['name'] }}"><em class="icon ni ni-edit"></em><span>{{ __('Rename') }}</span></button>
                            @endcan
                            @can('inventory.delete')
                                <form method="POST" action="{{ route('itemfamily.destroy', $c['id']) }}" class="d-inline" data-confirm="{{ __('Delete the category ":v1"?', ['v1' => $c['name']]) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-light text-danger" @disabled($c['products'] > 0) title="{{ $c['products'] > 0 ? __('Move its products to another category first') : __('Delete') }}"><em class="icon ni ni-trash"></em></button>
                                </form>
                            @endcan
                        @else
                            @can('inventory.adjust')
                                <form method="POST" action="{{ route('itemfamily.store') }}" class="d-inline">
                                    @csrf <input type="hidden" name="type" value="{{ $c['name'] }}">
                                    <button class="btn btn-sm btn-light"><em class="icon ni ni-plus"></em><span>{{ __('Add to list') }}</span></button>
                                </form>
                            @endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">@include('partials.empty-state', ['icon' => 'ni-folder', 'title' => __('No categories yet'), 'text' => __('Add categories to group your products and filter reports.')])</td></tr>
            @endforelse
            </tbody>
            @if ($uncategorised > 0)
                <tfoot><tr><td colspan="4" class="small text-soft">{{ __(':v1 product(s) have no category.', ['v1' => $uncategorised]) }} <a href="{{ route('product.index', ['category' => '__none']) }}">{{ __('Show them') }}</a></td></tr></tfoot>
            @endif
        </table>
    </div>
</div>

@can('inventory.adjust')
<div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('itemfamily.store') }}" class="modal-content" data-add-action="{{ route('itemfamily.store') }}" data-edit-action="{{ url('/itemfamily') }}">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <div class="modal-header"><h5 class="modal-title" id="categoryModalTitle">{{ __('Add category') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button></div>
            <div class="modal-body">
                <label class="form-label" for="categoryName">{{ __('Category name') }}</label>
                <input id="categoryName" name="type" class="form-control" maxlength="20" required placeholder="{{ __('e.g. Drinks') }}">
                <div class="form-note mt-1" data-rename-note hidden>{{ __('Products in this category move with it.') }}</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button><button class="btn btn-primary">{{ __('Save') }}</button></div>
        </form>
    </div>
</div>
@endcan
@endsection

@push('scripts')
<script>
(function () {
    var modal = document.getElementById('categoryModal');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', function (e) {
        var b = e.relatedTarget || {}, f = modal.querySelector('form'), edit = b.dataset && b.dataset.mode === 'edit';
        f.action = edit ? f.dataset.editAction + '/' + b.dataset.id : f.dataset.addAction;
        f.querySelector('[name=_method]').value = edit ? 'PUT' : 'POST';
        f.querySelector('[name=type]').value = edit ? b.dataset.name : '';
        modal.querySelector('.modal-title').textContent = edit ? @json(__('Rename category')) : @json(__('Add category'));
        modal.querySelector('[data-rename-note]').hidden = !edit;
    });
})();
</script>
@endpush
