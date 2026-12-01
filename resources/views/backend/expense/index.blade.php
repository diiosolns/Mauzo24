@include('backend.layout.header')   

                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('Expenses') }}</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('expense.add') }}">{{ __('Add new') }}</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">{{ __('Manage') }}</li>
                                                    </ol>
                                                </nav>
                                        </div>
                                        <div class="nk-block-head-content">
                                            <ul class="d-flex">
                                                <li>
                                                    <a href="{{ route('expense.add') }}" class="btn btn-md d-md-none btn-primary">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>{{ __('Add') }}</span>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a href="{{ route('expense.add') }}" class="btn btn-primary d-none d-md-inline-flex">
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
                                            <div class="d-flex">
                                                <button data-bs-toggle="modal" data-bs-target="#filterModal" type="button" class="btn btn-soft btn-primary btn-sm d-md-inline-flex"><em class="icon ni ni-filter"></em></button>
                                                <span class="badge text-bg-primary-soft p-2">{{ __($period) }}</span>
                                            </div>
                                        <table class="datatable-init table" data-nk-container="table-responsive">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Reason') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Category') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Qnty') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Amount') }}</span>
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
                                                @foreach ($expenses as $expense)
                                                <tr>
                                                    <td class="tb-col">
                                                        <div class="media-group">
                                                            <div class="media media-md media-middle media-circle">
                                                                <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="service">
                                                            </div>
                                                            <div class="media-text">
                                                                <a href="{{ route('expense.show', $expense->id) }}" class="title">{{ __((string) $expense->expensename) }}</a>
                                                                <span class="small text">{{ $expense->orderno }}</span>
                                                                @if (($expense->approval ?? 'Accepted') !== 'Accepted')<span class="badge text-bg-warning-soft">{{ __((string) $expense->approval) }}</span>@endif
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="tb-col">{{ __((string) $expense->category) }}</td>
                                                    <td class="tb-col">{{ \App\Support\Prefs::number($expense->qnty, 0) }}</td>
                                                    <td class="tb-col">{{ \App\Support\Prefs::number($expense->amount, 0) }}</td>
                                                    <td class="tb-col tb-col-xl">{{ \Carbon\Carbon::parse($expense->expdate)->format('Y-m-d') }}</td>
                                                    <td class="tb-col tb-col-end">
                                                        <div class="dropdown">
                                                            <a href="#" class="btn btn-sm btn-icon btn-zoom me-n1" data-bs-toggle="dropdown">
                                                                <em class="icon ni ni-more-v"></em>
                                                            </a>
                                                            <div class="dropdown-menu dropdown-menu-sm dropdown-menu-end">
                                                                <div class="dropdown-content py-1">
                                                                    <ul class="link-list link-list-hover-bg-primary link-list-md">
                                                                        @if (($expense->approval ?? 'Accepted') === 'Pending')
                                                                        @can('expenses.approve')
                                                                        <li>
                                                                            <form action="{{ route('expense.approve', $expense->id) }}" method="POST">@csrf
                                                                                <button type="submit" class="btn btn-link link-list-item p-0 px-3"><em class="icon ni ni-check-circle"></em><span>{{ __('Approve') }}</span></button>
                                                                            </form>
                                                                        </li>
                                                                        @endcan
                                                                        @endif
                                                                        @can('expenses.update')
                                                                        <li>
                                                                            <a href="{{ route('expense.edit', $expense->id) }}"><em class="icon ni ni-edit"></em><span>{{ __('Edit') }}</span></a>
                                                                        </li>
                                                                        @endcan
                                                                        @can('expenses.delete')
                                                                        <li>
                                                                            <a href="#" onclick="event.preventDefault(); if(confirm('Reverse this expense? It stays on record but is no longer counted, and any account payment is returned.')) { document.getElementById('delete-form-{{ $expense->id }}').submit(); }"><em class="icon ni ni-undo"></em><span>{{ __('Reverse') }}</span></a>
                                                                            <!-- Hidden Delete Form -->
                                                                            <form id="delete-form-{{ $expense->id }}" action="{{ route('expense.destroy', $expense->id) }}" method="POST" style="display: none;">
                                                                                @csrf
                                                                                @method('DELETE')
                                                                            </form>
                                                                        </li>
                                                                        @endcan
                                                                        <li>
                                                                            <a href="{{ route('expense.show', $expense->id) }}"><em class="icon ni ni-eye"></em><span>{{ __('View Details') }}</span></a>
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
                                                    <div class="card h-100">
                                                        <div class="card-body flex-grow-0 py-2">
                                                            <div class="card-title-group">
                                                                <div class="card-title">
                                                                    <h5 class="title">{{ __('Expense Reasons') }}</h5>
                                                                </div>
                                                                <div class="card-tools d-none d-sm-inline-block">
                                                                    <a href="{{ route('service.index', Auth::user()->id) }}" class="btn btn-sm btn-soft btn-secondary"><span>{{ __('See all') }}</span> <em class="icon ni ni-chevron-right"></em></a>
                                                                </div>
                                                            </div><!-- .card-title-group -->
                                                        </div><!-- .card-body -->
                                                        <div class="table-responsive">
                                                            <table class="table table-middle mb-0">
                                                                <tbody>
                                                                    @foreach ($Dropdowns as $cat)
                                                                    <tr>
                                                                        <td class="tb-col">
                                                                            <div class="media-group">
                                                                                <div class="media media-md flex-shrink-0 media-middle media-circle">
                                                                                    <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="">
                                                                                </div>
                                                                                <div class="media-text">
                                                                                    <a href="{{ route('expense.index') }}" class="title">{{ __((string) $cat->keyword) }}</a>
                                                                                    <span class="text smaller">{{ __((string) $cat->cat) }}</span>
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
                                                                                                <a href="{{ route('service.index', $cat->id) }}"><em class="icon ni ni-edit"></em><span>{{ __('Add new') }}</span></a>
                                                                                            </li>
                                                                                            <li>
                                                                                                <a href="{{ route('service.index', $cat->id) }}"><em class="icon ni ni-eye"></em><span>{{ __('View Details') }}</span></a>
                                                                                            </li>
                                                                                            <li>
                                                                                                <a href="#" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this cat?')) { document.getElementById('delete-form-{{ $cat->id }}').submit(); }"><em class="icon ni ni-trash"></em><span>{{ __('Delete') }}</span></a>
                                                                                                <!-- Hidden Delete Form -->
                                                                                                <form id="delete-form-{{ $cat->id }}" action="{{ route('service.destroy', $cat->id) }}" method="POST" style="display: none;">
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
                                                    </div><!-- .card -->
                                                </div><!-- .col -->
                                            </div><!-- .row -->
                                    </div><!-- .card -->
                                </div><!-- .nk-block -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->


