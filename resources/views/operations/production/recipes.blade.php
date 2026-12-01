@extends('layouts.business')
@php use App\Support\Money; $names = $products->pluck('name', 'id'); @endphp
@section('title', 'Recipes (bill of materials)')
@section('subtitle', 'How much of each material makes a product. Production runs use these by default.')
@section('content')
<div class="row g-gs">
    <div class="col-lg-8">
        @forelse ($recipes as $productId => $lines)
            <div class="card mb-3"><div class="card-body"><h6 class="card-title">{{ $names[$productId] ?? 'Product #'.$productId }}
                @can('production.manage')<a href="{{ route('ops.production.create', ['product' => $productId]) }}" class="btn btn-sm btn-light ms-auto">Produce</a>@endcan</h6>
                @foreach ($lines as $r)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-1 small"><span>{{ $r->material?->name }}: {{ Money::qty($r->item1_value) }} per {{ Money::qty($r->item2_value) }} unit(s) ({{ Money::qty($r->perUnit()) }} each)</span>
                        @can('production.manage')<form method="POST" action="{{ route('ops.production.recipes.delete', $r->id) }}" data-confirm="Remove {{ $r->material?->name }} from this recipe?">@csrf @method('DELETE')<button class="btn btn-link btn-sm p-0 text-danger">Remove</button></form>@endcan</div>
                @endforeach
            </div></div>
        @empty
            <div class="card"><div class="card-body">@include('platform.partials.empty', ['icon' => 'ni-book', 'title' => 'No recipes yet'])</div></div>
        @endforelse
    </div>
    @can('production.manage')
    <div class="col-lg-4"><div class="card"><div class="card-body"><h6 class="card-title">Add or update a material</h6>
        <form method="POST" action="{{ route('ops.production.recipes.save') }}">@csrf
            <div class="mb-2"><label class="form-label small" for="rp">Product</label><select id="rp" name="product_id" class="form-select" required>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            <div class="mb-2"><label class="form-label small" for="rm">Material</label><select id="rm" name="material_id" class="form-select" required>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            <div class="row g-2 mb-3"><div class="col-6"><label class="form-label small" for="mq">Material qty</label><input id="mq" name="material_qty" type="number" step="any" min="0" class="form-control" required></div>
                <div class="col-6"><label class="form-label small" for="oq">makes (units)</label><input id="oq" name="output_qty" type="number" step="any" min="0" class="form-control" required value="1"></div></div>
            <button class="btn btn-primary w-100">Save</button>
        </form></div></div></div>
    @endcan
</div>
@endsection
