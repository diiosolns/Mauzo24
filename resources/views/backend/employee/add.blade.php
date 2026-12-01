@include('backend.layout.header')   
                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('Add Employee') }}</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('employee.index') }}">{{ __('Manage') }}</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">{{ __('Add new') }}</li>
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
                                                <form action="{{ route('employee.store') }}" method="POST">
                                                    @csrf
                                                    <div class="row g-gs p-2 pt-3 mb-3">
                                                        <!-- Name-->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Full Name') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="text" name="name" class="form-control" placeholder="{{ __('Enter full name') }}" required="">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- phone -->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Phone No.') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="txt" name="phone" class="form-control" placeholder="{{ __('Eg. 07XXXXXXXX') }}" required="">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- email -->
                                                        <!-- <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Mail Address') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="email" name="email" class="form-control" placeholder="Eg. example@xyz.com" required="false">
                                                                </div>
                                                            </div>
                                                        </div> -->

                                                        <!-- role -->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Position') }}</label>
                                                                <select name="role" class="js-select" data-search="true" data-sort="false" required="">
                                                                    <option value="">{{ __('Choose role') }}</option>
                                                                    <option value="Owner">{{ __('Administrator') }}</option>
                                                                    <option value="Worker">{{ __('Supper Worker') }}</option>
                                                                    <option value="Worker2">{{ __('Normal Worker') }}</option>
                                                                </select>
                                                            </div>
                                                        </div>

                                                        <!-- Phase 3: access role -->
                                                        @can('roles.manage')
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label" for="access_role_id">{{ __('Access role (permissions)') }}</label>
                                                                <select name="access_role_id" id="access_role_id" class="form-select">
                                                                    <option value="">{{ __('Keep legacy access (view-only defaults)') }}</option>
                                                                    @foreach ($accessRoles as $r)
                                                                        <option value="{{ $r->id }}" @selected(old('access_role_id') == $r->id)>{{ $r->name }}{{ $r->is_system ? '' : ' (custom)' }}</option>
                                                                    @endforeach
                                                                </select>
                                                                <div class="form-text">{{ __('You can change roles later under the employee\'s Access page.') }}</div>
                                                            </div>
                                                        </div>
                                                        @endcan

                                                        <!-- password -->
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Default Password') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="password" name="password" value="12345678" class="form-control" placeholder="{{ __('Enter password') }}" required="">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- expdate -->   
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label class="form-label">{{ __('Expire Date') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="date" name="expdate" class="form-control" value="{{ date('Y-m-d') }}" required="">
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

                                                        <!-- Submit Button -->
                                                        <div class="col-lg-12">
                                                            <button type="submit" class="btn btn-primary">{{ __('Save Record') }}</button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div><!-- .col -->
                                            <div class="col-md-4">
                                        <div class="card h-100">
                                            <div class="card-body flex-grow-0 py-2">
                                                <div class="card-title-group">
                                                    <div class="card-title">
                                                        <h5 class="title">{{ __('My Employees') }}</h5>
                                                    </div>
                                                    <div class="card-tools d-none d-sm-inline-block">
                                                        <a href="{{ route('employee.index') }}" class="btn btn-sm btn-soft btn-secondary"><span>{{ __('See all') }}</span> <em class="icon ni ni-chevron-right"></em></a>
                                                    </div>
                                                </div><!-- .card-title-group -->
                                            </div><!-- .card-body -->
                                            <div class="table-responsive">
                                                <table class="table table-middle mb-0">
                                                    <tbody>
                                                        @foreach ($Employees as $employee)
                                                        <tr>
                                                            <td class="tb-col">
                                                                <div class="media-group">
                                                                    <div class="media media-md flex-shrink-0 media-middle media-circle">
                                                                        <img src="{{ asset('backend/images/users/'.$employee->userimg) }}">
                                                                    </div>
                                                                    <div class="media-text">
                                                                        <a href="{{ route('employee.show', $employee->id) }}" class="title">{{ $employee->name }}</a>
                                                                        <span class="text smaller">{{ $employee->phone }}</span>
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
                                                                                    <a href="{{ route('employee.add') }}"><em class="icon ni ni-edit"></em><span>{{ __('Download') }}</span></a>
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