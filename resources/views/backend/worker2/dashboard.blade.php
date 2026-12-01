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

                <!-- Display All Errors & Success at the Top -->
                @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <!-- end error/ success display view -->
                <div class="row g-gs">
                    <div class="col-xxl-7">
                        <div class="row g-gs">
                            <div class="col-md-3">
                                <a href="" data-bs-toggle="modal" data-bs-target="#saleModal" >
                                <div class="card text-bg-success">
                                    <div class="card-body">
                                        <div class="">
                                            <div class="card-title mb-0 mt-2 mt-sm-0">
                                                <h5 class="title text-white mb-3 mb-xl-5">{{ __('Sales & income') }}</h5>
                                                <div class="amount h1 text-white">{{ \App\Support\Prefs::number($totalSalesAmountCurrentMonth, 0) }} <small class="text-white">{{ __('TZS') }}</small> </div>
                                            </div>
                                        </div><!-- .row -->
                                    </div><!-- .card-body -->
                                </div><!-- .card -->
                                </a>
                            </div><!-- .col -->
                            <div class="col-md-3">
                                <a href="" data-bs-toggle="modal" data-bs-target="#expenseModal" >
                                <div class="card text-bg-danger">
                                    <div class="card-body">
                                        <div class="">
                                            <div class="card-title  text-white mb-0 mt-2 mt-sm-0">
                                                <h5 class="title text-white mb-3 mb-xl-5">{{ __('Expenses') }}</h5>
                                                <div class="amount h1 text-white">{{ \App\Support\Prefs::number($totalExpensesAmountCurrentMonth, 0) }} <small class="text-white">{{ __('TZS') }}</small> </div>
                                            </div>
                                        </div><!-- .row -->
                                    </div><!-- .card-body -->
                                </div><!-- .card -->
                                </a>
                            </div><!-- .col -->
                            <div class="col-md-3">
                                <a href="" data-bs-toggle="modal" data-bs-target="#purchaseModal" >
                                <div class="card text-bg-primary">
                                    <div class="card-body">
                                        <div class="">
                                            <div class="card-title text-white mb-0 mt-2 mt-sm-0">
                                                <h5 class="title text-white mb-3 mb-xl-5">{{ __('Purchases') }}</h5>
                                                <div class="amount h1 text-white">{{ \App\Support\Prefs::number($totalPurchasesAmountCurrentMonth, 0) }} <small class="text-white">{{ __('TZS') }}</small> </div>
                                            </div>
                                        </div><!-- .row -->
                                    </div><!-- .card-body -->
                                </div><!-- .card -->
                                </a>
                            </div><!-- .col -->
                            <div class="col-md-3">
                                <a href="{{ route('wakala.transactions') }}">
                                <div class="card {{ ($totalSalesAmountCurrentMonth - $totalExpensesAmountCurrentMonth) > 0 ? 'border-success text-bg-success-soft' : 'border-danger text-bg-danger-soft' }}  ">
                                    <div class="card-body">
                                        <div class="">
                                            <div class="card-title text-white mb-0 mt-2 mt-sm-0">
                                                <h5 class="title text-primary mb-3 mb-xl-5">{{ __('Cash') }}</h5>
                                                <div class="amount h1 text-primary">{{ \App\Support\Prefs::number(($totalSalesAmountCurrentMonth - $totalExpensesAmountCurrentMonth), 0) }} <small class="text-light">{{ __('TZS') }}</small> </div>
                                            </div>
                                        </div><!-- .row -->
                                    </div><!-- .card-body -->
                                </div><!-- .card -->
                                </a>
                            </div><!-- .col -->
                        </div><!-- .row -->
                    </div><!-- .col -->
                </div><!-- .row -->






                <div class="row g-gs mt-4">
                    <div class="col-md-4">
                        <div class="card h-100">
                            <div class="card-body flex-grow-0 py-2">
                                <div class="card-title-group">
                                    <div class="card-title">
                                        <h5 class="title">{{ __('Sales') }}</h5>
                                    </div>
                                    <div class="card-tools d-none d-sm-inline-block">
                                        <a href="" class="btn btn-sm btn-soft btn-secondary"><span>{{ __('See all') }}</span> <em class="icon ni ni-chevron-right"></em></a>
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
                                                        <a href="" class="title">{{ \Carbon\Carbon::parse($sale->date)->format('F d, Y') }}</a>
                                                        <span class="text smaller">{{ \App\Support\Prefs::number($sale->amounttotal, 0) }} {{ __('TZS') }}</span>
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
                                        <h5 class="title">{{ __('Expenses') }}</h5>
                                    </div>
                                    <div class="card-tools d-none d-sm-inline-block">
                                        <a href="" class="btn btn-sm btn-soft btn-secondary"><span>{{ __('See all') }}</span> <em class="icon ni ni-chevron-right"></em></a>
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
                                                        <a href="" class="title">{{ \Carbon\Carbon::parse($exp->date)->format('F d, Y') }}</a>
                                                        <span class="text smaller">{{ \App\Support\Prefs::number($exp->amount, 0) }} {{ __('TZS') }}</span>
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
                                        <h5 class="title">{{ __('Purhases') }}</h5>
                                    </div>
                                    <div class="card-tools d-none d-sm-inline-block">
                                        <a href="" class="btn btn-sm btn-soft btn-secondary"><span>{{ __('See all') }}</span> <em class="icon ni ni-chevron-right"></em></a>
                                    </div>
                                </div><!-- .card-title-group -->
                            </div><!-- .card-body -->
                            <div class="table-responsive mb-3">
                                <table class="table table-middle mb-0">
                                    <tbody>
                                        @foreach ($purchasesAmount as $p)
                                        <tr>
                                            <td class="tb-col">
                                                <div class="media-group">
                                                    <div class="media media-md flex-shrink-0 media-middle media-circle">
                                                        <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="">
                                                    </div>
                                                    <div class="media-text">
                                                        <a href="" class="title">{{ \Carbon\Carbon::parse($p->date)->format('F d, Y') }}</a>
                                                        <span class="text smaller">{{ \App\Support\Prefs::number($p->amounttotal, 0) }} {{ __('TZS') }}</span>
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




