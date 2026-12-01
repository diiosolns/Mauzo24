<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach ([['ops.stock.index', 'Stock', 'ni-package'], ['ops.stock.movements', 'Movement ledger', 'ni-list'], ['ops.stock.valuation', 'Valuation', 'ni-coins'],
        ['ops.stock.alerts', 'Alerts', 'ni-alert-circle'], ['ops.stock.batches', 'Batches & expiry', 'ni-calendar'], ['ops.locations.index', 'Locations', 'ni-map-pin']] as [$route, $label, $icon])
        <a href="{{ route($route) }}" class="btn btn-sm {{ request()->routeIs($route) ? 'btn-primary' : 'btn-light' }}"><em class="icon ni {{ $icon }}"></em><span>{{ __($label) }}</span></a>
    @endforeach
    @can('inventory.count')<a href="{{ route('ops.counts.index') }}" class="btn btn-sm {{ request()->routeIs('ops.counts.*') ? 'btn-primary' : 'btn-light' }}"><em class="icon ni ni-check-square"></em><span>{{ __('Stock counts') }}</span></a>@endcan
</div>
