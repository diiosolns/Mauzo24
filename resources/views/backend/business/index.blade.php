@include('backend.layout.header')   

                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('My Businesses') }}</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('business.index') }}">{{ __('Manage') }}</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">{{ __('Businesses') }}</li>
                                                    </ol>
                                                </nav>
                                        </div>
                                        <div class="nk-block-head-content">
                                            <ul class="d-flex">
                                                <li>
                                                    <a href="#" class="btn btn-md d-md-none btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>{{ __('Add') }}</span>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a href="{{ route('business.add') }}" class="btn btn-primary d-none d-md-inline-flex" data-bs-toggle="modal" data-bs-target="#addModal">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>{{ __('Add Business') }}</span>
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div><!-- .nk-block-head-between -->
                                </div><!-- .nk-block-head -->
                                <div class="nk-block">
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
                                    <div class="row g-gs">
	                                    @foreach ($businesses as $business)
	                                    <div class="col-sm-12 col-xl-6">
	                                        <div class="card h-100 overflow-hidden">
	                                            <div class="card-body pb-0">
	                                                <div class="card-title-group">
	                                                    <div class="media-group">
	                                                        <div class="media media-sm media-middle media-circle text-bg-primary">
	                                                            <em class="icon ni ni-home"></em>
	                                                        </div>
	                                                        <div class="media-text">
	                                                            <h4>{{ $business->name }}</h4>
	                                                        </div>
	                                                    </div><!-- .media-group -->
	                                                    <div class="card-tools">
	                                                        <div class="dropdown">
	                                                            <a href="#" class="btn btn-sm btn-icon btn-zoom me-n1" data-bs-toggle="dropdown" aria-expanded="false">
	                                                                <em class="icon ni ni-more-v"></em>
	                                                            </a>
	                                                            <ul class="dropdown-menu dropdown-menu-sm dropdown-menu-end" style="">
	                                                                <li>
	                                                                    <div class="dropdown-header pt-2 pb-0">
	                                                                        <h6 class="mb-0">{{ __('Options') }}</h6>
	                                                                    </div>
	                                                                </li>
                                                                    <li>
                                                                        <hr class="dropdown-divider">
                                                                    </li>
                                                                    <li>
                                                                        <a href="{{ route('dashboard.switch', $business->businessid) }}" class="dropdown-item">{{ __('Switch') }}</a>
                                                                    </li>
	                                                                <li>
	                                                                    <a href="#" data-bs-toggle="modal" data-bs-target="#editModal{{ $business->id }}" class="dropdown-item">{{ __('Modify') }}</a>
	                                                                </li>
	                                                                <li>
	                                                                    <a href="#" class="dropdown-item" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this agent?')) { document.getElementById('delete-form-{{ $business->id }}').submit(); }">{{ __('Remove') }}</a>

																		<form id="delete-form-{{ $business->id }}" action="{{ route('business.destroy', $business->id) }}" method="POST" style="display: none;">
																		    @csrf
																		    @method('DELETE')
																		</form>
	                                                                </li>
	                                                            </ul>
	                                                        </div><!-- dropdown -->
	                                                    </div>
	                                                </div><!-- .card-title-group -->
	                                                <div class="amount-wrap mt-3">
	                                                    <div class="amount h2 mb-2">{{ $business->businessid }}</div>
	                                                    <div class="d-flex flex-wrap align-items-center gap g-1">
	                                                        <div class="gap-col">
	                                                            <span class="badge text-bg-success-soft">
                                                                    <b>{{ $business->currency }}</b> | 
	                                                                <em class="icon ni ni-user"></em> {{ $business->name }} </span>
	                                                        </div>
	                                                    </div>
	                                                    <div class="d-flex flex-wrap gap g-3 mt-2 mb-2">
	                                                            <div class="gap-col">
	                                                                <div class="d-flex align-items-center">
	                                                                    <div class="amount h3 mb-0">{{ $business->country }}</div>
	                                                                    <!-- <span class="ms-1 small">{{ __('Float') }}</span> -->
	                                                                </div>
	                                                            </div>
	                                                            <div class="gap-col">
	                                                                <div class="d-flex align-items-center">
	                                                                    <div class="amount h3 mb-0">{{ $business->city }}</div>
	                                                                    <span class="ms-1 small">{{ $business->street }}</span>
	                                                                </div>
	                                                            </div>
	                                                        </div>
	                                                </div><!-- .amount-wrap -->
	                                            </div><!-- .card-body -->
	                                            <!-- <div class="nk-chart-nft-total-revenue m-n1">
	                                                <canvas data-nk-chart="line" id="totalRevenueChart" width="756" height="208" style="display: block; box-sizing: border-box; height: 104px; width: 378px;"></canvas>
	                                            </div> -->
	                                        </div><!-- .card -->



