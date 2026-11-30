@include('backend.layout.header')                


                <!-- content -->
                <div class="nk-content">
                    <div class="container-fluid">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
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
                                    <div class="col-xxl-12 d-flex">
                                        <button data-bs-toggle="modal" data-bs-target="#filterModal" type="button" class="btn btn-soft btn-primary btn-sm d-md-inline-flex"><em class="icon ni ni-filter"></em></button>
                                        <span class="badge text-bg-primary-soft p-2">{{ $period }}</span>
                                    </div>
                                    <div class="col-xxl-7">
                                        <div class="row g-gs">
                                            <div class="col-md-6">
                                                <a href="{{ route('sales.index') }}">
                                                <div class="card h-100">
                                                    <div class="card-body">
                                                        <div class="d-flex flex-column flex-sm-row-reverse align-items-sm-center justify-content-sm-between">
                                                            <div class="nk-chart-project-active js-pureknob" data-readonly="true" data-size="110" data-angle-offset="0.4" data-angle-start="1" data-angle-end="1" data-value="{{ $percentageOfMonth }}" data-track-width="0.15"></div>
                                                            <div class="card-title mb-0 mt-4 mt-sm-0">
                                                                <h5 class="title mb-3 mb-xl-5">Sales & income</h5>
                                                                <div class="amount h1">{{ number_format($totalSalesAmountCurrentMonth, 0) }}</div>
                                                                <div class="d-flex align-items-center smaller flex-wrap">
                                                                    <div class="change up">
                                                                        <em class="icon ni ni-upword-alt-fill"></em> +2.7%
                                                                    </div>
                                                                    <span class="text-light"> Income this month</span>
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
                                                            <div class="nk-chart-project-earnings">
                                                                <canvas data-nk-chart="bar" id="earningsChart"></canvas>
                                                            </div>
                                                            <div class="card-title mb-0 mt-4 mt-sm-0">
                                                                <h5 class="title mb-3 mb-xl-5">Expenses</h5>
                                                                <div class="amount h1">{{ number_format($totalExpensesAmountCurrentMonth, 0) }}</div>
                                                                <div class="d-flex align-items-center smaller flex-wrap">
                                                                    <div class="change up">
                                                                        <em class="icon ni ni-upword-alt-fill"></em> 10.5%
                                                                    </div>
                                                                    <span class="text-light">From last Week</span>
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
                                                            <div class="nk-chart-project-earnings">
                                                                <canvas data-nk-chart="line" id="totalClientsChart"></canvas>
                                                            </div>
                                                            <div class="card-title mb-0 mt-4 mt-sm-0">
                                                                <h5 class="title mb-3 mb-xl-5">Purchases</h5>
                                                                <div class="amount h1">{{ number_format($totalPurchasesAmountCurrentMonth, 0) }}</div>
                                                                <div class="d-flex align-items-center smaller flex-wrap">
                                                                    <div class="change up">
                                                                        <em class="icon ni ni-upword-alt-fill"></em> 2%
                                                                    </div>
                                                                    <span class="text-light">Than last month</span>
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
                                                            <div class="nk-chart-project-done js-pureknob" data-readonly="true" data-size="136" data-angle-offset="-.5" data-angle-start=".7" data-angle-end=".7" data-value="65" data-color-fg="#F24A8B" data-track-width="0.15">
                                                                <span class="knob-title small text-light">Profit / Loss</span>
                                                            </div>
                                                            <div class="card-title mb-0 mt-4 mt-sm-0">
                                                                <h5 class="title mb-3 mb-xl-5">Total Profit</h5>
                                                                <div class="amount h1">{{ number_format($totalSalesAmountCurrentMonth-$totalExpensesAmountCurrentMonth, 0) }}</div>
                                                                <div class="d-flex align-items-center smaller flex-wrap">
                                                                    <div class="change up">
                                                                        <em class="icon ni ni-upword-alt-fill"></em> 14.2%
                                                                    </div>
                                                                    <span class="text-light">From last week</span>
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
                                                        <h5 class="title">Business Overview</h5>
                                                    </div>
                                                    <div class="card-tools d-none d-sm-inline-block">
                                                        <a href="#" class="btn btn-sm btn-soft btn-secondary">Business Overview</a>
                                                    </div>
                                                </div><!-- .card-title-group -->
                                            </div><!-- .card-body -->
                                            <div class="card-body d-flex flex-column justify-content-between">
                                                <div class="row g-gs text-center">
                                                    <div class="col-6 col-sm-3">
                                                        <div class="amount h2 mb-0 text-secondary">{{ number_format($totalSalesAmountCurrentMonth, 0) }}</div>
                                                        <span class="smaller">Revenue</span>
                                                    </div>
                                                    <div class="col-6 col-sm-3">
                                                        <div class="amount h2 mb-0 text-primary">{{ number_format($totalPurchasesAmountCurrentMonth, 0) }}</div>
                                                        <span class="smaller">Purchases</span>
                                                    </div>
                                                    <div class="col-6 col-sm-3">
                                                        <div class="amount h2 mb-0 text-danger">{{ number_format($totalExpensesAmountCurrentMonth, 0) }}</div>
                                                        <span class="smaller">Expenses</span>
                                                    </div>
                                                    <div class="col-6 col-sm-3">
                                                        <div class="amount h2 mb-0 text-success">{{ number_format($totalSalesAmountCurrentMonth-$totalExpensesAmountCurrentMonth, 0) }}</div>
                                                        <span class="smaller">Profit</span>
                                                    </div>
                                                </div><!-- .row -->
                                                <div class="nk-chart-project-overview mt-3">
                                                    <canvas data-nk-chart="bar" id="projectsOverviewChart"></canvas>
                                                </div>
                                            </div><!-- .card-body -->
                                        </div><!-- .card -->
                                    </div><!-- .col -->
                                    <div class="col-xxl-7">
                                        <div class="card h-100">
                                            <div class="card-body py-2 flex-grow-0">
                                                <div class="card-title-group">
                                                    <div class="card-title">
                                                        <h5 class="title">Business Reports</h5>
                                                    </div>
                                                    <div class="card-tools d-none d-sm-inline-block">
                                                        <a href="#" class="btn btn-sm btn-soft btn-secondary">Export Report</a>
                                                    </div>
                                                </div><!-- .card-title-group -->
                                            </div><!-- .card-body -->
                                            <div class="table-responsive">
                                                <table class="table table-middle mb-0">
                                                    <thead class="table-light table-head-sm">
                                                        <tr>
                                                            <th class="tb-col">
                                                                <span class="overline-title">items</span>
                                                            </th>
                                                            <th class="tb-col tb-col-end tb-col-xxl">
                                                                <span class="overline-title">budget</span>
                                                            </th>
                                                            <th class="tb-col tb-col-end tb-col-sm">
                                                                <span class="overline-title">progress</span>
                                                            </th>
                                                            <th class="tb-col tb-col-end  tb-col-xxl">
                                                                <span class="overline-title">asign</span>
                                                            </th>
                                                            <th class="tb-col tb-col-end">
                                                                <span class="overline-title">status</span>
                                                            </th>
                                                            <th class="tb-col tb-col-end">
                                                                <span class="overline-title"><span class="d-none d-sm-inline-blcok">due</span> date</span>
                                                            </th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <td class="tb-col">
                                                                <div class="media-group">
                                                                    <div class="media media-md media-middle media-circle">
                                                                        <img src="./images/product/a.jpg" alt="">
                                                                    </div>
                                                                    <div class="media-text">
                                                                        <a href="#" class="title">Create Wireframe</a>
                                                                        <span class="text smaller">Esther Howard</span>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-xxl">
                                                                <span class="small">$32,400</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-sm">
                                                                <div class="d-flex align-items-center">
                                                                    <span class="small me-1">63%</span>
                                                                    <div class="progress progress-sm w-100">
                                                                        <div class="progress-bar bg-success" data-progress="63%"></div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end  tb-col-xxl">
                                                                <div class="media-group media-group-overlap">
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="David">
                                                                        <img src="./images/avatar/a.jpg" alt="">
                                                                    </div>
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="Sanjoy">
                                                                        <img src="./images/avatar/b.jpg" alt="">
                                                                    </div>
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="Kinchit">
                                                                        <img src="./images/avatar/c.jpg" alt="">
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="badge text-bg-info-soft">In progress</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="small">07 Sep 2022</span>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="tb-col">
                                                                <div class="media-group">
                                                                    <div class="media media-md media-middle media-circle">
                                                                        <img src="./images/product/b.jpg" alt="">
                                                                    </div>
                                                                    <div class="media-text">
                                                                        <a href="#" class="title">Divine Opulence</a>
                                                                        <span class="text smaller">Jenny Wilson</span>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-xxl">
                                                                <span class="small">$265,816</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-sm">
                                                                <div class="d-flex align-items-center">
                                                                    <span class="small me-1">100%</span>
                                                                    <div class="progress progress-sm w-100">
                                                                        <div class="progress-bar bg-success" data-progress="100%"></div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-xxl">
                                                                <div class="media-group media-group-overlap">
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="Alex Smith">
                                                                        <img src="./images/avatar/a.jpg" alt="">
                                                                    </div>
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="Alex Smith">
                                                                        <img src="./images/avatar/b.jpg" alt="">
                                                                    </div>
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="Alex Smith">
                                                                        <img src="./images/avatar/c.jpg" alt="">
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="badge text-bg-success-soft">Completed</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="small">12 Aug 2022</span>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="tb-col">
                                                                <div class="media-group">
                                                                    <div class="media media-md media-middle media-circle">
                                                                        <img src="./images/product/c.jpg" alt="">
                                                                    </div>
                                                                    <div class="media-text">
                                                                        <a href="#" class="title">Charto CRM</a>
                                                                        <span class="text smaller">Cody Fisher</span>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-xxl">
                                                                <span class="small">$9,538</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-sm">
                                                                <div class="d-flex align-items-center">
                                                                    <span class="small me-1">30%</span>
                                                                    <div class="progress progress-sm w-100">
                                                                        <div class="progress-bar bg-success" data-progress="30%"></div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-xxl">
                                                                <div class="media-group media-group-overlap">
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="Alex Smith">
                                                                        <img src="./images/avatar/a.jpg" alt="">
                                                                    </div>
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="Alex Smith">
                                                                        <img src="./images/avatar/b.jpg" alt="">
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="badge text-bg-info-soft">In progress</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="small">18 Oct 2022</span>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="tb-col">
                                                                <div class="media-group">
                                                                    <div class="media media-md media-middle media-circle">
                                                                        <img src="./images/product/d.jpg" alt="">
                                                                    </div>
                                                                    <div class="media-text">
                                                                        <a href="#" class="title">Mountain Trip Kit </a>
                                                                        <span class="text smaller">Savannah Nguyen</span>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-xxl">
                                                                <span class="small">$12,930</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-sm">
                                                                <div class="d-flex align-items-center">
                                                                    <span class="small me-1">0%</span>
                                                                    <div class="progress progress-sm w-100">
                                                                        <div class="progress-bar bg-success" data-progress="0%"></div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-xxl">
                                                                <div class="media-group media-group-overlap">
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="Jhon">
                                                                        <img src="./images/avatar/a.jpg" alt="">
                                                                    </div>
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="Marku">
                                                                        <img src="./images/avatar/b.jpg" alt="">
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="badge text-bg-warning-soft">Pending</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="small">25 Jul 2022</span>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="tb-col">
                                                                <div class="media-group">
                                                                    <div class="media media-md media-middle media-circle">
                                                                        <img src="./images/product/e.jpg" alt="">
                                                                    </div>
                                                                    <div class="media-text">
                                                                        <a href="#" class="title">Chat Application</a>
                                                                        <span class="text smaller">Jane Cooper</span>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-xxl">
                                                                <span class="small">$184,384</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-sm">
                                                                <div class="d-flex align-items-center">
                                                                    <span class="small me-1">80%</span>
                                                                    <div class="progress progress-sm w-100">
                                                                        <div class="progress-bar bg-success" data-progress="80%"></div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-xxl">
                                                                <div class="media-group media-group-overlap">
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="Kevin">
                                                                        <img src="./images/avatar/a.jpg" alt="">
                                                                    </div>
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="Ebadot">
                                                                        <img src="./images/avatar/b.jpg" alt="">
                                                                    </div>
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="Alex Smith">
                                                                        <img src="./images/avatar/c.jpg" alt="">
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="badge text-bg-info-soft">In progress</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="small">07 Sep 2022</span>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="tb-col">
                                                                <div class="media-group">
                                                                    <div class="media media-md media-middle media-circle">
                                                                        <img src="./images/product/a.jpg" alt="">
                                                                    </div>
                                                                    <div class="media-text">
                                                                        <a href="#" class="title">Mountain Trip Kit </a>
                                                                        <span class="text smaller">Jane Cooper</span>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-xxl">
                                                                <span class="small">$12,930</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-sm">
                                                                <div class="d-flex align-items-center">
                                                                    <span class="small me-1">36%</span>
                                                                    <div class="progress progress-sm w-100">
                                                                        <div class="progress-bar bg-success" data-progress="36%"></div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end tb-col-xxl">
                                                                <div class="media-group media-group-overlap">
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="Jane Smith">
                                                                        <img src="./images/avatar/a.jpg" alt="">
                                                                    </div>
                                                                    <div class="media media-xs media-circle media-border border-white" data-bs-toggle="tooltip" data-bs-placement="top" title="Alex Smith">
                                                                        <img src="./images/avatar/b.jpg" alt="">
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="badge text-bg-info-soft">In progress</span>
                                                            </td>
                                                            <td class="tb-col tb-col-end">
                                                                <span class="small">25 Jul 2022</span>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div><!-- .card -->
                                    </div><!-- .col -->






                                    <div class="col-md-6 col-xxl-4">
                                        <div class="card h-100">
                                            <div class="card-body">
                                                <div class="card-title-group">
                                                    <div class="card-title mb-0">
                                                        <h5 class="title">Sales Earnings</h5>
                                                    </div>
                                                    <div class="card-tools">
                                                        <div class="dropdown">
                                                            <a href="#" class="btn btn-sm btn-icon btn-zoom me-n1" data-bs-toggle="dropdown">
                                                                <em class="icon ni ni-more-v"></em>
                                                            </a>
                                                            <ul class="dropdown-menu dropdown-menu-sm dropdown-menu-end">
                                                                <li>
                                                                    <div class="dropdown-header pt-2 pb-0">
                                                                        <h6 class="mb-0">Options</h6>
                                                                    </div>
                                                                </li>
                                                                <li>
                                                                    <hr class="dropdown-divider">
                                                                </li>
                                                                <li>
                                                                    <a href="#" class="dropdown-item">7 Days</a>
                                                                </li>
                                                                <li>
                                                                    <a href="#" class="dropdown-item">15 Days</a>
                                                                </li>
                                                                <li>
                                                                    <a href="#" class="dropdown-item">30 Days</a>
                                                                </li>
                                                            </ul>
                                                        </div><!-- dropdown -->
                                                    </div>
                                                </div><!-- .card-title-group -->
                                                <div class="amount-wrap mt-3 mb-4">
                                                    <div class="amount h2 mb-1">TZS {{ number_format($totalSalesAmountCurrentMonth, 0) }}</div>
                                                    <div class="d-flex align-items-center smaller">
                                                        <div class="change up">
                                                            <em class="icon ni ni-trend-up"></em> +2%
                                                        </div>
                                                        <span>than last Week</span>
                                                    </div>
                                                </div><!-- .amount-wrap -->
                                                <div class="list-group-dotted">
                                                    <div class="list-group-wrap flex-column">
                                                        <div class="py-1 px-2">
                                                            <div class="d-flex flex-wrap justify-content-between">
                                                                <span class="small">2:30 PM</span>
                                                                <span class="small">$5,256.26</span>
                                                                <span class="change down small">-129.34</span>
                                                            </div>
                                                        </div>
                                                        <div class="py-1 px-2">
                                                            <div class="d-flex flex-wrap justify-content-between">
                                                                <span class="small">3:55 PM</span>
                                                                <span class="small">$5,837.34</span>
                                                                <span class="change up small">+539.84</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div><!-- .list-group-dotted -->
                                                <div class="nk-chart-project-avg-earnings mt-4">
                                                    <canvas data-nk-chart="line" id="avgEarningsChart"></canvas>
                                                </div>
                                            </div><!-- .card-body -->
                                        </div><!-- .card -->
                                    </div><!-- .col -->
                                    <div class="col-md-6 col-xxl-4">
                                        <div class="card h-100">
                                            <div class="card-body">
                                                <div class="card-title-group">
                                                    <div class="card-title">
                                                        <h5 class="title mb-1">Daily Task</h5>
                                                        <p class="small">Percentage of product a user demands</p>
                                                    </div>
                                                </div><!-- .card-title-group -->
                                                <ul class="nk-schedule mt-4">
                                                    <li class="nk-schedule-item">
                                                        <div class="nk-schedule-item-inner">
                                                            <div class="nk-schedule-symbol active"></div>
                                                            <div class="nk-schedule-content">
                                                                <span class="smaller">10:00</span>
                                                                <div class="h6 mb-0">IOS Dev Team Meeting</div>
                                                            </div>
                                                        </div>
                                                    </li>
                                                    <li class="nk-schedule-item">
                                                        <div class="nk-schedule-item-inner">
                                                            <div class="nk-schedule-symbol active"></div>
                                                            <div class="nk-schedule-content">
                                                                <span class="smaller">12:00</span>
                                                                <div class="h6 mb-0">Believing is the absence of doubt</div>
                                                            </div>
                                                        </div>
                                                    </li>
                                                    <li class="nk-schedule-item">
                                                        <div class="nk-schedule-item-inner">
                                                            <div class="nk-schedule-symbol"></div>
                                                            <div class="nk-schedule-content">
                                                                <span class="smaller">16:00</span>
                                                                <div class="h6 mb-0">Start with a baseline</div>
                                                            </div>
                                                        </div>
                                                    </li>
                                                    <li class="nk-schedule-item">
                                                        <div class="nk-schedule-item-inner">
                                                            <div class="nk-schedule-symbol"></div>
                                                            <div class="nk-schedule-content">
                                                                <span class="smaller">18:00</span>
                                                                <div class="h6 mb-0">Break through self doubt and fear</div>
                                                            </div>
                                                        </div>
                                                    </li>
                                                </ul>
                                            </div><!-- .card-body -->
                                        </div><!-- .card -->
                                    </div><!-- .col -->
                                    <div class="col-xxl-4">
                                        <div class="card h-100">
                                            <div class="card-body py-2 flex-grow-0">
                                                <div class="card-title-group">
                                                    <div class="card-title">
                                                        <h5 class="title">My Employees</h5>
                                                    </div>
                                                    <div class="card-tools d-none d-sm-inline-block">
                                                        <a href="{{ route('employee.index', Auth::user()->id) }}" class="btn btn-sm btn-soft btn-secondary"><span>Add Member</span></a>
                                                    </div>
                                                </div><!-- .card-title-group -->
                                            </div><!-- .card-body -->
                                            <div class="table-responsive">
                                                <table class="table table-middle mb-0">
                                                    <thead class="table-light table-head-sm">
                                                        <tr>
                                                            <th class="tb-col">
                                                                <span class="overline-title">members</span>
                                                            </th>
                                                            <th class="tb-col tb-col-end">
                                                                <span class="overline-title">Role</span>
                                                            </th>
                                                            <th class="tb-col tb-col-end">
                                                                <span class="overline-title">E-mail</span>
                                                            </th>
                                                            <th class="tb-col tb-col-end">
                                                                <span class="overline-title">Expire Date</span>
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
                                                                <span class="small">{{ $employee->role }}</span>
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
                                                                                    <a data-bs-toggle="modal" data-bs-target="#editModal{{ $employee->id }}"><em class="icon ni ni-edit"></em><span>Edit</span></a>
                                                                                </li>
                                                                                <li>
                                                                                    <a href="#" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this transaction?')) { document.getElementById('delete-form-{{ $employee->id }}').submit(); }"><em class="icon ni ni-trash"></em><span>Delete</span></a>
                                                                                    <!-- Hidden Delete Form -->
                                                                                    <form id="delete-form-{{ $employee->id }}" action="{{ route('profile.destroy', $employee->id) }}" method="POST" style="display: none;">
                                                                                        @csrf
                                                                                        @method('DELETE')
                                                                                    </form>
                                                                                </li>
                                                                                <li>
                                                                                    <a href="#"><em class="icon ni ni-eye"></em><span>View Profile</span></a>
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
                    <h5 class="modal-title" id="scrollableLabel">Advanced Search</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                @if (Auth::user()->role == "Owner")
                <form action="{{ route('dashboard.filter') }}" method="POST">
                @csrf <!-- Include CSRF token for security -->
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-9">
                            <div class="form-group">
                                <label class="form-label">Time Range</label>
                                <select class="form-control input-lg" name="period" id="period" required="">
                                    <option value="">Choose Period</option>
                                    <option value="TD">Today</option>
                                    <option value="LD">Yesterday</option>
                                    <option value="CW">This Week</option>
                                    <option value="LW">Last Week</option>
                                    <option value="CM">Current Month</option>
                                    <option value="LM">Previous Month</option>
                                    <option value="CY">Current Year</option>
                                    <option value="LY">Previous Year</option>
                                    <option value="LT">Life Time</option>
                                </select>
                             </div>
                        </div>
                        <div class="col-lg-3">
                            <label class="form-label" style="color: #fff;">|</label>
                            <div class="form-control-wrap">
                                <button type="submit" class="btn btn-soft btn-primary">Search</button>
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
                                <label class="form-label">Start Date</label>
                                <div class="form-control-wrap">
                                    <input type="date" name="stdate" class="form-control" placeholder="Eg. Vodacom" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="form-label">End Date</label>
                                <div class="form-control-wrap">
                                    <input type="date" name="endate" class="form-control" placeholder="Enter agent code" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <label class="form-label" style="color: #fff;">|</label>
                            <div class="form-control-wrap">
                                <button type="submit" class="btn btn-soft btn-primary">Search</button>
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
                                <label class="form-label">Transaction Date</label>
                                <div class="form-control-wrap">
                                    <input type="date" name="transdate" class="form-control" placeholder="" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <label class="form-label" style="color: #fff;">|</label>
                            <div class="form-control-wrap">
                                <button type="submit" class="btn btn-soft btn-primary">Search</button>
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