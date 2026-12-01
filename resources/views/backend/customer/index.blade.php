@include('backend.layout.header')   

                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('Customers & Suppliers') }}</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('customer.index') }}">{{ __('Manage') }}</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">{{ __('Customers & Suppliers') }}</li>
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
                                                    <a href="{{ route('customer.add') }}" class="btn btn-primary d-none d-md-inline-flex" data-bs-toggle="modal" data-bs-target="#addModal">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>{{ __('Add customer') }}</span>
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
                                        <div class="col-md-9">
                                            <div class="d-flex">
                                            </div>
                                        <table class="datatable-init table" data-nk-container="table-responsive">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Full Name') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('E-mail') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Type') }}</span>
                                                    </th>
                                                    <th class="tb-col tb-col-xl">
                                                        <span class="overline-title">{{ __('Location') }}</span>
                                                    </th>
                                                    <th class="tb-col tb-col-xl">
                                                        <span class="overline-title">{{ __('Date') }}</span>
                                                    </th>
                                                    <th class="tb-col tb-col-end">
                                                        <span class="overline-title"><em class="icon ni ni-more-v"></em></span>
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($customers as $customer)
                                                <tr>
                                                    <td class="tb-col">
                                                        <div class="media-group">
                                                            <div class="media media-md media-middle media-circle">
                                                                <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="service">
                                                            </div>
                                                            <div class="media-text">
                                                                <a href="{{ route('customer.show', $customer->id) }}" class="title">{{ $customer->name }}</a>
                                                                <span class="small text">{{ $customer->phone }}</span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="tb-col">{{ $customer->email }}</td>
                                                    <td class="tb-col">{{ __((string) $customer->type) }}</td>
                                                    <td class="tb-col">{{ $customer->location }}</td>
                                                    <td class="tb-col tb-col-xl">{{ \Carbon\Carbon::parse($customer->created_at)->format('Y-m-d') }}</td>
                                                    <td class="tb-col tb-col-end">
                                                        <div class="dropdown">
                                                            <a href="#" class="btn btn-sm btn-icon btn-zoom me-n1" data-bs-toggle="dropdown">
                                                                <em class="icon ni ni-more-v"></em>
                                                            </a>
                                                            <div class="dropdown-menu dropdown-menu-sm dropdown-menu-end">
                                                                <div class="dropdown-content py-1">
                                                                    <ul class="link-list link-list-hover-bg-primary link-list-md">
                                                                        <li>
                                                                            <a href="{{ route('customer.show', $customer->id) }}"><em class="icon ni ni-eye"></em><span>{{ __('View Details') }}</span></a>
                                                                        </li>
                                                                        <li>
                                                                            <a data-bs-toggle="modal" data-bs-target="#editModal{{ $customer->id }}"><em class="icon ni ni-edit"></em><span>{{ __('Edit') }}</span></a>
                                                                        </li>
                                                                        <li>
                                                                            <a href="#" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this customer?')) { document.getElementById('delete-form-{{ $customer->id }}').submit(); }"><em class="icon ni ni-trash"></em><span>{{ __('Delete') }}</span></a>
                                                                            <!-- Hidden Delete Form -->
                                                                            <form id="delete-form-{{ $customer->id }}" action="{{ route('customer.destroy', $customer->id) }}" method="POST" style="display: none;">
                                                                                @csrf
                                                                                @method('DELETE')
                                                                            </form>
                                                                        </li>
                                                                    </ul>
                                                                </div>
                                                            </div>
                                                        </div><!-- dropdown -->
                                                    </td>
                                                </tr>






<!-- Add Record modal -->
<form action="{{ route('customer.update', $customer->id) }}" method="POST">
     @csrf <!-- Include CSRF token for security -->
    @method('PUT')
    <div class="modal fade" id="editModal{{ $customer->id }}" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">{{ __('Update Customer/ Spplier') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Full name') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="name" value="{{ $customer->name }}" class="form-control" placeholder="{{ __('Enter name') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('E-mail address') }}</label>
                                <div class="form-control-wrap">
                                    <input type="mail" name="email" value="{{ $customer->email }}"  class="form-control" placeholder="{{ __('Enter email address') }}" >
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Phone number') }}</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="phone" value="{{ $customer->phone }}"  class="form-control" placeholder="{{ __('Enter phone number') }}" >
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Type') }}</label>
                                <div class="form-control-wrap">
                                    <select name="type" class="js-select" data-search="true" data-sort="false" required="">
                                        <option value="{{ $customer->type }}">{{ __((string) $customer->type) }}</option>
                                        <option value="Customer">{{ __('Customer') }}</option>
                                        <option value="Supplier">{{ __('Supplier') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Location') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="location" value="{{ $customer->localion }}" class="form-control" placeholder="{{ __('Enter physical address') }}" >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    <button type="submit" class="btn btn-md btn-primary">{{ __('Update Record') }}</button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- End Add Agent modal -->







                                                @endforeach 
                                            </tbody>
                                        </table>
                                        </div><!-- .col -->
                                                <div class="col-md-3">
                                                    <div class="card-body d-flex flex-column justify-content-center">
                                                        <div class="total-profit-data">
                                                            <div class="amount-wrap pb-4">
                                                                <div class="amount h2 mb-0 fw-bold"><span class="smaller"></span> {{ __('People :') }} {{ \App\Support\Prefs::number(($totalCustomer+$totalSpplier),0) }}</div>
                                                            </div>
                                                            <ul class="nk-data-list-group d-flex flex-column flex-sm-row flex-md-column gap g-4 pt-5">
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-success-soft">
                                                                        <em class="icon ni ni-users"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ \App\Support\Prefs::number($totalCustomer,0) }}</div>
                                                                        <span class="smaller">{{ __('My customers') }}</span>
                                                                    </div>
                                                                </li>
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-danger-soft">
                                                                        <em class="icon ni ni-users"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ \App\Support\Prefs::number($totalSpplier,0) }}</div>
                                                                        <span class="smaller">{{ __('My suppliers') }}</span>
                                                                    </div>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div><!-- .card-body -->
                                                </div><!-- .col -->
                                        </div><!-- .row -->





                                    </div>
                                </div><!-- .nk-block -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->


<!-- Add Record modal -->
<form action="{{ route('customer.store') }}" method="POST">
    @csrf <!-- Include CSRF token for security -->
    <div class="modal fade" id="addModal" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">{{ __('Add Customer/ Spplier') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Full name') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="name" class="form-control" placeholder="{{ __('Enter name') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('E-mail address') }}</label>
                                <div class="form-control-wrap">
                                    <input type="mail" name="email"  class="form-control" placeholder="{{ __('Enter email address') }}" >
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Phone number') }}</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="phone"  class="form-control" placeholder="{{ __('Enter phone number') }}" >
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Type') }}</label>
                                <div class="form-control-wrap">
                                    <select name="type" class="js-select" data-search="true" data-sort="false" required="">
                                        <option value="">{{ __('Choose a type') }}</option>
                                        <option value="Customer">{{ __('Customer') }}</option>
                                        <option value="Supplier">{{ __('Supplier') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Location') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="location" class="form-control" placeholder="{{ __('Enter physical address') }}" >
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

