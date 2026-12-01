@include('backend.layout.header')   

                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('Transactions') }}</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('sales.index') }}">{{ __('Sales') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('purchases.index') }}">{{ __('Purchases') }}</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">{{ __('Manage') }}</li>
                                                    </ol>
                                                </nav>
                                        </div>
                                        <div class="nk-block-head-content">
                                            <ul class="d-flex">
                                                <li>
                                                    <h2> <span class="text-bg-success-soft"><em class="icon ni ni-arrow-long-up"></em>{{ \App\Support\Prefs::number(($totalSales+$totalIncome),0) }}</span> </h2>
                                                </li>
                                                <li>
                                                    <h2> <span class="text-bg-danger-soft ml-2"><em class="icon ni ni-arrow-long-down"></em>{{ \App\Support\Prefs::number(($totalPurchase),0) }}</span> </h2>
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
                                                <button data-bs-toggle="modal" data-bs-target="#filterModal" type="button" class="btn btn-soft btn-primary btn-sm d-md-inline-flex"><em class="icon ni ni-filter"></em></button>
                                                <span class="badge text-bg-primary-soft p-2">{{ __($period) }}</span>
                                            </div>
                                        <table class="datatable-init table" data-nk-container="table-responsive">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Transaction') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Ammount') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Type') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Date') }}</span>
                                                    </th>
                                                    <th class="tb-col tb-col-end">
                                                        <span class="overline-title"><em class="icon ni ni-more-v"></em></span>
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($transactions as $transaction)

                                                <tr>
                                                    <td class="tb-col">
                                                        <div class="media-group">
                                                            <div class="media media-md media-middle media-circle">
                                                                <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="service">
                                                            </div>
                                                            <div class="media-text">
                                                                <a href="{{ route('transaction.show', $transaction->transid) }}" class="title">{{ $transaction->transid }}</a>
                                                                <span class="small text">{{ __((string) $transaction->payment) }}</span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="tb-col">{{ \App\Support\Prefs::number($transaction->amounttotal, 0) }}</td>
                                                    <td class="tb-col">{{ __((string) $transaction->type) }}</td>
                                                    <td class="tb-col">{{ \Carbon\Carbon::parse($transaction->transdate)->format('Y-m-d') }}</td>
                                                    <td class="tb-col tb-col-end">
                                                        <div class="dropdown">
                                                            <a href="#" class="btn btn-sm btn-icon btn-zoom me-n1" data-bs-toggle="dropdown">
                                                                <em class="icon ni ni-more-v"></em>
                                                            </a>
                                                            <div class="dropdown-menu dropdown-menu-sm dropdown-menu-end">
                                                                <div class="dropdown-content py-1">
                                                                    <ul class="link-list link-list-hover-bg-primary link-list-md">
                                                                        <li>
                                                                            <a href="{{ route('transaction.show', $transaction->transid) }}"><em class="icon ni ni-eye"></em><span>{{ __('View Details') }}</span></a>
                                                                        </li>
                                                                        <li>
                                                                            <a href="{{ route('transaction.edit', $transaction->transid) }}"><em class="icon ni ni-edit"></em><span>{{ __('Edit') }}</span></a>
                                                                        </li>
                                                                        <li>
                                                                            <a href="#" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this transaction?')) { document.getElementById('delete-form-{{ $transaction->id }}').submit(); }"><em class="icon ni ni-trash"></em><span>{{ __('Delete') }}</span></a>
                                                                            <!-- Hidden Delete Form -->
                                                                            <form id="delete-form-{{ $transaction->id }}" action="{{ route('transaction.destroy', $transaction->transid) }}" method="POST" style="display: none;">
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
                                        
                                        </div><!-- .col -->



                                                <div class="col-md-3">
                                                    <div class="card-body d-flex flex-column justify-content-center">
                                                        <div class="total-profit-data">
                                                            <div class="amount-wrap pb-4">
                                                                <h5 class="title">{{ __('Summary') }}</h5>
                                                            </div>
                                                        
                                                            <ul class="nk-data-list-group d-flex flex-column flex-sm-row flex-md-column gap g-4 pt-5">
                                                                 <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-success-soft">
                                                                        <em class="icon ni ni-trend-up"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ \App\Support\Prefs::number(($totalSales),0) }}</div>
                                                                        <span class="smaller">{{ __('Sales') }}</span>
                                                                    </div>
                                                                </li>
                                                                 <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-success-soft">
                                                                        <em class="icon ni ni-trend-up"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ \App\Support\Prefs::number(($totalIncome),0) }}</div>
                                                                        <span class="smaller">{{ __('Income') }}</span>
                                                                    </div>
                                                                </li>
                                                                 <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-danger-soft">
                                                                        <em class="icon ni ni-trend-down"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ \App\Support\Prefs::number(($totalPurchase),0) }}</div>
                                                                        <span class="smaller">{{ __('Purchases') }}</span>
                                                                    </div>
                                                                </li>

                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-primary-soft">
                                                                        <em class="icon ni ni-trend-up"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ \App\Support\Prefs::number(($totalSalesPaid+$totalIncomePaid),0) }}</div>
                                                                        <span class="smaller">{{ __('Paid Ammount') }}</span>
                                                                    </div>
                                                                </li>
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-warning-soft">
                                                                        <em class="icon ni ni-coins"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ \App\Support\Prefs::number(($totalSales+$totalIncome)-($totalSalesPaid+$totalIncomePaid),0) }}</div>
                                                                        <span class="smaller">{{ __('Receivables') }}</span>
                                                                    </div>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div><!-- .card-body -->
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
                <form action="{{ route('transaction.filter') }}" method="POST">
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
                <form action="{{ route('transaction.filter') }}" method="POST">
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
                <form action="{{ route('transaction.filter') }}" method="POST">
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