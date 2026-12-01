{{-- Adjust / transfer dialogs shared by the stock overview and stock card. $locations, $types, optional $fixedProduct --}}
@can('inventory.adjust')
<div class="modal fade" id="adjustModal" tabindex="-1" aria-labelledby="adjustTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('ops.stock.adjust') }}" class="modal-content">
    @csrf
    <div class="modal-header"><h5 class="modal-title" id="adjustTitle">Receive, issue or adjust stock</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body"><div class="row g-2">
        <div class="col-12">@if (isset($fixedProduct))<input type="hidden" name="product_id" value="{{ $fixedProduct->id }}"><input class="form-control" value="{{ $fixedProduct->name }}" disabled>@else
            <label class="form-label small" for="adjProduct">Product</label><select id="adjProduct" name="product_id" class="form-select" required data-product-select></select>@endif</div>
        <div class="col-7"><label class="form-label small" for="adjType">Type</label><select id="adjType" name="type" class="form-select">
            @foreach ($types as $t => $dir)<option value="{{ $t }}">{{ config('operations.stock_movement_types')[$t] }} ({{ $dir === 'in' ? '+' : '−' }})</option>@endforeach</select></div>
        <div class="col-5"><label class="form-label small" for="adjQty">Quantity</label><input id="adjQty" name="qty" type="number" step="any" min="0.001" class="form-control" required></div>
        <div class="col-6"><label class="form-label small" for="adjCost">Unit cost <span class="text-soft">(stock in)</span></label><input id="adjCost" name="unit_cost" type="number" step="any" min="0" class="form-control" placeholder="Average cost"></div>
        <div class="col-6"><label class="form-label small" for="adjLoc">Location</label><select id="adjLoc" name="location_id" class="form-select">@foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
        <div class="col-6"><label class="form-label small" for="adjBatch">Batch no. <span class="text-soft">(in)</span></label><input id="adjBatch" name="batch_no" class="form-control" maxlength="80"></div>
        <div class="col-6"><label class="form-label small" for="adjExp">Expiry <span class="text-soft">(in)</span></label><input id="adjExp" name="expiry_date" type="date" class="form-control"></div>
        <div class="col-12"><label class="form-label small" for="adjReason">Reason</label><input id="adjReason" name="reason" class="form-control" maxlength="500" required placeholder="e.g. damaged in storage, opening count, staff use"></div>
    </div></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
</form></div></div>
@endcan
@can('inventory.transfer')
@if ($locations->count() > 1)
<div class="modal fade" id="transferModal" tabindex="-1" aria-labelledby="trfTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('ops.stock.transfer') }}" class="modal-content">
    @csrf
    <div class="modal-header"><h5 class="modal-title" id="trfTitle">Transfer stock between locations</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body"><div class="row g-2">
        <div class="col-12">@if (isset($fixedProduct))<input type="hidden" name="product_id" value="{{ $fixedProduct->id }}"><input class="form-control" value="{{ $fixedProduct->name }}" disabled>@else
            <label class="form-label small" for="trfProduct">Product</label><select id="trfProduct" name="product_id" class="form-select" required data-product-select></select>@endif</div>
        <div class="col-6"><label class="form-label small" for="trfFrom">From</label><select id="trfFrom" name="from_location_id" class="form-select">@foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
        <div class="col-6"><label class="form-label small" for="trfTo">To</label><select id="trfTo" name="to_location_id" class="form-select">@foreach ($locations as $l)<option value="{{ $l->id }}" @selected($loop->index === 1)>{{ $l->name }}</option>@endforeach</select></div>
        <div class="col-6"><label class="form-label small" for="trfQty">Quantity</label><input id="trfQty" name="qty" type="number" step="any" min="0.001" class="form-control" required></div>
        <div class="col-6"><label class="form-label small" for="trfNote">Note</label><input id="trfNote" name="note" class="form-control" maxlength="500"></div>
    </div></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Transfer</button></div>
</form></div></div>
@endif
@endcan
