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
                


                <div class="nk-block-head">
                    <div class="nk-block-head-between flex-wrap gap g-2">
                        <div class="nk-block-head-content">
                            <h2 class="nk-block-title">{{ __('Analytics') }}</h1>
                                <nav>
                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                        @foreach ($TransYears as $yr)
                                        <li class="breadcrumb-item"><a href="{{ route('dashboard.analytics', ['year' => $yr->year]) }}">{{ $yr->year }}</a></li>
                                        @endforeach
                                        <li class="breadcrumb-item active" aria-current="page">{{ __('Summary-') }}{{ __($period) }}</li>
                                    </ol>
                                </nav>
                        </div>
                    </div><!-- .nk-block-head-between -->
                </div><!-- .nk-block-head -->






                <div class="row g-gs">
                    <div class="col-md-4">
                        <div class="card h-100">
                            <div class="card-body flex-grow-0 py-2">
                                <div class="card-title-group">
                                    <div class="card-title">
                                        <h5 class="title">{{ __('Sales (TZS)') }}</h5>
                                    </div>
                                    
                                </div><!-- .card-title-group -->
                            </div><!-- .card-body -->
                            <div class="table-responsive mb-3">
                                <table class="table table-middle mb-0">
                                    <tbody>
                                        @foreach ($salesAmount as $sale)
                                        <tr>
                                            <td class="tb-col">
                                                <div class="media-group">
                                                    <div class="media media-md flex-shrink-0 media-middle media-circle">
                                                        <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="">
                                                    </div>
                                                    <div class="media-text">
                                                        <a href="" class="title">{{ \App\Support\Prefs::number($sale->amounttotal, 0) }} </a>
                                                        <span class="text smaller">{{ \Carbon\Carbon::parse($sale->month)->format('M-y') }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div><!-- .card -->
                    </div>

                    <div class="col-md-4">
                        <div class="card h-100">
                            <div class="card-body flex-grow-0 py-2">
                                <div class="card-title-group">
                                    <div class="card-title">
                                        <h5 class="title">{{ __('Expenses (TZS)') }}</h5>
                                    </div>
                                    
                                </div><!-- .card-title-group -->
                            </div><!-- .card-body -->
                            <div class="table-responsive mb-3">
                                <table class="table table-middle mb-0">
                                    <tbody>
                                        @foreach ($expensesAmount as $exp)
                                        <tr>
                                            <td class="tb-col">
                                                <div class="media-group">
                                                    <div class="media media-md flex-shrink-0 media-middle media-circle">
                                                        <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="">
                                                    </div>
                                                    <div class="media-text">
                                                        <a href="" class="title">{{ \App\Support\Prefs::number($exp->amounttotal, 0) }} </a>
                                                        <span class="text smaller">{{ \Carbon\Carbon::parse($exp->month)->format('M-y') }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div><!-- .card -->
                    </div>

                    <div class="col-md-4">
                        <div class="card h-100">
                            <div class="card-body flex-grow-0 py-2">
                                <div class="card-title-group">
                                    <div class="card-title">
                                        <h5 class="title">{{ __('Purhases (TZS)') }}</h5>
                                    </div>
                                    
                                </div><!-- .card-title-group -->
                            </div><!-- .card-body -->
                            <div class="table-responsive mb-3">
                                <table class="table table-middle mb-0">
                                    <tbody>
                                        @foreach ($PurchasesAmount as $p)
                                        <tr>
                                            <td class="tb-col">
                                                <div class="media-group">
                                                    <div class="media media-md flex-shrink-0 media-middle media-circle">
                                                        <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="">
                                                    </div>
                                                    <div class="media-text">
                                                        <a href="" class="title">{{ \App\Support\Prefs::number($p->amounttotal, 0) }} </a>
                                                        <span class="text smaller">{{ \Carbon\Carbon::parse($p->month)->format('M-y') }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div><!-- .card -->
                    </div>
                </div>




            </div>
        </div>
    </div>
</div> <!-- .nk-content -->




@include('backend.layout.footer') 

<script src="{{ asset('backend/assets/js/charts/project-manage-chart.js') }}"></script>