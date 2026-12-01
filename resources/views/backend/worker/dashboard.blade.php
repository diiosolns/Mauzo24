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
                
                                <div class="row g-gs">
                                    <div class="col-xxl-7">
                                        <div class="row g-gs">
                                            <div class="col-md-6">
                                                <a href="{{ route('sales.index') }}">
                                                <div class="card h-100">
                                                    <div class="card-body">
                                                        <div class="d-flex flex-column flex-sm-row-reverse align-items-sm-center justify-content-sm-between">
                                                            <div class="nk-chart-project-active js-pureknob" data-readonly="true" data-size="110" data-angle-offset="0.4" data-angle-start="1" data-angle-end="1" data-value="{{ $percentageOfMonth }}" data-track-width="0.15"></div>
                                                            <div class="card-title mb-0 mt-4 mt-sm-0">
                                                                <h5 class="title mb-3 mb-xl-5">{{ __('Sales & income') }}</h5>
                                                                <div class="amount h1">{{ \App\Support\Prefs::number($totalSalesAmountToday, 0) }}</div>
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
                                                            <div class="nk-chart-project-earnings">
                                                                <canvas data-nk-chart="bar" id="earningsChart"></canvas>
                                                            </div>
                                                            <div class="card-title mb-0 mt-4 mt-sm-0">
                                                                <h5 class="title mb-3 mb-xl-5">{{ __('Expenses') }}</h5>
                                                                <div class="amount h1">{{ \App\Support\Prefs::number($totalExpensesAmountToday, 0) }}</div>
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
                                                            <div class="nk-chart-project-earnings">
                                                                <canvas data-nk-chart="line" id="totalClientsChart"></canvas>
                                                            </div>
                                                            <div class="card-title mb-0 mt-4 mt-sm-0">
                                                                <h5 class="title mb-3 mb-xl-5">{{ __('Purchases') }}</h5>
                                                                <div class="amount h1">{{ \App\Support\Prefs::number($totalPurchasesAmountToday, 0) }}</div>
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
                                                            <div class="nk-chart-project-done js-pureknob" data-readonly="true" data-size="136" data-angle-offset="-.5" data-angle-start=".7" data-angle-end=".7" data-value="65" data-color-fg="#F24A8B" data-track-width="0.15">
                                                                <span class="knob-title small text-light">{{ __('Wakala') }}</span>
                                                            </div>
                                                            <div class="card-title mb-0 mt-4 mt-sm-0">
                                                                <h5 class="title mb-3 mb-xl-5">{{ __('Wakala') }}</h5>
                                                                <div class="amount h1">{{ \App\Support\Prefs::number($totalWakalaAmountToday, 0) }}</div>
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
                                </div><!-- .row -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->

@include('backend.layout.footer') 

<script src="{{ asset('backend/assets/js/charts/project-manage-chart.js') }}"></script>