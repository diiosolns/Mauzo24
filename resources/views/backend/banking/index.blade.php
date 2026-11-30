@include('backend.layout.header')   

                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">Bank Transactions</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('banking.info') }}">Details</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">Transactions</li>
                                                    </ol>
                                                </nav>
                                        </div>
                                        <div class="nk-block-head-content">
                                            <ul class="d-flex">
                                                <li>
                                                    <a href="#" class="btn btn-md d-md-none btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>Add</span>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a href="{{ route('banking.transaction.add') }}" class="btn btn-primary d-none d-md-inline-flex" data-bs-toggle="modal" data-bs-target="#addModal">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>Add Record</span>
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
                                            <div class="d-flex">
                                                <button data-bs-toggle="modal" data-bs-target="#filterModal" type="button" class="btn btn-soft btn-primary btn-sm d-md-inline-flex"><em class="icon ni ni-filter"></em></button>
                                                <span class="badge text-bg-primary-soft p-2">{{ $period }}</span>
                                            </div>
                                        <div class="col-md-8">
                                        <table class="datatable-init table" data-nk-container="table-responsive">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="tb-col">
                                                        <span class="overline-title">Account</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">Amount</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">Type</span>
                                                    </th>
                                                    <th class="tb-col tb-col-xl">
                                                        <span class="overline-title">Date</span>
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
                                                                <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="accno">
                                                            </div>
                                                            <div class="media-text">
                                                                <a href="{{ route('banking.info') }}" class="title">{{ $transaction->account->bank }}-{{ $transaction->account->accno }}</a>
                                                                <span class="small text">{{ $transaction->account->accname }}</span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="tb-col">{{ number_format($transaction->amount, 0) }}</td>
                                                    <td class="tb-col">{{ $transaction->type }}</td>
                                                    <td class="tb-col tb-col-xl">{{ $transaction->transdate }}</td>
                                                    <td class="tb-col tb-col-end">
                                                        <div class="dropdown">
                                                            <a href="#" class="btn btn-sm btn-icon btn-zoom me-n1" data-bs-toggle="dropdown">
                                                                <em class="icon ni ni-more-v"></em>
                                                            </a>
                                                            <div class="dropdown-menu dropdown-menu-sm dropdown-menu-end">
                                                                <div class="dropdown-content py-1">
                                                                    <ul class="link-list link-list-hover-bg-primary link-list-md">
                                                                        <li>
                                                                            <a data-bs-toggle="modal" data-bs-target="#editModal{{ $transaction->id }}"><em class="icon ni ni-edit"></em><span>Edit</span></a>
                                                                        </li>
                                                                        <li>
                                                                            <a href="#" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this transaction?')) { document.getElementById('delete-form-{{ $transaction->id }}').submit(); }"><em class="icon ni ni-trash"></em><span>Delete</span></a>
                                                                            <!-- Hidden Delete Form -->
                                                                            <form id="delete-form-{{ $transaction->id }}" action="{{ route('banking.transaction.destroy', $transaction->id) }}" method="POST" style="display: none;">
                                                                                @csrf
                                                                                @method('DELETE')
                                                                            </form>
                                                                        </li>
                                                                        <li>
                                                                            <a href="#"><em class="icon ni ni-eye"></em><span>View Details</span></a>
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
                                                    <div class="card-body d-flex flex-column justify-content-center">
                                                        <div class="total-profit-data">
                                                            <div class="amount-wrap pb-4">
                                                                <div class="amount h2 mb-0 fw-bold"><span class="smaller">TZS </span>{{ number_format($TotalBalance,0) }}</div>
                                                                <span class="smaller">Total Balance TZS {{ number_format($TotalBalance, 0) }}</span>
                                                            </div>
                                                            <div class="pb-4">
                                                                <a href="{{ route('banking.info') }}" class="btn btn-primary">View accounts</a>
                                                            </div>
                                                            <ul class="nk-data-list-group d-flex flex-column flex-sm-row flex-md-column gap g-4">
                                            
                                                                @foreach ($BankInfos as $bankinfo)
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-primary-soft">
                                                                        <em class="icon ni ni-coins"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ number_format($bankinfo->balance, 0) }}</div>
                                                                        <span class="smaller"> {{ $bankinfo->bank }} | {{ $bankinfo->accno }}</span>
                                                                    </div>
                                                                </li>
                                                                @endforeach 
                                                            </ul>
                                                            <div class="mt-4" style="border-top: 1px solid lightslategray;">
                                                                
                                                            </div>
                                                            <ul class="nk-data-list-group d-flex flex-column flex-sm-row flex-md-column gap g-4 pt-4">
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-success-soft">
                                                                        <em class="icon ni ni-trend-up"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ number_format($totalWithdraw, 0) }}</div>
                                                                        <span class="smaller">Withdraws</span>
                                                                    </div>
                                                                </li>
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-primary-soft">
                                                                        <em class="icon ni ni-coins"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ number_format($totalDeposite, 0) }}</div>
                                                                        <span class="smaller">Deposites</span>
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
       





<!-- Add transaction modal -->
<form action="{{ route('banking.transaction.add') }}" method="POST">
    @csrf <!-- Include CSRF token for security -->
    <div class="modal fade" id="addModal" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">Add Transaction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-gs">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">Transaction Date</label>
                                <div class="form-control-wrap">
                                    <input type="date" name="transdate" class="form-control" value="{{ date('Y-m-d') }}" placeholder="Transaction date" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label>Bank account (<a href="{{ route('banking.info') }}">Add account</a>)</label>
                                <select class="form-control input-lg" name="accid" id="accid" required="">
                                    <option value="">Choose account</option>
                                    @foreach ($BankInfos as $info)
                                        <option value="{{ $info->id }}">{{ $info->bank }} | {{ $info->accno }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">Transaction Amount</label>
                                <div class="form-control-wrap">
                                    <input type="number" name="amount" class="form-control" placeholder="Enter Amount (TZS)" required="">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="form-label">Transaction type</label>
                                <select class="form-control input-lg" name="type" id="type" required="">
                                    <option value="">Choose type</option>
                                    <option value="Deposite">Deposite</option>
                                    <option value="Withdraw">Withdraw</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-12">
                            <div class="form-group">
                                <label class="form-label">Remarks</label>
                                <div class="form-control-wrap">
                                    <textarea class="form-control input-lg" rows="2" name="remarks" placeholder="Write remarks here (if any)"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-md btn-primary">Save Record</button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- End Add transaction modal -->




<!-- Filter Records Modal -->
    <div class="modal fade" id="filterModal" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel">Advanced Search</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                @if (Auth::user()->role == "Owner")
                <form action="{{ route('banking.filter') }}" method="POST">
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
                <form action="{{ route('banking.filter') }}" method="POST">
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
                <form action="{{ route('banking.filter') }}" method="POST">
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