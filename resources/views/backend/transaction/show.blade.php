@include('backend.layout.header')   

                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('ID:') }} {{ $trans->transid }}</h1>
                                            <a href="{{ \App\Support\Legacy\TransactionTypes::normalise($trans->type) === 'purchase' ? route('ops.bills.show', $trans->transid) : route('ops.sales.show', $trans->transid) }}" class="btn btn-sm btn-light mt-1">{{ __('Payments, returns') }} &amp; {{ __('history →') }}</a>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('transaction.index') }}">{{ __('Transactions') }}</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">{{ $trans->transid }}</li>
                                                    </ol>
                                                </nav>
                                        </div>
                                        <div class="nk-block-head-content">
                                            <ul class="d-flex">
                                                <li>
                                                    <h2> <span class="text-bg-success-soft">{{ __('TZS') }} {{ \App\Support\Prefs::number(($totalAmount),0) }}</span> </h2>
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
                                        <table class="datatable-init table" data-nk-container="table-responsive">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Transaction') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Qnty') }}</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">{{ __('Ammount') }}</span>
                                                    </th>
                                                    <th class="tb-col">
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
                                                @foreach ($transactionDetails as $transaction)

                                                <td class="tb-col">
                                                        <div class="media-group">
                                                            <div class="media media-md media-middle media-circle">
                                                                <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="service">
                                                            </div>
                                                            <div class="media-text">
                                                                <a href="{{ route('transactionitem.show', $transaction->transid) }}" class="title">{{ $transaction->name }}</a>
                                                                <span class="small text">{{ $transaction->transid }}</span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="tb-col">{{ \App\Support\Prefs::number($transaction->qnty, 0) }}</td>
                                                    <td class="tb-col">{{ \App\Support\Prefs::number($transaction->total_amount, 0) }}</td>
                                                    <td class="tb-col">{{ __((string) $transaction->type) }}</td>
                                                    <td class="tb-col tb-col-xl">{{ \Carbon\Carbon::parse($transaction->transdate)->format('Y-m-d') }}</td>
                                                    <td class="tb-col tb-col-end">
                                                        <div class="dropdown">
                                                            <a href="#" class="btn btn-sm btn-icon btn-zoom me-n1" data-bs-toggle="dropdown">
                                                                <em class="icon ni ni-more-v"></em>
                                                            </a>
                                                            <div class="dropdown-menu dropdown-menu-sm dropdown-menu-end">
                                                                <div class="dropdown-content py-1">
                                                                    <ul class="link-list link-list-hover-bg-primary link-list-md">
                                                                        <li>
                                                                            <a href="{{ route('transactionitem.show', $transaction->id) }}"><em class="icon ni ni-eye"></em><span>{{ __('View Details') }}</span></a>
                                                                        </li>
                                                                        <li>
                                                                            <a href="{{ route('transactionitem.edit', $transaction->id) }}"><em class="icon ni ni-edit"></em><span>{{ __('Edit') }}</span></a>
                                                                        </li>
                                                                        <li>
                                                                            <a href="#" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this record?')) { document.getElementById('delete-form-{{ $transaction->id }}').submit(); }"><em class="icon ni ni-trash"></em><span>{{ __('Delete') }}</span></a>
                                                                            <!-- Hidden Delete Form -->
                                                                            <form id="delete-form-{{ $transaction->id }}" action="{{ route('transactionitem.destroy', $transaction->id) }}" method="POST" style="display: none;">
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

                                        <div style="margin-left: 20px; margin-bottom: 20px;">
                                            <div class="pl-5 pt-5">
                                                <a href="{{ route('transaction.edit', $trans->transid) }}" class="btn btn-primary">{{ __('Modify') }}</a>
                                                <a href="{{ route('transaction.destroy', $trans->transid) }}" 
                                                    class="btn btn-danger"
                                                    onclick="return confirm('Are you sure you want to remove this transaction?');">
                                                    {{ __('Remove') }}
                                                </a>
                                            </div>
                                        </div>
                                        
                                        </div><!-- .col -->

                                        



                                                <div class="col-md-3">
                                                    <div class="card-body d-flex flex-column justify-content-center">
                                                        <div class="total-profit-data">
                                                            <div class="amount-wrap pb-4">
                                                                <h5 class="title">{{ __('Details') }}</h5>
                                                            </div>
                                                        
                                                            <ul class="nk-data-list-group d-flex flex-column flex-sm-row flex-md-column gap g-4 pt-5">
                                                                 <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-primary-soft">
                                                                        <em class="icon ni ni-coins"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ \App\Support\Prefs::number(($totalAmount),0) }}</div>
                                                                        <span class="smaller">{{ __('Total Amount') }}</span>
                                                                    </div>
                                                                </li>
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-primary-soft">
                                                                        <em class="icon ni ni-trend-up"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ __('Type') }}</div>
                                                                        <span class="smaller">{{ $trans->type; }}</span>
                                                                    </div>
                                                                </li>
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-primary-soft">
                                                                        <em class="icon ni ni-calendar"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ __('Date') }}</div>
                                                                        <span class="smaller">{{ \Carbon\Carbon::parse($trans->transdate)->format('Y-m-d') }}</span>
                                                                    </div>
                                                                </li>
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-primary-soft">
                                                                        <em class="icon ni ni-calendar"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ __('Due Date') }}</div>
                                                                        <span class="smaller">{{ \Carbon\Carbon::parse($trans->duedate)->format('Y-m-d') }}</span>
                                                                    </div>
                                                                </li>
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-primary-soft">
                                                                        <em class="icon ni ni-trend-up"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ __('Category') }}</div>
                                                                        <span class="smaller">{{ $trans->category; }}</span>
                                                                    </div>
                                                                </li>
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-primary-soft">
                                                                        <em class="icon ni ni-trend-up"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ __('Payment') }}</div>
                                                                        <span class="smaller">{{ $trans->payment; }}</span>
                                                                    </div>
                                                                </li>
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-primary-soft">
                                                                        <em class="icon ni ni-trend-up"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ __('Delivery') }}</div>
                                                                        <span class="smaller">{{ $trans->delivery; }}</span>
                                                                    </div>
                                                                </li>
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-primary-soft">
                                                                        <em class="icon ni ni-trend-up"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ __('Customerid') }}</div>
                                                                        <span class="smaller">{{ $trans->customerid; }}</span>
                                                                    </div>
                                                                </li>
                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-primary-soft">
                                                                        <em class="icon ni ni-trend-up"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ __('Registered by') }}</div>
                                                                        <span class="smaller">{{ $trans->userid; }}</span>
                                                                    </div>
                                                                </li>

                                                                <li class="nk-data-list-item">
                                                                    <div class="media media-middle media-circle text-bg-warning-soft">
                                                                        <em class="icon ni ni-coins"></em>
                                                                    </div>
                                                                    <div class="amount-wrap">
                                                                        <div class="amount h3 mb-0">{{ \App\Support\Prefs::number(($trans->amounttotal - $trans->amountpaid),0) }}</div>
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


@include('backend.layout.footer')     