@include('backend.layout.header')   

                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('Wakala Details') }}</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('wakala.transactions') }}">{{ __('Transactions') }}</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">{{ __('Details') }}</li>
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
                                                    <a href="{{ route('wakala.info.add') }}" class="btn btn-primary d-none d-md-inline-flex" data-bs-toggle="modal" data-bs-target="#addModal">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>{{ __('Add Record') }}</span>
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
	                                    @foreach ($wakalainfos as $wakalainfo)
	                                    <div class="col-sm-12 col-xl-6">
	                                        <div class="card h-100 overflow-hidden">
	                                            <div class="card-body pb-0">
	                                                <div class="card-title-group">
	                                                    <div class="media-group">
	                                                        <div class="media media-sm media-middle media-circle text-bg-primary">
	                                                            <em class="icon ni ni-coins"></em>
	                                                        </div>
	                                                        <div class="media-text">
	                                                            <h4>{{ $wakalainfo->service }}</h4>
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
	                                                                    <a href="#" data-bs-toggle="modal" data-bs-target="#editModal{{ $wakalainfo->id }}" class="dropdown-item">{{ __('Modify') }}</a>
	                                                                </li>
                                                                    <li>
                                                                        <a href="#" data-bs-toggle="modal" data-bs-target="#capitalModal{{ $wakalainfo->id }}" class="dropdown-item">{{ __('Update Capital') }}</a>
                                                                    </li>
	                                                                <li>
	                                                                    <a href="{{ route('wakala.transactions') }}" class="dropdown-item">{{ __('Transactions') }}</a>
	                                                                </li>
	                                                                <li>
	                                                                    <a href="#" class="dropdown-item" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this agent?')) { document.getElementById('delete-form-{{ $wakalainfo->id }}').submit(); }">{{ __('Remove') }}</a>

																		<form id="delete-form-{{ $wakalainfo->id }}" action="{{ route('wakala.info.destroy', $wakalainfo->id) }}" method="POST" style="display: none;">
																		    @csrf
																		    @method('DELETE')
																		</form>
	                                                                </li>
	                                                            </ul>
	                                                        </div><!-- dropdown -->
	                                                    </div>
	                                                </div><!-- .card-title-group -->
	                                                <div class="amount-wrap mt-3">
	                                                    <div class="amount h2 mb-2">{{ $wakalainfo->agentno }}</div>
	                                                    <div class="d-flex flex-wrap align-items-center gap g-1">
	                                                        <div class="gap-col">
	                                                            <span class="badge text-bg-success-soft">
	                                                                <em class="icon ni ni-user"></em> {{ $wakalainfo->agentname }} </span>
	                                                        </div>
	                                                    </div>
	                                                    <div class="d-flex flex-wrap gap g-3 mt-2 mb-2">
	                                                            <div class="gap-col">
	                                                                <div class="d-flex align-items-center">
	                                                                    <div class="amount h3 mb-0">{{ \App\Support\Prefs::number($wakalainfo->balance, 0) }}</div>
	                                                                    <span class="ms-1 small">{{ __('Float') }}</span>
	                                                                </div>
	                                                            </div>
	                                                            <div class="gap-col">
	                                                                <div class="d-flex align-items-center">
	                                                                    <div class="amount h3 mb-0">{{ \App\Support\Prefs::number($wakalainfo->capital, 0) }}</div>
	                                                                    <span class="ms-1 small">{{ __('Capital') }}</span>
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
<form action="{{ route('wakala.info.update', $wakalainfo->id) }}" method="POST">
    @csrf <!-- Include CSRF token for security -->
    @method('PUT')
    <div class="modal fade" id="editModal{{ $wakalainfo->id }}" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">{{ __('Modify Agent |') }} {{ $wakalainfo->agentno}}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Operator Name') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="operator" value="{{ $wakalainfo->operator }}" class="form-control" placeholder="{{ __('Eg. Vodacom') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Agent Code') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="agentno" value="{{ $wakalainfo->agentno }}" class="form-control" placeholder="{{ __('Enter agent code') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Agent Name') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="agentname" value="{{ $wakalainfo->agentname }}" class="form-control" placeholder="{{ __('Enter agent name') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Capital (TZS)') }}</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="capital" value="{{ $wakalainfo->capital }}" class="form-control" placeholder="{{ __('Enter amount (TZS)') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Balance (TZS)') }}</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="balance" value="{{ $wakalainfo->balance }}" class="form-control" placeholder="{{ __('Enter amount (TZS)') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
		                <div class="form-group">
		                    <label>{{ __('Operator Service') }}</label>
			                    <select class="form-control input-lg" name="service" id="service" required="">
			                        <option value="{{ $wakalainfo->service }}">{{ $wakalainfo->service }}</option>
			                        <option value="Airtel Money">{{ __('Airtel Money') }}</option>
			                        <option value="M-Pesa">{{ __('M-Pesa') }}</option>
			                        <option value="Tigo Pesa">{{ __('Tigo Pesa') }}</option>
			                        <option value="Halo Pesa">{{ __('Halo Pesa') }}</option>
			                        <option value="TTCL Pesa">{{ __('TTCL Pesa') }}</option>
			                        <option value="Lipa Namba">{{ __('Lipa Namba') }}</option>
			                    </select>
			                 </div>
			            </div>
                        <div class="col-lg-12">
                            <div class="form-group">
                                <label class="form-label">{{ __('Remarks') }}</label>
                                <div class="form-control-wrap">
                                    <textarea class="form-control" rows="2" name="remarks" placeholder="{{ __('Write remarks here (if any)') }}">{{ $wakalainfo->remarks }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    <button type="submit" class="btn btn-md btn-primary">{{ __('Update Info.') }}</button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- End Update Agent modal -->


<!-- Add Capital modal -->
<form action="{{ route('wakala.info.capital', $wakalainfo->id) }}" method="POST">
    @csrf <!-- Include CSRF token for security -->
    @method('PUT')
    <div class="modal fade" id="capitalModal{{ $wakalainfo->id }}" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">{{ __('Update Capital |') }} {{ $wakalainfo->service}} ({{ $wakalainfo->agentno}})</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Amount') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="amount" class="form-control" placeholder="{{ __('Eg. Vodacom') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                        <div class="form-group">
                            <label>{{ __('Amount Type') }}</label>
                                <select class="form-control input-lg" name="type" id="type" required="">
                                    <option value="">{{ __('Choose amount type') }}</option>
                                    <option value="Cash">{{ __('Cash') }}</option>
                                    <option value="Float">{{ __('Float') }}</option>
                                </select>
                             </div>
                        </div>
                        <div class="col-lg-12">
                            <div class="form-check">
                              <input class="form-check-input" type="radio" name="action" id="incrementRadio" value="increment">
                              <label class="form-check-label" for="incrementRadio">
                                {{ __('Increment capital by this amount') }}
                              </label>
                            </div>
                            <div class="form-check">
                              <input class="form-check-input" type="radio" name="action" id="reduceRadio" value="reduce">
                              <label class="form-check-label" for="reduceRadio">
                                {{ __('Reduce capital by this amount') }}
                              </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    <button type="submit" class="btn btn-md btn-primary">{{ __('Update Capital') }}</button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- End Capital modal -->



	                                    </div><!-- .col -->
	                                    @endforeach 
                                	</div>
                                </div><!-- .nk-block -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->


<!-- Add Agent modal -->
<form action="{{ route('wakala.info.add') }}" method="POST">
    @csrf <!-- Include CSRF token for security -->
    <div class="modal fade" id="addModal" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">{{ __('Add New Agent') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Operator Name') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="operator" class="form-control" placeholder="{{ __('Eg. Vodacom') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Agent Code') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="agentno" class="form-control" placeholder="{{ __('Enter agent code') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Agent Name') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="agentname" class="form-control" placeholder="{{ __('Enter agent name') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Capital (TZS)') }}</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="capital" class="form-control" placeholder="{{ __('Enter amount (TZS)') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Balance (TZS)') }}</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="balance" class="form-control" placeholder="{{ __('Enter amount (TZS)') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
		                <div class="form-group">
		                    <label>{{ __('Operator Service') }}</label>
			                    <select class="form-control input-lg" name="service" id="service" required="">
			                        <option value="">{{ __('Select service') }}</option>
			                        <option value="Airtel Money">{{ __('Airtel Money') }}</option>
			                        <option value="M-Pesa">{{ __('M-Pesa') }}</option>
			                        <option value="Tigo Pesa">{{ __('Tigo Pesa') }}</option>
			                        <option value="Halo Pesa">{{ __('Halo Pesa') }}</option>
			                        <option value="TTCL Pesa">{{ __('TTCL Pesa') }}</option>
			                        <option value="Lipa Namba">{{ __('Lipa Namba') }}</option>
			                    </select>
			                 </div>
			            </div>
                        <div class="col-lg-12">
                            <div class="form-group">
                                <label class="form-label">{{ __('Remarks') }}</label>
                                <div class="form-control-wrap">
                                    <textarea class="form-control" rows="2" name="remarks" placeholder="{{ __('Write remarks here (if any)') }}"></textarea>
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