<!-- Add Update modal -->
<form action="{{ route('business.update', $business->id) }}" method="POST">
    @csrf <!-- Include CSRF token for security -->
    @method('PUT')
    <div class="modal fade" id="editModal{{ $business->id }}" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">{{ __('Add New Business') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Business name') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="name" value="{{ $business->name }}" class="form-control" placeholder="{{ __('Enter name') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Business type') }}</label>
                                <div class="form-control-wrap">
                                    <select name="type" class="js-select" data-search="true" data-sort="false" required="">
                                        <option selected value="{{ $business->type }}">{{ __((string) $business->type) }}</option>
                                        @foreach ($types as $type)
                                            <option value="{{ $type->id }}">{{ __((string) $type->type) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('E-mail address') }}</label>
                                <div class="form-control-wrap">
                                    <input type="mail" name="email" value="{{ $business->email }}" class="form-control" placeholder="{{ __('Enter business email') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Phone number') }}</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="phone" value="{{ $business->phone }}" class="form-control" placeholder="{{ __('Enter business phone number') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Countery') }}</label>
                                <div class="form-control-wrap">
                                    <select name="country" class="js-select" data-search="true" data-sort="false" required="">
                                        <option value="{{ $business->country }}">{{ $business->country }}</option>
                                        @foreach ($countries as $country)
                                            <option value="{{ $country->name }}">{{ $country->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Currency') }}</label>
                                <div class="form-control-wrap">
                                    <select name="currency" class="js-select" data-search="true" data-sort="false" required="">
                                        <option value="{{ $business->currency }}">{{ $business->currency }}</option>
                                        @foreach ($countries as $country)
                                            <option value="{{ $country->currency }}">{{ $country->currency }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('City/ State') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="city" value="{{ $business->city }}" class="form-control" placeholder="{{ __('Enter busines city') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Street') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="street" value="{{ $business->street }}" class="form-control" placeholder="{{ __('Enter busines location') }}" required="">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    <button type="submit" class="btn btn-md btn-primary">{{ __('Save Updates') }}</button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- End Update Agent modal -->


	                                    </div><!-- .col -->
	                                    @endforeach 
                                	</div>
                                </div><!-- .nk-block -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->


<!-- Add Agent modal -->
<form action="{{ route('business.add') }}" method="POST">
    @csrf <!-- Include CSRF token for security -->
    <div class="modal fade" id="addModal" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">{{ __('Add New Business') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Business name') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="name" class="form-control" placeholder="{{ __('Enter name') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Business type') }}</label>
                                <div class="form-control-wrap">
                                    <select name="type" class="js-select" data-search="true" data-sort="false" required="">
                                        <option value="">{{ __('Choose type') }}</option>
                                        @foreach ($types as $type)
                                            <option value="{{ $type->id }}">{{ __((string) $type->type) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('E-mail address') }}</label>
                                <div class="form-control-wrap">
                                    <input type="mail" name="email" value="{{ Auth::user()->email; }}" class="form-control" placeholder="{{ __('Enter business email') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Phone number') }}</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="phone" value="{{ Auth::user()->phone; }}" class="form-control" placeholder="{{ __('Enter business phone number') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Countery') }}</label>
                                <div class="form-control-wrap">
                                    <select name="country" class="js-select" data-search="true" data-sort="false" required="">
                                        <option value="">{{ __('Choose a country') }}</option>
                                        @foreach ($countries as $country)
                                            <option value="{{ $country->name }}">{{ $country->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Currency') }}</label>
                                <div class="form-control-wrap">
                                    <select name="currency" class="js-select" data-search="true" data-sort="false" required="">
                                        <option value="">{{ __('Choose a currency') }}</option>
                                        @foreach ($countries as $country)
                                            <option value="{{ $country->currency }}">{{ $country->currency }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('City/ State') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="city" class="form-control" placeholder="{{ __('Enter busines city') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Street') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="street" class="form-control" placeholder="{{ __('Enter busines location') }}" required="">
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

