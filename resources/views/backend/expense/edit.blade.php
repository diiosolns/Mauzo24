@include('backend.layout.header')   
                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('Modify Expense') }}</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('expense.index') }}">{{ __('Manage') }}</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">{{ __('Update') }}</li>
                                                    </ol>
                                                </nav>
                                        </div>
                                    </div><!-- .nk-block-head-between -->
                                </div><!-- .nk-block-head -->
                                <div class="nk-block">
                                    <div class="card">
                                        <!-- Display All Errors at the Top -->
                                        @if($errors->any())
                                            <div class="alert alert-danger">
                                                <ul>
                                                    @foreach($errors->all() as $error)
                                                        <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif

                                        <div class="row g-0 col-sep col-sep-md">
                                            <div class="col-md-8">
                                                <form action="{{ route('expense.update', $expenses->id) }}" method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="row g-gs p-2 pt-3 mb-3">
                                                        <!-- Date-->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Expense Date') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="date"
                                                                       name="date"
                                                                       class="form-control"
                                                                       value="{{ $expenses->expdate ? \Carbon\Carbon::parse($expenses->expdate)->format('Y-m-d') : '' }}"
                                                                       required>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Category -->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Category') }}</label>
                                                                <select name="category" class="js-select" data-search="true" data-sort="false" required="">
                                                                    <option value="{{ $expenses->category }}">{{ __('Choose category') }}</option>
                                                                    <option value="1">{{ __('Sales expense') }}</option>
                                                                    <option value="2">{{ __('Store expense') }}</option>
                                                                    <option value="3">{{ __('Purchases expense') }}</option>
                                                                </select>
                                                            </div>
                                                        </div>

                                                        <!-- expensename -->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Expense Reason') }}</label>
                                                                <select name="expensename" class="js-select" data-search="true" data-sort="false" required="">
                                                                    <option value="{{ $expenses->expensename }}">{{ $expenses->expensename }}</option>
                                                                    @foreach ($Dropdowns as $reason)
                                                                        <option value="{{ $reason->keyword }}">{{ $reason->keyword }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>

                                                        <!-- qnty-->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Quantity') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="number" name="qnty" class="form-control" value="{{ $expenses->qnty }}" required="">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Amount-->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Amount') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="number" name="amount" class="form-control" value="{{ $expenses->amount }}" required="">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Registerd by-->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Registered by') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="text" name="user" class="form-control" value="{{ Auth::user()->name }}" disabled >
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Remarks -->
                                                        <div class="col-lg-12">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Remarks') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <textarea class="form-control" rows="2" name="remarks">{{ $expenses->remarks }}</textarea>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Submit Button -->
                                                        <div class="col-lg-12">
                                                            <button type="submit" class="btn btn-primary">{{ __('Update Record') }}</button>
                                                        </div>
                                                    </div>
                                                </form>
                                                <div class="mt-4">
                                                    @include('operations.partials.attachments', ['type' => 'expense', 'id' => $expenses->id, 'canAttach' => auth()->user()->can('expenses.create')])
                                                    <p class="small text-soft">{{ __('Account:') }} {{ $expenses->account_id ? (\App\Models\BankInfo::find($expenses->account_id)?->accname ?? '—') : 'not linked' }} {{ __('· Approval:') }} {{ $expenses->approval }}{{ $expenses->recurring_expense_id ? ' · posted by a recurring schedule' : '' }}</p>
                                                </div>
                                            </div><!-- .col -->
                                            <div class="col-md-4">
                                        <div class="card h-100">
                                            <div class="card-body flex-grow-0 py-2">
                                                <div class="card-title-group">
                                                    <div class="card-title">
                                                        <h5 class="title">{{ __('Expense Reasons') }}</h5>
                                                    </div>
                                                    <div class="card-tools d-none d-sm-inline-block">
                                                        <a href="{{ route('service.index', Auth::user()->id) }}" class="btn btn-sm btn-soft btn-secondary"><span>{{ __('See all') }}</span> <em class="icon ni ni-chevron-right"></em></a>
                                                    </div>
                                                </div><!-- .card-title-group -->
                                            </div><!-- .card-body -->
                                            <div class="table-responsive">
                                                <table class="table table-middle mb-0">
                                                    <tbody>
                                                        @foreach ($Dropdowns as $cat)
                                                        <tr>
                                                            <td class="tb-col">
                                                                <div class="media-group">
                                                                    <div class="media media-md flex-shrink-0 media-middle media-circle">
                                                                        <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="">
                                                                    </div>
                                                                    <div class="media-text">
                                                                        <a href="{{ route('expense.index') }}" class="title">{{ $cat->keyword }}</a>
                                                                        <span class="text smaller">{{ __((string) $cat->cat) }}</span>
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
                                                                                    <a href="{{ route('service.index', $cat->id) }}"><em class="icon ni ni-edit"></em><span>{{ __('Add new') }}</span></a>
                                                                                </li>
                                                                                <li>
                                                                                    <a href="{{ route('service.index', $cat->id) }}"><em class="icon ni ni-eye"></em><span>{{ __('View Details') }}</span></a>
                                                                                </li>
                                                                                <li>
                                                                                    <a href="#" onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this cat?')) { document.getElementById('delete-form-{{ $cat->id }}').submit(); }"><em class="icon ni ni-trash"></em><span>{{ __('Delete') }}</span></a>
                                                                                    <!-- Hidden Delete Form -->
                                                                                    <form id="delete-form-{{ $cat->id }}" action="{{ route('service.destroy', $cat->id) }}" method="POST" style="display: none;">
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
                                    </div><!-- .card -->
                                </div><!-- .nk-block -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->

@include('backend.layout.footer')     