<!-- Add Sales & Income Modal -->
<form action="{{ route('sales.store_easy') }}" method="POST">
    @csrf <!-- Include CSRF token for security -->
    <div class="modal fade" id="saleModal" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-success " id="scrollableLabel">{{ __('Add Sales / Income') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <input type="hidden" name="customerid" value="{{ $lastCustomerId }}">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Date') }}</label>
                                <div class="form-control-wrap">
                                    <input type="date" name="transdate" class="form-control" value="{{ date('Y-m-d') }}" placeholder="{{ __('Sales date') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Income Source') }}</label>
                                <select name="itemid" class="js-select" data-search="true" data-sort="true" required="">
                                    <option value="">{{ __('Choose source') }}</option>
                                    @foreach ($Products as $product)
                                        <option value="{{ $product->id }}" data-stock="{{ $product->qnty }}">{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Amount (TZS)') }}</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="amounttotal" class="form-control" placeholder="{{ __('Enter Amount (TZS)') }}" required="">
                                </div>
                            </div>
                        </div>
                        <!-- Registerd by-->
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Added by') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="user" class="form-control" value="{{ Auth::user()->name }}" disabled >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-success">{{ __('Save Record') }}</button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- end sales & income modal -->

<!-- Add Expenses Modal -->
<form action="{{ route('expense.store_easy') }}" method="POST">
    @csrf <!-- Include CSRF token for security -->
    <div class="modal fade" id="expenseModal" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-danger " id="scrollableLabel">{{ __('Add Expense') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Date') }}</label>
                                <div class="form-control-wrap">
                                    <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" placeholder="{{ __('Enter date') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Expense Reason') }}</label>
                                <select name="expensename" class="js-select" data-search="true" data-sort="true" required="">
                                    <option value="">{{ __('Choose reason') }}</option>
                                    @foreach ($Dropdowns as $reason)
                                        <option value="{{ $reason->keyword }}">{{ $reason->keyword }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Amount (TZS)') }}</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="amount" class="form-control" placeholder="{{ __('Enter Amount (TZS)') }}" required="">
                                </div>
                            </div>
                        </div>
                        <!-- Registerd by-->
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Added by') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="user" class="form-control" value="{{ Auth::user()->name }}" disabled >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-danger">{{ __('Save Record') }}</button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- End expenses modal -->

<!-- Add Purchases Modal -->
<form action="{{ route('purchases.store_easy') }}" method="POST">
    @csrf <!-- Include CSRF token for security -->
    <div class="modal fade" id="purchaseModal" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-primary " id="scrollableLabel">{{ __('Add Purchases') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <input type="hidden" name="customerid" value="{{ $lastSupplierId }}">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Date') }}</label>
                                <div class="form-control-wrap">
                                    <input type="date" name="transdate" class="form-control" value="{{ date('Y-m-d') }}" placeholder="{{ __('Sales date') }}" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Purchased Item') }}</label>
                                <select name="itemid" class="js-select" data-search="true" data-sort="true" required="">
                                    <option value="">{{ __('Choose item') }}</option>
                                    @foreach ($Products as $product)
                                        <option value="{{ $product->id }}" data-stock="{{ $product->qnty }}">{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Amount (TZS)') }}</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="amounttotal" class="form-control" placeholder="{{ __('Enter Amount (TZS)') }}" required="">
                                </div>
                            </div>
                        </div>
                        <!-- Registerd by-->
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Added by') }}</label>
                                <div class="form-control-wrap">
                                    <input type="text" name="user" class="form-control" value="{{ Auth::user()->name }}" disabled >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-primary">{{ __('Save Record') }}</button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- End purchases modal -->


<!-- Filter Records Modal -->
    <div class="modal fade" id="filterModal" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">{{ __('Filter Transactions') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <form action="{{ route('dashboard.filter2') }}" method="POST">
                @csrf <!-- Include CSRF token for security -->
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-lg-8">
                            <div class="form-group">
                                <label class="form-label">{{ __('Transaction Month') }}</label>
                                <div class="form-control-wrap">
                                    <input type="month" name="transmonth" class="form-control" placeholder="" required="">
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
            </div>
        </div>
    </div>
<!-- End Filter Records Modal -->


@include('backend.layout.footer') 

<script src="{{ asset('backend/assets/js/charts/project-manage-chart.js') }}"></script>