<!-- Filter Records Modal -->
    <div class="modal fade" id="filterModal" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">{{ __('Advanced Search') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                @if (Auth::user()->role == "Owner")
                <form action="{{ route('expense.filter') }}" method="POST">
                @csrf <!-- Include CSRF token for security -->
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-9">
                            <div class="form-group">
                                <label class="form-label">{{ __('Time Range') }}</label>
                                <select class="form-control input-lg" name="period" id="period" required="">
                                    <option value="">{{ __('Choose Period') }}</option>
                                    <option value="TD">{{ __('Today') }}</option>
                                    <option value="LD">{{ __('Yesterday') }}</option>
                                    <option value="CW">{{ __('This Week') }}</option>
                                    <option value="LW">{{ __('Last Week') }}</option>
                                    <option value="CM">{{ __('Current Month') }}</option>
                                    <option value="LM">{{ __('Previous Month') }}</option>
                                    <option value="CY">{{ __('Current Year') }}</option>
                                    <option value="LY">{{ __('Previous Year') }}</option>
                                    <option value="LT">{{ __('Life Time') }}</option>
                                </select>
                             </div>
                        </div>
                        <div class="col-lg-3">
                            <label class="form-label" style="color: #fff;">|</label>
                            <div class="form-control-wrap">
                                <button type="submit" class="btn btn-soft btn-primary">{{ __('Search') }}</button>
                            </div>
                        </div>
                    </div>
                </div>
                </form>
                <form action="{{ route('expense.filter') }}" method="POST">
                @csrf <!-- Include CSRF token for security -->
                <div class="modal-footer">
                    <div class="row mb-3">
                    <div class="col-lg-5">
                            <div class="form-group">
                                <label class="form-label">{{ __('Start Date') }}</label>
                                <div class="form-control-wrap">
                                    <input type="date" name="stdate" class="form-control" placeholder="{{ __('Eg. Vodacom') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="form-label">{{ __('End Date') }}</label>
                                <div class="form-control-wrap">
                                    <input type="date" name="endate" class="form-control" placeholder="{{ __('Enter agent code') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <label class="form-label" style="color: #fff;">|</label>
                            <div class="form-control-wrap">
                                <button type="submit" class="btn btn-soft btn-primary">{{ __('Search') }}</button>
                            </div>
                        </div>
                    </div>
                </div>
                </form>
                @elseif (Auth::user()->role == "Worker")
                <form action="{{ route('expense.filter') }}" method="POST">
                @csrf <!-- Include CSRF token for security -->
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-lg-8">
                            <div class="form-group">
                                <label class="form-label">{{ __('Transaction Date') }}</label>
                                <div class="form-control-wrap">
                                    <input type="date" name="transdate" class="form-control" placeholder="" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <label class="form-label" style="color: #fff;">|</label>
                            <div class="form-control-wrap">
                                <button type="submit" class="btn btn-soft btn-primary">{{ __('Search') }}</button>
                            </div>
                        </div>
                    </div>
                </div>
                </form>
                @endif
            </div>
        </div>
    </div>
<!-- End Filter Records Modal -->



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