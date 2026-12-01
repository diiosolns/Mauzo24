@include('backend.layout.header')   

                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ $customer->name }}</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('customer.index') }}">{{ __('transs & Suppliers') }}</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">{{ __((string) $customer->type) }}</li>
                                                    </ol>
                                                </nav>
                                        </div>
                                        <div class="nk-block-head-content">
                                            <ul class="d-flex">
                                                <li><small>{{ $customer->phone }} | </small></li>
                                                <li><small>{{ $customer->email }} | </small></li>
                                                <li><small>{{ $customer->location }}</small></li>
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
                                                        <span class="overline-title">{{ __('Trans ID') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Amount (TZS)') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Paid (TZS)') }}</span>
                                                    </th>
                                                    <th class="tb-col tb-col-xl">
                                                        <span class="overline-title">{{ __('Type') }}</span>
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
                                                @foreach ($customer->transactions as $trans)
                                                <tr>
                                                    <td class="tb-col">
                                                        <div class="media-group">
                                                            <div class="media media-md media-middle media-circle">
                                                                <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="service">
                                                            </div>
                                                            <div class="media-text">
                                                                <a href="{{ route('sales.show', $trans->transid) }}" class="title">{{ $trans->transid }}</a>
                                                                <span class="small text">{{ $trans->transname }}</span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="tb-col">{{ \App\Support\Prefs::number($trans->amounttotal	,0) }}</td>
                                                    <td class="tb-col">{{ \App\Support\Prefs::number($trans->amountpaid,0) }}</td>
                                                    <td class="tb-col">{{ __((string) $trans->type) }}</td>
                                                    <td class="tb-col tb-col-xl">{{ \Carbon\Carbon::parse($trans->transdate)->format('Y-m-d') }}</td>
                                                    <td class="tb-col tb-col-end">
                                                        <div class="dropdown">
                                                            <a href="#" class="btn btn-sm btn-icon btn-zoom me-n1" data-bs-toggle="dropdown">
                                                                <em class="icon ni ni-more-v"></em>
                                                            </a>
                                                            <div class="dropdown-menu dropdown-menu-sm dropdown-menu-end">
                                                                <div class="dropdown-content py-1">
                                                                    <ul class="link-list link-list-hover-bg-primary link-list-md">
                                                                        <li>
                                                                            <a href="{{ route('sales.show', $trans->transid) }}"><em class="icon ni ni-eye"></em><span>{{ __('View Details') }}</span></a>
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
                                                <div class="col-md-3">
                                                    <div class="card-body d-flex flex-column justify-content-center">
                                                        <div class="total-profit-data">
                                                            <div class="amount-wrap pb-4">
                                                                <div class="amount h2 mb-0 fw-bold"><span class="smaller"></span> {{ __('TZS') }}  {{ \App\Support\Prefs::number(($TotalBuy+$TotalSale),0) }}</div>
                                                            </div>
                                                            <ul class="nk-data-list-group d-flex flex-column flex-sm-row flex-md-column gap g-4 pt-5">
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-success-soft">
                                                                        <em class="icon ni ni-coins"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ \App\Support\Prefs::number($TotalSale,0) }}</div>
                                                                        <span class="smaller">{{ __('Revenue') }}</span>
                                                                    </div>
                                                                </li>
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-danger-soft">
                                                                        <em class="icon ni ni-coins"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ \App\Support\Prefs::number($TotalSale-$PaidSale,0) }}</div>
                                                                        <span class="smaller">{{ __('Receivables') }}</span>
                                                                    </div>
                                                                </li>
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-primary-soft">
                                                                        <em class="icon ni ni-coins"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ \App\Support\Prefs::number($TotalBuy,0) }}</div>
                                                                        <span class="smaller">{{ __('Spendings') }}</span>
                                                                    </div>
                                                                </li>
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-warning-soft">
                                                                        <em class="icon ni ni-coins"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ \App\Support\Prefs::number($TotalBuy-$PaidBuy,0) }}</div>
                                                                        <span class="smaller">{{ __('Bill') }}</span>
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

                                    
@include('backend.layout.footer')     

