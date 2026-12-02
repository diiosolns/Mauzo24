@include('backend.layout.header')   
                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('Add Products') }}</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('product.index') }}">{{ __('Manage') }}</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">{{ __('Add new') }}</li>
                                                    </ol>
                                                </nav>
                                        </div>
                                        @can('inventory.adjust')
                                        <div class="nk-block-head-content">
                                            <a href="{{ route('imports.show', 'products') }}" class="btn btn-light" title="{{ __('Add many at once from a CSV file') }}"><em class="icon ni ni-upload"></em><span>{{ __('Import from CSV') }}</span></a>
                                        </div>
                                        @endcan
                                    </div><!-- .nk-block-head-between -->
                                </div><!-- .nk-block-head -->
                                <div class="nk-block">
                                    <div class="card">
                                        <!-- Display All Errors at the Top -->
                                        @if($errors->any())
                                            <div class="alert alert-danger">
                                                <ul>
                                                    @foreach($errors->all() as $error)
                                                        <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif

                                    	<div class="row g-0 col-sep col-sep-md">
                                            <div class="col-md-8">
                                                <form action="{{ route('product.store') }}" method="POST">
                                                    @csrf
                                                    <div class="row g-gs p-2 pt-3 mb-3">
                                                        <!-- name-->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Product Name') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="text" name="name" class="form-control" placeholder="{{ __('Enter item name') }}" required="">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Supplier -->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Type') }}</label>
                                                                <select name="type" class="js-select" data-search="true" data-sort="true" required="">
                                                                    <option value="">{{ __('Choose type') }}</option>
                                                                    @foreach ($ItemFamily as $family)
                                                                        <option value="{{ $family->type }}">{{ __((string) $family->type) }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>

                                                        <!-- qnty-->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Quantity') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="number" name="qnty" class="form-control" placeholder="{{ __('Enter Quantity') }}" required="">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Phase 5: selling price, unit, variants, batches, tax -->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label" for="selling_price">{{ __('Selling price') }} <span class="text-soft small">{{ __('(used by the POS)') }}</span></label>
                                                                <input type="number" step="any" min="0" id="selling_price" name="selling_price" class="form-control" value="{{ old('selling_price') }}">
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-3">
                                                            <div class="form-group">
                                                                <label class="form-label" for="unit">{{ __('Unit') }}</label>
                                                                <input type="text" id="unit" name="unit" class="form-control" maxlength="30" placeholder="{{ __('pcs, kg, L…') }}" value="{{ old('unit') }}">
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-3">
                                                            <div class="form-group">
                                                                <label class="form-label" for="variant_label">{{ __('Variant') }}</label>
                                                                <input type="text" id="variant_label" name="variant_label" class="form-control" maxlength="100" placeholder="{{ __('e.g. 500 ml, Red, XL') }}" value="{{ old('variant_label') }}">
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label" for="variant_of">{{ __('Variant of') }} <span class="text-soft small">{{ __('(optional parent product)') }}</span></label>
                                                                <select id="variant_of" name="variant_of" class="form-select">
                                                                    <option value="">{{ __('— none —') }}</option>
                                                                    @foreach (\App\Models\Product::where('businessid', app(\App\Services\Tenancy\BusinessContext::class)->id())->whereNull('variant_of')->orderBy('name')->get(['id', 'name']) as $parent)
                                                                        <option value="{{ $parent->id }}" @selected((string) old('variant_of') === (string) $parent->id)>{{ $parent->name }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-6 d-flex flex-column justify-content-end gap-1">
                                                            <input type="hidden" name="track_batches" value="0"><input type="hidden" name="tax_exempt" value="0">
                                                            <div class="form-check"><input class="form-check-input" type="checkbox" id="track_batches" name="track_batches" value="1" @checked(old('track_batches'))><label class="form-check-label" for="track_batches">{{ __('Track batches') }} &amp; {{ __('expiry dates') }}</label></div>
                                                            <div class="form-check"><input class="form-check-input" type="checkbox" id="tax_exempt" name="tax_exempt" value="1" @checked(old('tax_exempt'))><label class="form-check-label" for="tax_exempt">{{ __('Tax exempt') }}</label></div>
                                                        </div>

                                                        <!-- Reorder level (Phase 4: low-stock alerts) -->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label" for="reorder_level">{{ __('Reorder level') }} <span class="text-soft small">{{ __('(optional)') }}</span></label>
                                                                <div class="form-control-wrap">
                                                                    <input type="number" step="any" min="0" id="reorder_level" name="reorder_level" class="form-control" value="{{ old('reorder_level') }}" placeholder="{{ __('Default: :v1', ['v1' => config('analytics.low_stock_threshold')]) }}">
                                                                </div>
                                                                <div class="form-note">{{ __('The dashboard warns when stock falls to this quantity.') }}</div>
                                                            </div>
                                                        </div>

                                                        <!-- Prices-->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Unit Price') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="number" name="unitprice" class="form-control" placeholder="{{ __('Enter unit price') }}" required="">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Stock Value-->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Stock Value') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="number" name="totalprice" class="form-control" placeholder="{{ __('Enter current value') }}" required="">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Category -->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Category') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <select name="cat" class="js-select" data-search="true" data-sort="false" required="">
                                                                        <option value="">{{ __('Choose category') }}</option>
                                                                        <option value="Item" selected>{{ __('Item') }}</option>
                                                                        <option value="Service">{{ __('Service') }}</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Remarks -->
                                                        <div class="col-lg-12">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Remarks') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <textarea class="form-control" rows="2" name="remarks"></textarea>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Submit Button -->
                                                        <div class="col-lg-12">
                                                            <button type="submit" class="btn btn-primary">{{ __('Save Record') }}</button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div><!-- .col -->
                                            <div class="col-md-4">
                                        <div class="card h-100">
                                            <div class="card-body flex-grow-0 py-2">
                                                <div class="card-title-group">
                                                    <div class="card-title">
                                                        <h5 class="title">{{ __('Item Categories') }}</h5>
                                                    </div>
                                                    <div class="card-tools d-none d-sm-inline-block">
                                                        <a href="{{ route('product.index') }}" class="btn btn-sm btn-soft btn-secondary"><span>{{ __('See all') }}</span> <em class="icon ni ni-chevron-right"></em></a>
                                                    </div>
                                                </div><!-- .card-title-group -->
                                            </div><!-- .card-body -->
                                            <div class="table-responsive">
                                                <table class="table table-middle mb-0">
                                                    <tbody>
                                                        @foreach ($distinctProductCountPerType as $cat)
                                                        <tr>
                                                            <td class="tb-col">
                                                                <div class="media-group">
                                                                    <div class="media media-md flex-shrink-0 media-middle media-circle">
                                                                        <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="">
                                                                    </div>
                                                                    <div class="media-text">
                                                                        <a href="{{ route('product.index') }}" class="title">{{ __((string) $cat->type) }}</a>
                                                                        <span class="text smaller">{{ \App\Support\Prefs::number($cat->product_count, 0) }}</span>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <div class="dropdown">
                                                                    <a href="#" class="btn btn-sm btn-icon btn-zoom me-n1" data-bs-toggle="dropdown" aria-expanded="false">
                                                                        <em class="icon ni ni-more-v"></em>
                                                                    </a>
                                                                    <div class="dropdown-menu dropdown-menu-sm dropdown-menu-end" style="">
                                                                        <div class="dropdown-content py-1">
                                                                            <ul class="link-list link-list-hover-bg-primary link-list-md">
                                                                                <li>
                                                                                    <a href="{{ route('product.index') }}"><em class="icon ni ni-edit"></em><span>{{ __('Add new') }}</span></a>
                                                                                </li>
                                                                                <li>
                                                                                    <a href="{{ route('product.index') }}"><em class="icon ni ni-eye"></em><span>{{ __('View Details') }}</span></a>
                                                                                </li>
                                                                            </ul>
                                                                        </div>
                                                                    </div>
                                                                </div><!-- dropdown -->
                                                            </td>
                                                        </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div><!-- .card -->
                                    </div><!-- .col -->
                                        </div><!-- .row -->
                                    </div><!-- .card -->
                                </div><!-- .nk-block -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->

@include('backend.layout.footer')     