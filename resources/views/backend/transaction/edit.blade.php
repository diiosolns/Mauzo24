@include('backend.layout.header')   

                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('Upadting :') }} {{ $trans->transid }}</h1>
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

                                        <div class="col-md-8">
                                        
                                            <form action="{{ route('transaction.update', $trans->transid) }}" method="POST">

                                                @csrf
                                                @method('PUT')

                                                <div class="row g-gs p-2 pt-3 mb-3">

                                                    <!-- Transaction Date -->
                                                    <div class="col-lg-6">
                                                        <div class="form-group">
                                                            <label class="form-label">{{ __('Transaction Date') }}</label>

                                                            <input type="date"
                                                                   name="transdate"
                                                                   class="form-control"
                                                                   value="{{ \Carbon\Carbon::parse($trans->transdate)->format('Y-m-d') }}">
                                                        </div>
                                                    </div>

                                                    <!-- Due Date -->
                                                    <div class="col-lg-6">
                                                        <div class="form-group">
                                                            <label class="form-label">{{ __('Due Date') }}</label>

                                                            <input type="date"
                                                                   name="duedate"
                                                                   class="form-control"
                                                                   value="{{ $trans->duedate ? \Carbon\Carbon::parse($trans->duedate)->format('Y-m-d') : '' }}">
                                                        </div>
                                                    </div>

                                                    <!-- Transaction Name -->
                                                    <div class="col-lg-6">
                                                        <div class="form-group">
                                                            <label class="form-label">{{ __('Transaction Name') }}</label>

                                                            <input type="text"
                                                                   name="transname"
                                                                   class="form-control"
                                                                   value="{{ old('transname', $trans->transname) }}"
                                                                   required>
                                                        </div>
                                                    </div>

                                                    <!-- Transaction Type -->
                                                    <div class="col-lg-6">
                                                        <div class="form-group">
                                                            <label class="form-label">{{ __('Transaction Type') }}</label>

                                                            <select name="type"
                                                                    class="js-select"
                                                                    required>

                                                                <option value="Sales"
                                                                    {{ $trans->type == 'Sales' ? 'selected' : '' }}>
                                                                    {{ __('Sales') }}
                                                                </option>

                                                                <option value="Purchase"
                                                                    {{ $trans->type == 'Purchase' ? 'selected' : '' }}>
                                                                    {{ __('Purchase') }}
                                                                </option>

                                                                <option value="Income"
                                                                    {{ $trans->type == 'Income' ? 'selected' : '' }}>
                                                                    {{ __('Income') }}
                                                                </option>

                                                            </select>
                                                        </div>
                                                    </div>

                                                    <!-- Payment Method -->
                                                    <div class="col-lg-6">
                                                        <div class="form-group">
                                                            <label class="form-label">{{ __('Payment Method') }}</label>

                                                            <select name="payment"
                                                                    class="js-select">

                                                                <option value="Paid"
                                                                    {{ $trans->payment == 'Paid' ? 'selected' : '' }}>
                                                                    {{ __('Paid') }}
                                                                </option>

                                                                <option value="Pending"
                                                                    {{ $trans->payment == 'Pending' ? 'selected' : '' }}>
                                                                    {{ __('Pending') }}
                                                                </option>

                                                                <option value="Mobile"
                                                                    {{ $trans->payment == 'Mobile' ? 'selected' : '' }}>
                                                                    {{ __('Mobile') }}
                                                                </option>

                                                            </select>
                                                        </div>
                                                    </div>

                                                    <!-- Amount Paid -->
                                                    <div class="col-lg-6">
                                                        <div class="form-group">
                                                            <label class="form-label">{{ __('Amount Paid') }}</label>

                                                            <input type="number"
                                                                   name="amountpaid"
                                                                   class="form-control"
                                                                   value="{{ old('amountpaid', $trans->amountpaid) }}">
                                                        </div>
                                                    </div>

                                                    @include('backend.partials.payment-method', ['selected' => $trans->payment_method])

                                                    <!-- Tax -->
                                                    <div class="col-lg-6">
                                                        <div class="form-group">
                                                            <label class="form-label">{{ __('Tax') }}</label>

                                                            <input type="number"
                                                                   name="tax"
                                                                   class="form-control"
                                                                   value="{{ old('tax', $trans->tax) }}">
                                                        </div>
                                                    </div>                           

                                                    <!-- Remarks -->
                                                    <div class="col-lg-12">
                                                        <div class="form-group">
                                                            <label class="form-label">{{ __('Remarks') }}</label>

                                                            <textarea name="remarks"
                                                                      class="form-control"
                                                                      rows="2">{{ old('remarks', $trans->remarks) }}</textarea>
                                                        </div>
                                                    </div>

                                                    <!-- Submit -->
                                                    <div class="col-lg-12">
                                                        <button type="submit"
                                                                class="btn btn-primary">
                                                            {{ __('Update Transaction') }}
                                                        </button>
                                                    </div>

                                                </div>

                                            </form>
                                        
                                        </div><!-- .col -->



                                                <div class="col-md-4">
                                                    <div class="card-body d-flex flex-column justify-content-center">
                                                        <div class="total-profit-data">
                                                            <div class="amount-wrap pb-4">
                                                                <h5 class="title">{{ __('Transaction Items') }}</h5>
                                                            </div>
                                                        </div>
                                                    </div><!-- .card-body -->
                                                    <div class="table-responsive">
                                                            <table class="table table-middle mb-0">
                                                                <tbody>
                                                                    @foreach ($transactionDetails as $detail)
                                                                    <tr>
                                                                        <td class="tb-col">
                                                                            <div class="media-group">
                                                                                <div class="media media-md flex-shrink-0 media-middle media-circle">
                                                                                    <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="">
                                                                                </div>
                                                                                <div class="media-text">
                                                                                    <a href="{{ route('expense.index') }}" class="title">{{ $detail->qnty }} - {{ $detail->name }}</a>
                                                                                    <span class="text smaller">{{ \App\Support\Prefs::number(($detail->total_amount),0) }}</span>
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
                                                                                                <a href="{{ route('transactionitem.show', $detail->id) }}"><em class="icon ni ni-edit"></em><span>{{ __('View') }}</span></a>
                                                                                            </li>
                                                                                            <li>
                                                                                                <a href="{{ route('transactionitem.edit', $detail->id) }}"><em class="icon ni ni-eye"></em><span>{{ __('Edit') }}</span></a>
                                                                                            </li>
                                                                                            <li>
                                                                                                <a href="#" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this record?')) { document.getElementById('delete-form-{{ $detail->id }}').submit(); }"><em class="icon ni ni-trash"></em><span>{{ __('Delete') }}</span></a>
                                                                                                <!-- Hidden Delete Form -->
                                                                                                <form id="delete-form-{{ $detail->id }}" action="{{ route('transactionitem.destroy', $detail->id) }}" method="POST" style="display: none;">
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
                                                </div><!-- .col -->
                                            </div><!-- .row -->
                                    </div><!-- .card -->
                                </div><!-- .nk-block -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->


@include('backend.layout.footer')     