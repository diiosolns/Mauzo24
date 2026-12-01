{{-- Adjust / transfer dialogs shared by the stock overview and stock card. $locations, $types, optional $fixedProduct --}}
@can('inventory.adjust')
<div class="modal fade" id="adjustModal" tabindex="-1" aria-labelledby="adjustTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('ops.stock.adjust') }}" class="modal-content">
    @csrf
    <div class="modal-header"><h5 class="modal-title" id="adjustTitle">{{ __('Receive, issue or adjust stock') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button></div>
    <div class="modal-body"><div class="row g-2">
        <div class="col-12">@if (isset($fixedProduct))<input type="hidden" name="product_id" value="{{ $fixedProduct->id }}"><input class="form-control" value="{{ $fixedProduct->name }}" disabled>@else
            <label class="form-label small" for="adjProduct">{{ __('Product') }}</label><select id="adjProduct" name="product_id" class="form-select" required data-product-select></select>@endif</div>
        <div class="col-7"><label class="form-label small" for="adjType">{{ __('Type') }}</label><select id="adjType" name="type" class="form-select">
            @foreach ($types as $t => $dir)<option value="{{ $t }}">{{ config('operations.stock_movement_types')[$t] }} ({{ $dir === 'in' ? '+' : '−' }})</option>@endforeach</select></div>
        <div class="col-5"><label class="form-label small" for="adjQty">{{ __('Quantity') }}</label><input id="adjQty" name="qty" type="number" step="any" min="0.001" class="form-control" required></div>
        <div class="col-6"><label class="form-label small" for="adjCost">{{ __('Unit cost') }} <span class="text-soft">{{ __('(stock in)') }}</span></label><input id="adjCost" name="unit_cost" type="number" step="any" min="0" class="form-control" placeholder="{{ __('Average cost') }}"></div>
        <div class="col-6"><label class="form-label small" for="adjLoc">{{ __('Location') }}</label><select id="adjLoc" name="location_id" class="form-select">@foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
        <div class="col-6"><label class="form-label small" for="adjBatch">{{ __('Batch no.') }} <span class="text-soft">{{ __('(in)') }}</span></label><input id="adjBatch" name="batch_no" class="form-control" maxlength="80"></div>
        <div class="col-6"><label class="form-label small" for="adjExp">{{ __('Expiry') }} <span class="text-soft">{{ __('(in)') }}</span></label><input id="adjExp" name="expiry_date" type="date" class="form-control"></div>
        <div class="col-12"><label class="form-label small" for="adjReason">{{ __('Reason') }}</label><input id="adjReason" name="reason" class="form-control" maxlength="500" required placeholder="{{ __('e.g. damaged in storage, opening count, staff use') }}"></div>
    </div></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-primary">{{ __('Save') }}</button></div>
</form></div></div>
@endcan
@can('inventory.transfer')
@if ($locations->count() > 1)
<div class="modal fade" id="transferModal" tabindex="-1" aria-labelledby="trfTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('ops.stock.transfer') }}" class="modal-content">
    @csrf
    <div class="modal-header"><h5 class="modal-title" id="trfTitle">{{ __('Transfer stock between locations') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button></div>
    <div class="modal-body"><div class="row g-2">
        <div class="col-12">@if (isset($fixedProduct))<input type="hidden" name="product_id" value="{{ $fixedProduct->id }}"><input class="form-control" value="{{ $fixedProduct->name }}" disabled>@else
            <label class="form-label small" for="trfProduct">{{ __('Product') }}</label><select id="trfProduct" name="product_id" class="form-select" required data-product-select></select>@endif</div>
        <div class="col-6"><label class="form-label small" for="trfFrom">{{ __('From') }}</label><select id="trfFrom" name="from_location_id" class="form-select">@foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
        <div class="col-6"><label class="form-label small" for="trfTo">{{ __('To') }}</label><select id="trfTo" name="to_location_id" class="form-select">@foreach ($locations as $l)<option value="{{ $l->id }}" @selected($loop->index === 1)>{{ $l->name }}</option>@endforeach</select></div>
        <div class="col-6"><label class="form-label small" for="trfQty">{{ __('Quantity') }}</label><input id="trfQty" name="qty" type="number" step="any" min="0.001" class="form-control" required></div>
        <div class="col-6"><label class="form-label small" for="trfNote">{{ __('Note') }}</label><input id="trfNote" name="note" class="form-control" maxlength="500"></div>
    </div></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-primary">{{ __('Transfer') }}</button></div>
</form></div></div>
@endif
@endcan
