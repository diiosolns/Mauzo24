@include('backend.layout.header')   

                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('Reasons & Services') }}</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('dropdown.index') }}">{{ __('Manage') }}</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">{{ __('Reasons & Services') }}</li>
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
                                                    <a href="{{ route('dropdown.add') }}" class="btn btn-primary d-none d-md-inline-flex" data-bs-toggle="modal" data-bs-target="#addModal">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>{{ __('Add New') }}</span>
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
                                        <div class="col-sm-6 col-xxl-3">
                                            <div class="card h-100 overflow-hidden">
                                                <div class="col-sep">
                                                    <div class="card-body">
                                                        <div class="card-title-group align-items-start">
                                                            <div class="card-title">
                                                                <h4 class="title mb-0">{{ __('Services') }}</h4>
                                                                <span class="small">{{ __('Manage income services') }}</span>
                                                            </div>
                                                            <div class="card-tools">
                                                                <div class="dropdown">
                                                                    <a href="#" class="btn btn-sm btn-icon btn-zoom me-n1" data-bs-toggle="dropdown">
                                                                        <em class="icon ni ni-more-v"></em>
                                                                    </a>
                                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                                        <li>
                                                                            <div class="dropdown-header pt-2 pb-0">
                                                                                <h6 class="mb-0">{{ __('Quick Actions') }}</h6>
                                                                            </div>
                                                                        </li>
                                                                        <li>
                                                                            <hr class="dropdown-divider">
                                                                        </li>
                                                                        <li>
                                                                            <a data-bs-toggle="modal" data-bs-target="#addModal" class="dropdown-item">{{ __('Add new') }}</a>
                                                                        </li>
                                                                        <li>
                                                                            <a href="#" class="dropdown-item">{{ __('Settings') }}</a>
                                                                        </li>
                                                                    </ul>
                                                                </div><!-- dropdown -->
                                                            </div>
                                                        </div><!-- .card-title-group -->
                                                    </div><!-- .card-body -->
                                                    <ul class="list-group list-group-flush">
                                                        @foreach ($dropdowns as $dropdown)
                                                        @if ($dropdown->cat === 'Source')
                                                        <li class="list-group-item py-3 d-flex justify-content-between align-items-center">
                                                            <div class="d-flex align-items-center">
                                                                <img src="{{ asset('backend/images/icon/c.png') }}" class="me-2" alt="service">
                                                                <a href="{{ route('service.index', $dropdown->id) }}" class="h6">{{ $dropdown->keyword; }} - {{ $dropdown->rate; }}%</a>
                                                            </div>
                                                            <a href="#" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this record?')) { document.getElementById('delete-form-{{ $dropdown->id }}').submit(); }" class="text-danger"><em class="icon ni ni-trash"></em><span>{{ __('Remove') }}</span></a>
                                                            <!-- Hidden Delete Form -->
                                                            <form id="delete-form-{{ $dropdown->id }}" action="{{ route('service.destroy', $dropdown->id) }}" method="POST" style="display: none;">
                                                                @csrf
                                                                @method('DELETE')
                                                            </form>
                                                        </li>
                                                        @endif
                                                        @endforeach 
                                                    </ul>
                                                </div>
                                            </div><!-- .card -->
                                        </div>

                                        <div class="col-sm-6 col-xxl-3">
                                            <div class="card h-100 overflow-hidden">
                                                <div class="col-sep">
                                                    <div class="card-body">
                                                        <div class="card-title-group align-items-start">
                                                            <div class="card-title">
                                                                <h4 class="title mb-0">{{ __('Reasons') }}</h4>
                                                                <span class="small">{{ __('Manage reasons for expenses') }}</span>
                                                            </div>
                                                            <div class="card-tools">
                                                                <div class="dropdown">
                                                                    <a href="#" class="btn btn-sm btn-icon btn-zoom me-n1" data-bs-toggle="dropdown">
                                                                        <em class="icon ni ni-more-v"></em>
                                                                    </a>
                                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                                        <li>
                                                                            <div class="dropdown-header pt-2 pb-0">
                                                                                <h6 class="mb-0">{{ __('Quick Actions') }}</h6>
                                                                            </div>
                                                                        </li>
                                                                        <li>
                                                                            <hr class="dropdown-divider">
                                                                        </li>
                                                                        <li>
                                                                            <a data-bs-toggle="modal" data-bs-target="#addModal" class="dropdown-item">{{ __('Add new') }}</a>
                                                                        </li>
                                                                        <li>
                                                                            <a href="#" class="dropdown-item">{{ __('Settings') }}</a>
                                                                        </li>
                                                                    </ul>
                                                                </div><!-- dropdown -->
                                                            </div>
                                                        </div><!-- .card-title-group -->
                                                    </div><!-- .card-body -->
                                                    <ul class="list-group list-group-flush">
                                                        @foreach ($dropdowns as $dropdown)
                                                        @if ($dropdown->cat === 'Reason')
                                                        <li class="list-group-item py-3 d-flex justify-content-between align-items-center">
                                                            <div class="d-flex align-items-center">
                                                                <img src="{{ asset('backend/images/icon/a.png') }}" class="me-2" alt="service">
                                                                <a href="{{ route('service.index', $dropdown->id) }}" class="h6">{{ $dropdown->keyword; }} - {{ $dropdown->rate; }}%</a>
                                                            </div>
                                                            <a href="#" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this record?')) { document.getElementById('delete-form-{{ $dropdown->id }}').submit(); }" class="text-danger"><em class="icon ni ni-trash"></em><span>{{ __('Remove') }}</span></a>
                                                            <!-- Hidden Delete Form -->
                                                            <form id="delete-form-{{ $dropdown->id }}" action="{{ route('service.destroy', $dropdown->id) }}" method="POST" style="display: none;">
                                                                @csrf
                                                                @method('DELETE')
                                                            </form>
                                                        </li>
                                                        @endif
                                                        @endforeach 
                                                    </ul>
                                                </div>
                                            </div><!-- .card -->
                                        </div>



                                	</div>
                                </div><!-- .nk-block -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->


<!-- Add Agent modal -->
<form action="{{ route('dropdown.store') }}" method="POST">
    @csrf <!-- Include CSRF token for security -->
    <div class="modal fade" id="addModal" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">{{ __('Add New service/ reason') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Service or Reason') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="keyword" class="form-control" placeholder="{{ __('Enter name') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Rate') }}</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="rate" class="form-control" placeholder="{{ __('Enter rate Eg. 80') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Type') }}</label>
                                <div class="form-control-wrap">
                                    <select name="cat" class="js-select" data-search="true" data-sort="false" required="">
                                       <option value="">{{ __('Choose type') }}</option>
                                       <option value="Source">{{ __('Service') }}</option>
                                       <option value="Reason">{{ __('Reason') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Renarks') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="remarks" class="form-control" placeholder="{{ __('Write remarks here') }}" >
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

