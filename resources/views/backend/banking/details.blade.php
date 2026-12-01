@include('backend.layout.header')   

                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('Bank Details') }}</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('banking.index') }}">{{ __('Transactions') }}</a></li>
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
                                                    <a href="{{ route('banking.info.add') }}" class="btn btn-primary d-none d-md-inline-flex" data-bs-toggle="modal" data-bs-target="#addModal">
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
	                                    @foreach ($BankInfos as $bankinfo)
	                                    <div class="col-sm-12 col-xl-6">
	                                        <div class="card h-100 overflow-hidden">
	                                            <div class="card-body pb-0">
	                                                <div class="card-title-group">
	                                                    <div class="media-group">
	                                                        <div class="media media-sm media-middle media-circle text-bg-primary">
	                                                            <em class="icon ni ni-coins"></em>
	                                                        </div>
	                                                        <div class="media-text">
	                                                            <h4>{{ $bankinfo->bank }}</h4>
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
	                                                                    <a href="#" data-bs-toggle="modal" data-bs-target="#editModal{{ $bankinfo->id }}" class="dropdown-item">{{ __('Modify') }}</a>
	                                                                </li>
	                                                                <li>
	                                                                    <a href="{{ route('banking.index') }}" class="dropdown-item">{{ __('Transactions') }}</a>
	                                                                </li>
	                                                                <li>
	                                                                    <a href="#" class="dropdown-item" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this agent?')) { document.getElementById('delete-form-{{ $bankinfo->id }}').submit(); }">{{ __('Remove') }}</a>

																		<form id="delete-form-{{ $bankinfo->id }}" action="{{ route('banking.info.destroy', $bankinfo->id) }}" method="POST" style="display: none;">
																		    @csrf
																		    @method('DELETE')
																		</form>
	                                                                </li>
	                                                            </ul>
	                                                        </div><!-- dropdown -->
	                                                    </div>
	                                                </div><!-- .card-title-group -->
	                                                <div class="amount-wrap mt-3">
	                                                    <div class="amount h2 mb-2">{{ $bankinfo->accno }}</div>
	                                                    <div class="d-flex flex-wrap align-items-center gap g-1">
	                                                        <div class="gap-col">
	                                                            <span class="badge text-bg-success-soft">
	                                                                <em class="icon ni ni-user"></em> {{ $bankinfo->accname }} </span>
	                                                        </div>
	                                                    </div>
	                                                    <div class="d-flex flex-wrap gap g-3 mt-2 mb-2">
	                                                            <div class="gap-col">
	                                                                <div class="d-flex align-items-center">
	                                                                    <div class="amount h3 mb-0">{{ \App\Support\Prefs::number($bankinfo->balance, 0) }}</div>
	                                                                    <span class="ms-1 small">{{ __('Balance') }}</span>
	                                                                </div>
	                                                            </div>
	                                                            <div class="gap-col">
	                                                                <div class="d-flex align-items-center">
	                                                                    <div class="amount h3 mb-0">|</div>
	                                                                    <span class="ms-1 small">{{ $bankinfo->acctype }}</span>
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
<form action="{{ route('banking.info.update', $bankinfo->id) }}" method="POST">
    @csrf <!-- Include CSRF token for security -->
    @method('PUT')
    <div class="modal fade" id="editModal{{ $bankinfo->id }}" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">{{ __('Modify Bank |') }} {{ $bankinfo->agentno}}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Bank Name') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="bank" value="{{ $bankinfo->bank }}" class="form-control" placeholder="{{ __('Eg. CRDB') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Account number') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="accno" value="{{ $bankinfo->accno }}" class="form-control" placeholder="{{ __('Enter account number') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Account Name') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="accname" value="{{ $bankinfo->accname }}" class="form-control" placeholder="{{ __('Enter account name') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Balance (TZS)') }}</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="balance" value="{{ $bankinfo->balance }}" class="form-control" placeholder="{{ __('Enter amount (TZS)') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
		                <div class="form-group">
		                    <label>{{ __('Account Type') }}</label>
			                    <select class="form-control input-lg" name="acctype" id="acctype" required="">
			                        <option value="{{ $bankinfo->acctype }}">{{ $bankinfo->service }}</option>
			                        <option value="Sales account">{{ __('Sales account') }}</option>
                                    <option value="Expenses account">{{ __('Expenses account') }}</option>
                                    <option value="Capital account">{{ __('Capital account') }}</option>
                                    <option value="Saving account">{{ __('Saving account') }}</option>
			                    </select>
			                 </div>
			            </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Remarks') }}</label>
                                <div class="form-control-wrap">
                                    <textarea class="form-control" rows="2" name="remarks" placeholder="{{ __('Write remarks here (if any)') }}">{{ $bankinfo->remarks }}</textarea>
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


	                                    </div><!-- .col -->
	                                    @endforeach 
                                	</div>
                                </div><!-- .nk-block -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->


<!-- Add Account modal -->
<form action="{{ route('banking.info.add') }}" method="POST">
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
                                <label class="form-label">{{ __('Bank Name') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="bank" class="form-control" placeholder="{{ __('Eg. CRDB') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Account number') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="accno" class="form-control" placeholder="{{ __('Enter account number') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Account Name') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="accname" class="form-control" placeholder="{{ __('Enter account name') }}" required="">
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
		                    <label>{{ __('Account type') }}</label>
			                    <select class="form-control input-lg" name="acctype" id="acctype" required="">
			                        <option value="">{{ __('Choose account type') }}</option>
			                        <option value="Sales account">{{ __('Sales account') }}</option>
			                        <option value="Expenses account">{{ __('Expenses account') }}</option>
			                        <option value="Capital account">{{ __('Capital account') }}</option>
			                        <option value="Saving account">{{ __('Saving account') }}</option>
			                    </select>
			                 </div>
			            </div>
                        <div class="col-lg-6">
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

