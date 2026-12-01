@include('backend.layout.header')   

                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('Inventory Items') }}</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('product.add') }}">{{ __('Add new') }}</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">{{ __('Manage') }}</li>
                                                    </ol>
                                                </nav>
                                        </div>
                                        <div class="nk-block-head-content">
                                            <ul class="d-flex">
                                                <li>
                                                    <a href="{{ route('product.add') }}" class="btn btn-md d-md-none btn-primary">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>{{ __('Add') }}</span>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a href="{{ route('product.add') }}" class="btn btn-primary d-none d-md-inline-flex">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>{{ __('Add Record') }}</span>
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div><!-- .nk-block-head-between -->
                                </div><!-- .nk-block-head -->
                                <div class="nk-block">
                                    <div class="card">
                                        @if (session('error'))
                                            <div class="alert alert-danger mt-2">
                                                {{ session('error') }}
                                            </div>
                                        @endif

                                        @if (session('success'))
                                            <div class="alert alert-success mt-2">
                                                {{ session('success') }}
                                            </div>
                                        @endif

                                    	<div class="row g-0 col-sep col-sep-md">
                                        <div class="col-md-8">
                                        <table class="datatable-init table" data-nk-container="table-responsive">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Name') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Qnty') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Price') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Amount') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Category') }}</span>
                                                    </th>
                                                   <!--  <th class="tb-col tb-col-xl">
                                                        <span class="overline-title">{{ __('Date') }}</span>
                                                    </th> -->
                                                    <th class="tb-col tb-col-end">
                                                        <span class="overline-title"><em class="icon ni ni-more-v"></em></span>
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($Products as $product)
                                                <tr>
                                                    <td class="tb-col">
                                                        <div class="media-group">
                                                            <div class="media media-md media-middle media-circle">
                                                                <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="service">
                                                            </div>
                                                            <div class="media-text">
                                                                <a href="{{ route('product.show', $product->id) }}" class="title">{{ $product->name }}</a>
                                                                <span class="small text">{{ __((string) $product->type) }}</span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="tb-col">{{ \App\Support\Prefs::number($product->qnty, 0) }}</td>
                                                    <td class="tb-col">{{ \App\Support\Prefs::number($product->unitprice, 0) }}</td>
                                                    <td class="tb-col">{{ \App\Support\Prefs::number($product->totalprice, 0) }}</td>
                                                    <td class="tb-col">{{ __((string) $product->cat) }}</td>
                                                    {{-- <td class="tb-col tb-col-xl">
                                                        {{ \Carbon\Carbon::parse($product->created_at)->format('Y-m-d') }}
                                                    </td> --}}
                                                    <td class="tb-col tb-col-end">
                                                        <div class="dropdown">
                                                            <a href="#" class="btn btn-sm btn-icon btn-zoom me-n1" data-bs-toggle="dropdown">
                                                                <em class="icon ni ni-more-v"></em>
                                                            </a>
                                                            <div class="dropdown-menu dropdown-menu-sm dropdown-menu-end">
                                                                <div class="dropdown-content py-1">
                                                                    <ul class="link-list link-list-hover-bg-primary link-list-md">
                                                                        <li>
                                                                            <a href="{{ route('product.edit', $product->id) }}"><em class="icon ni ni-edit"></em><span>{{ __('Edit') }}</span></a>
                                                                        </li>
                                                                        <li>
                                                                            <a href="#" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this product?')) { document.getElementById('delete-form-{{ $product->id }}').submit(); }"><em class="icon ni ni-trash"></em><span>{{ __('Delete') }}</span></a>
                                                                            <!-- Hidden Delete Form -->
                                                                            <form id="delete-form-{{ $product->id }}" action="{{ route('product.destroy', $product->id) }}" method="POST" style="display: none;">
                                                                                @csrf
                                                                                @method('DELETE')
                                                                            </form>
                                                                        </li>
                                                                        <li>
                                                                            <a href="#"><em class="icon ni ni-eye"></em><span>{{ __('View Details') }}</span></a>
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
                                        </div><!-- .col -->
                                                <div class="col-md-4">
                                                    <div class="card-body d-flex flex-column justify-content-center">
                                                        <div class="total-profit-data">
                                                            <div class="amount-wrap pb-4">
                                                                <div class="amount h2 mb-0 fw-bold"><span class="smaller"></span> {{ \App\Support\Prefs::number(($productCount),0) }} {{ __('Items') }}</div>
                                                                <span class="smaller">{{ __('Products count:') }} {{ \App\Support\Prefs::number($productCount, 0) }}</span><br>
                                                            </div>
                                                            <div class="pb-4">
                                                                <a data-bs-toggle="modal" data-bs-target="#addModal" class="btn btn-primary">{{ __('Add Category') }}</a>
                                                                <a href="{{ route('products.print.barcodes') }}" target="_blank"  class="btn btn-light ml-4">{{ __('Barcodes') }}</a>
                                                            </div>
                                                            <ul class="nk-data-list-group d-flex flex-column flex-sm-row flex-md-column gap g-4">
                                                                @if (is_array($Products) || $Products instanceof \Illuminate\Support\Collection)
															    @foreach ($distinctProductCountPerType as $cat)
															        <a href="{{ route('product.show', $cat->type) }}">
															            <li class="nk-data-list-item">
															                <div class="media media-middle media-circle text-bg-primary-soft">
															                    <em class="icon ni ni-coins"></em>
															                </div>
															                <div class="amount-wrap">
															                    <div class="amount h3 mb-0">{{ __((string) $cat->type) }}</div>
															                    <span class="smaller">{{ \App\Support\Prefs::number($cat->product_count, 0) }}</span>
															                </div>
															            </li>
															        </a>
															    @endforeach
																@elseif ($products) {{-- Check if it's a single product --}}
																    <a href="{{ route('product.show', $product->type) }}">
																        <li class="nk-data-list-item">
																            <div class="media media-middle media-circle text-bg-primary-soft">
																                <em class="icon ni ni-coins"></em>
																            </div>
																            <div class="amount-wrap">
																                <div class="amount h3 mb-0">{{ __((string) $cat->type) }}</div>
                                                                                <span class="smaller">{{ \App\Support\Prefs::number($cat->product_count, 0) }}</span>
																            </div>
																        </li>
																    </a>
																@endif
                                                            </ul>

                                                        </div>
                                                    </div><!-- .card-body -->
                                                </div><!-- .col -->
                                            </div><!-- .row -->
                                    </div><!-- .card -->
                                </div><!-- .nk-block -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->


<!-- Add Agent modal -->
<form action="{{ route('itemfamily.store') }}" method="POST">
    @csrf <!-- Include CSRF token for security -->
    <div class="modal fade" id="addModal" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">{{ __('Add Item Category') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Category') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="type" class="form-control" placeholder="{{ __('Enter item category') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Added by') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="userid" class="form-control" value="{{ Auth::user()->name; }}" placeholder="{{ __('Added by') }}" disabled="">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    <button type="submit" class="btn btn-md btn-primary">{{ __('Save Record') }}</button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- End Add Agent modal -->

@include('backend.layout.footer')     