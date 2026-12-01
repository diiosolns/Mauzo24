@include('backend.layout.header')                


                <!-- content -->
                <div class="nk-content">
                    <div class="container-fluid">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2 align-items-center">
                                        <div class="nk-block-head-content">
                                            <button data-bs-toggle="modal" data-bs-target="#filterModal" type="button" class="btn btn-soft btn-primary btn-sm d-md-inline-flex"><em class="icon ni ni-filter"></em></button>
                                            <span class="badge text-bg-primary-soft p-2">{{ __($period) }}</span>
                                        </div><!-- .nk-block-head-content -->
                                        <div class="nk-block-head-content">
                                            <a href="{{ route('transaction.scan') }}" type="button" class="btn btn-soft btn-success btn-sm d-md-inline-flex"><em class="icon ni ni-scan"></em></a>
                                        </div><!-- .nk-block-head-content -->
                                    </div> 
                                </div>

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
                                    <div class="col-xxl-7">
                                        <div class="row g-gs">
                                            <div class="col-md-6">
                                                <a href="{{ route('sales.index') }}">
                                                <div class="card h-100">
                                                    <div class="card-body">
                                                        <div class="d-flex flex-column flex-sm-row-reverse align-items-sm-center justify-content-sm-between">
                                                            <div class="d-none d-sm-inline-block nk-chart-project-active js-pureknob" data-readonly="true" data-size="110" data-angle-offset="0.4" data-angle-start="1" data-angle-end="1" data-value="{{ $percentageOfMonth }}" data-track-width="0.15"></div>
                                                            <div class="card-title mb-0 mt-4 mt-sm-0">
                                                                <h5 class="title mb-3 mb-xl-5">{{ __('Sales & income') }}</h5>
                                                                <div class="amount h1">{{ \App\Support\Prefs::number($totalSalesAmountCurrentMonth, 0) }}</div>
                                                                <div class="d-flex align-items-center smaller flex-wrap">
                                                                    <div class="change up">
                                                                        <em class="icon ni ni-upword-alt-fill"></em> +2.7%
                                                                    </div>
                                                                    <span class="text-light"> {{ __('Income this month') }}</span>
                                                                </div>
                                                            </div>
                                                        </div><!-- .row -->
                                                    </div><!-- .card-body -->
                                                </div><!-- .card -->
                                                </a>
                                            </div><!-- .col -->
                                            <div class="col-md-6">
                                                <a href="{{ route('expense.index') }}">
                                                <div class="card h-100">
                                                    <div class="card-body">
                                                        <div class="d-flex flex-column flex-sm-row-reverse align-items-sm-center justify-content-sm-between gx-xl-5">
                                                            <div class="d-none d-sm-inline-block nk-chart-project-earnings">
                                                                <canvas data-nk-chart="bar" id="earningsChart"></canvas>
                                                            </div>
                                                            <div class="card-title mb-0 mt-4 mt-sm-0">
                                                                <h5 class="title mb-3 mb-xl-5">{{ __('Expenses') }}</h5>
                                                                <div class="amount h1">{{ \App\Support\Prefs::number($totalExpensesAmountCurrentMonth, 0) }}</div>
                                                                <div class="d-flex align-items-center smaller flex-wrap">
                                                                    <div class="change up">
                                                                        <em class="icon ni ni-upword-alt-fill"></em> 10.5%
                                                                    </div>
                                                                    <span class="text-light">{{ __('From last Week') }}</span>
                                                                </div>
                                                            </div>
                                                        </div><!-- .row -->
                                                    </div><!-- .card-body -->
                                                </div><!-- .card -->
                                                </a>
                                            </div><!-- .col -->
                                            <div class="col-md-6">
                                                <a href="{{ route('purchases.index') }}">
                                                <div class="card h-100">
                                                    <div class="card-body">
                                                        <div class="d-flex flex-column flex-sm-row-reverse align-items-sm-center justify-content-sm-between gx-xl-5">
                                                            <div class="d-none d-sm-inline-block nk-chart-project-earnings">
                                                                <canvas data-nk-chart="line" id="totalClientsChart"></canvas>
                                                            </div>
                                                            <div class="card-title mb-0 mt-4 mt-sm-0">
                                                                <h5 class="title mb-3 mb-xl-5">{{ __('Purchases') }}</h5>
                                                                <div class="amount h1">{{ \App\Support\Prefs::number($totalPurchasesAmountCurrentMonth, 0) }}</div>
                                                                <div class="d-flex align-items-center smaller flex-wrap">
                                                                    <div class="change up">
                                                                        <em class="icon ni ni-upword-alt-fill"></em> 2%
                                                                    </div>
                                                                    <span class="text-light">{{ __('Than last month') }}</span>
                                                                </div>
                                                            </div>
                                                        </div><!-- .row -->
                                                    </div><!-- .card-body -->
                                                </div><!-- .card -->
                                                </a>
                                            </div><!-- .col -->
                                            <div class="col-md-6">
                                                <a href="{{ route('wakala.transactions') }}">
                                                <div class="card h-100">
                                                    <div class="card-body">
                                                        <div class="d-flex flex-column flex-sm-row-reverse align-items-sm-center justify-content-sm-between gx-xl-5">
                                                            <div class="d-none d-sm-inline-block nk-chart-project-done js-pureknob" data-readonly="true" data-size="136" data-angle-offset="-.5" data-angle-start=".7" data-angle-end=".7" data-value="65" data-color-fg="#F24A8B" data-track-width="0.15">
                                                                <span class="knob-title small text-light">{{ __('Profit / Loss') }}</span>
                                                            </div>
                                                            <div class="card-title mb-0 mt-4 mt-sm-0">
                                                                <h5 class="title mb-3 mb-xl-5">{{ __('Total Profit') }}</h5>
                                                                <div class="amount h1">{{ \App\Support\Prefs::number($totalSalesAmountCurrentMonth-$totalExpensesAmountCurrentMonth, 0) }}</div>
                                                                <div class="d-flex align-items-center smaller flex-wrap">
                                                                    <div class="change up">
                                                                        <em class="icon ni ni-upword-alt-fill"></em> 14.2%
                                                                    </div>
                                                                    <span class="text-light">{{ __('From last week') }}</span>
                                                                </div>
                                                            </div>
                                                        </div><!-- .row -->
                                                    </div><!-- .card-body -->
                                                </div><!-- .card -->
                                                </a>
                                            </div><!-- .col -->
                                        </div><!-- .row -->
                                    </div><!-- .col -->





                                    <div class="col-xxl-5">
                                        <div class="card h-100 col-sep">
                                            <div class="card-body py-2 flex-grow-0">
                                                <div class="card-title-group">
                                                    <div class="card-title">
                                                        <h5 class="title">{{ __('Business Overview') }}</h5>
                                                    </div>
                                                    <div class="card-tools d-none d-sm-inline-block">
                                                        <a href="{{ route('dashboard.analytics') }}" class="btn btn-sm btn-soft btn-secondary">{{ __('Business Overview') }}</a>
                                                    </div>
                                                </div><!-- .card-title-group -->
                                            </div><!-- .card-body -->
                                            <div class="card-body d-flex flex-column justify-content-between">
                                                <div class="row g-gs text-center">
                                                    <div class="col-6 col-sm-3">
                                                        <div class="amount h2 mb-0 text-secondary">{{ \App\Support\Prefs::number($totalSalesAmountCurrentMonth, 0) }}</div>
                                                        <span class="smaller">{{ __('Revenue') }}</span>
                                                    </div>
                                                    <div class="col-6 col-sm-3">
                                                        <div class="amount h2 mb-0 text-primary">{{ \App\Support\Prefs::number($totalPurchasesAmountCurrentMonth, 0) }}</div>
                                                        <span class="smaller">{{ __('Purchases') }}</span>
                                                    </div>
                                                    <div class="col-6 col-sm-3">
                                                        <div class="amount h2 mb-0 text-danger">{{ \App\Support\Prefs::number($totalExpensesAmountCurrentMonth, 0) }}</div>
                                                        <span class="smaller">{{ __('Expenses') }}</span>
                                                    </div>
                                                    <div class="col-6 col-sm-3">
                                                        <div class="amount h2 mb-0 text-success">{{ \App\Support\Prefs::number($totalSalesAmountCurrentMonth-$totalExpensesAmountCurrentMonth, 0) }}</div>
                                                        <span class="smaller">{{ __('Profit') }}</span>
                                                    </div>
                                                </div><!-- .row -->
                                                <div class="nk-chart-project-overview mt-3">
                                                    <canvas data-nk-chart="bar" id="projectsOverviewChart"></canvas>
                                                </div>
                                            </div><!-- .card-body -->
                                        </div><!-- .card -->
                                    </div><!-- .col -->








                                    <div class="col-xxl-4">
                                        <div class="card h-100">
                                            <div class="card-body py-2 flex-grow-0">
                                                <div class="card-title-group">
                                                    <div class="card-title">
                                                        <h5 class="title">{{ __('My Employees') }}</h5>
                                                    </div>
                                                    <div class="card-tools d-none d-sm-inline-block">
                                                        <a href="{{ route('employee.index', Auth::user()->id) }}" class="btn btn-sm btn-soft btn-secondary"><span>{{ __('Add Member') }}</span></a>
                                                    </div>
                                                </div><!-- .card-title-group -->
                                            </div><!-- .card-body -->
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
                                                            <th class="tb-col tb-col-end tb-col-sm">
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
                                                            <td class="tb-col tb-col-end tb-col-sm">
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
                                        </div><!-- .card -->
                                    </div><!-- .col -->
                                </div><!-- .row -->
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
                <form action="{{ route('dashboard.filter') }}" method="POST">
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
                <form action="{{ route('dashboard.filter') }}" method="POST">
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
                <form action="{{ route('dashboard.filter') }}" method="POST">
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


@include('backend.layout.footer') 

<script src="{{ asset('backend/assets/js/charts/project-manage-chart.js') }}"></script>