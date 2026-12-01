@include('backend.layout.header')                

<!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('Employees') }}</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('employee.add') }}">{{ __('Add new') }}</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">{{ __('Manage') }}</li>
                                                    </ol>
                                                </nav>
                                        </div>
                                        <div class="nk-block-head-content">
                                            <ul class="d-flex">
                                                <li>
                                                    <a href="{{ route('employee.add') }}" class="btn btn-md d-md-none btn-primary">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>{{ __('Add') }}</span>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a href="{{ route('employee.add') }}" class="btn btn-primary d-none d-md-inline-flex">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>{{ __('Add Employee') }}</span>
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
                                        <div class="col-md-12">
                                            
                                            <div class="table-responsive">
                                            <table class="table table-middle mb-0">
                                                    <thead class="table-light table-head-sm">
                                                        <tr>
                                                            <th class="tb-col">
                                                                <span class="overline-title">{{ __('members') }}</span>
                                                            </th>
                                                            <th class="tb-col tb-col-end">
                                                                <span class="overline-title">{{ __('Role') }}</span>
                                                            </th>
                                                            <th class="tb-col tb-col-end">
                                                                <span class="overline-title">{{ __('E-mail') }}</span>
                                                            </th>
                                                            <th class="tb-col tb-col-end">
                                                                <span class="overline-title">{{ __('Expire Date') }}</span>
                                                            </th>
                                                            <th class="tb-col tb-col-end ">
                                                                <span class="overline-title"><em class="icon ni ni-more-v"></em></span>
                                                            </th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($Employees as $employee)
                                                        <tr>
                                                            <td class="tb-col">
                                                                <div class="media-group">
                                                                    <div class="media media-md media-middle media-circle">
                                                                        <img src="backend/images/users/{{ $employee->userimg }}" alt="">
                                                                    </div>
                                                                    <div class="media-text">
                                                                        <a href="{{ route('employee.show', $employee->id) }}" class="title">{{ $employee->name }}</a>
                                                                        <span class="text smaller">{{ $employee->phone }}</span>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="small">{{ __((string) $employee->role) }}</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="small">{{ $employee->email }}</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="small">{{ $employee->expdate }}</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end ">
                                                                <div class="dropdown">
                                                                    <a href="#" class="btn btn-sm btn-icon btn-zoom me-n1" data-bs-toggle="dropdown">
                                                                        <em class="icon ni ni-more-v"></em>
                                                                    </a>
                                                                    <div class="dropdown-menu dropdown-menu-sm dropdown-menu-end">
                                                                        <div class="dropdown-content py-1">
                                                                            <ul class="link-list link-list-hover-bg-primary link-list-md">
                                                                                 <li>
                                                                                    <a href="{{ route('employee.show', $employee->id) }}">
                                                                                        <em class="icon ni ni-eye"></em>
                                                                                        <span>{{ __('View Profile') }}</span>
                                                                                    </a>
                                                                                </li>
                                                                                <li>
                                                                                    <a href="{{ route('employee.edit', $employee->id) }}">
                                                                                        <em class="icon ni ni-edit"></em>
                                                                                        <span>{{ __('Edit Profile') }}</span>
                                                                                    </a>
                                                                                </li>
                                                                                <li>
                                                                                    <a href="{{ route('employee.edit', $employee->id) }}">
                                                                                        <em class="icon ni ni-edit"></em>
                                                                                        <span>{{ __('Change Password') }}</span>
                                                                                    </a>
                                                                                </li>
                                                                                <li>
                                                                                    <a href="#" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this employee?')) { document.getElementById('delete-form-{{ $employee->id }}').submit(); }"><em class="icon ni ni-trash"></em><span>{{ __('Delete') }}</span></a>
                                                                                    <!-- Hidden Delete Form -->
                                                                                    <form id="delete-form-{{ $employee->id }}" action="{{ route('employee.destroy', $employee->id) }}" method="POST" style="display: none;">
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
                                                        @endforeach 
                                                    </tbody>
                                                </table>

                                            </div>

                                        </div><!-- .col -->
                                                
                                            </div><!-- .row -->
                                    </div><!-- .card -->
                                </div><!-- .nk-block -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->



<!--  Add Reason & Service Modal -->
<form action="{{ route('customer.store') }}" method="POST">
    @csrf <!-- Include CSRF token for security -->
    <div class="modal fade" id="addModal" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">{{ __('Add Reason or Source') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Reason or source') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="keyword" class="form-control" placeholder="{{ __('Enter reason or source') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Rate') }}</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="rate"  class="form-control" placeholder="{{ __('Eg: 80') }}" >
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Category') }}</label>
                                <div class="form-control-wrap">
                                    <select name="cat" class="js-select" data-search="true" data-sort="false" required="">
                                        <option value="">{{ __('Choose a category') }}</option>
                                        <option value="Reason">{{ __('Reason for expense') }}</option>
                                        <option value="Source">{{ __('Source of income') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Remarks') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="remarks" class="form-control" placeholder="{{ __('Enter remarks (if any)') }}" >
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
<!-- End Add Reason & Service Modal -->

@include('backend.layout.footer') 

<script src="{{ asset('backend/assets/js/charts/project-manage-chart.js') }}"></script>