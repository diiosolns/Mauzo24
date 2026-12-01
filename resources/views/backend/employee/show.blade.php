@include('backend.layout.header')   

<div class="nk-content">
    <div class="container">
        <div class="nk-content-inner">
            <div class="nk-content-body">

                <!-- Header -->
                <div class="nk-block-head">
                    <div class="nk-block-head-between flex-wrap gap g-2">
                        <div class="nk-block-head-content">

                            <h2 class="nk-block-title">
                                {{ $employee->name }}
                            </h2>

                            <nav>
                                <ol class="breadcrumb breadcrumb-arrow mb-0">
                                    <li class="breadcrumb-item">
                                        <a href="{{ route('dashboard') }}">
                                            {{ __('Dashboard') }}
                                        </a>
                                    </li>

                                    <li class="breadcrumb-item">
                                        <a href="{{ route('employee.index') }}">
                                            {{ __('Manage') }}
                                        </a>
                                    </li>

                                    <li class="breadcrumb-item active">
                                        {{ $employee->name }}
                                    </li>
                                </ol>
                            </nav>

                        </div>
                    </div>
                </div>

                <div class="nk-block">
                    <div class="card">

                        <div class="row g-0 col-sep col-sep-md">

                            <!-- LEFT SIDE (Employee Details) -->
                            <div class="col-md-8">

                                <div class="card-body">

                                    <div class="row g-4">

                                        <!-- Profile Image -->
                                        <div class="col-md-12 text-center">

                                            <img src="{{ asset('backend/images/users/'.$employee->userimg) }}"
                                                 class="rounded-circle border"
                                                 width="120"
                                                 height="120"
                                                 style="object-fit: cover;">

                                            <h4 class="mt-2">
                                                {{ $employee->name }}
                                            </h4>

                                        </div>
                                        <!-- Name -->
                                        <div class="col-md-6">
                                            <label class="form-label">{{ __('Full Name') }}</label>
                                            <input type="text"
                                                   class="form-control"
                                                   value="{{ $employee->name }}"
                                                   readonly>
                                        </div>

                                        <!-- Phone -->
                                        <div class="col-md-6">
                                            <label class="form-label">{{ __('Phone Number') }}</label>
                                            <input type="text"
                                                   class="form-control"
                                                   value="{{ $employee->phone }}"
                                                   readonly>
                                        </div>

                                        <!-- Email -->
                                        <div class="col-md-6">
                                            <label class="form-label">{{ __('Email') }}</label>
                                            <input type="text"
                                                   class="form-control"
                                                   value="{{ $employee->email }}"
                                                   readonly>
                                        </div>

                                        <!-- Role -->
                                        <div class="col-md-6">
                                            <label class="form-label">{{ __('Position') }}</label>
                                            <input type="text"
                                                   class="form-control"
                                                   value="{{ ucfirst($employee->role) }}"
                                                   readonly>
                                        </div>

                                        <!-- Expiry Date -->
                                        <div class="col-md-6">
                                            <label class="form-label">{{ __('Expire Date') }}</label>
                                            <input type="text"
                                                   class="form-control"
                                                   value="{{ $employee->expdate }}"
                                                   readonly>
                                        </div>

                                        <!-- Business -->
                                        <div class="col-md-6">
                                            <label class="form-label">{{ __('Business') }}</label>
                                            <input type="text"
                                                   class="form-control"
                                                   value="{{ $employee->business->name ?? 'N/A' }}"
                                                   readonly>
                                        </div>

                                        <!-- Action Buttons -->
                                        <div class="col-md-12 mt-5 ">

                                            <a href="{{ route('employee.edit', $employee->id) }}"
                                               class="btn btn-primary">

                                                <em class="icon ni ni-edit"></em>
                                                {{ __('Edit Employee') }}
                                            </a>

                                            <a href="{{ route('employee.index') }}"
                                               class="btn btn-secondary">

                                                {{ __('Back') }}
                                            </a>

                                        </div>

                                    </div>

                                </div>

                            </div>

                            <!-- RIGHT SIDE (Access Rights Panel) -->
                            <div class="col-md-4">

                                <div class="card h-100">

                                    <div class="card-body flex-grow-0 py-2">

                                        <div class="card-title-group">

                                            <div class="card-title">
                                                <h5 class="title">
                                                    {{ __('Access Rights') }}
                                                </h5>
                                            </div>

                                            <div class="card-tools d-none d-sm-inline-block">
                                                <a href="{{ route('employee.index') }}"
                                                   class="btn btn-sm btn-soft btn-secondary">

                                                    <span>{{ __('See all') }}</span>
                                                    <em class="icon ni ni-chevron-right"></em>

                                                </a>
                                            </div>

                                        </div>

                                    </div>

                                    <div class="card-body">

                                        <ul class="list-group">

                                            <li class="list-group-item">
                                                {{ __('Role:') }}
                                                <strong>
                                                    {{ ucfirst($employee->role) }}
                                                </strong>
                                            </li>

                                            <li class="list-group-item">
                                                {{ __('Status:') }}
                                                <strong>
                                                    {{ $employee->online ? __('Online') : __('Offline') }}
                                                </strong>
                                            </li>

                                        </ul>

                                    </div>

                                    <div class="table-responsive">
                                        @can('roles.manage')
                                        <div class="text-center py-2">
                                            <a href="{{ route('employee.access', $employee->id) }}" class="btn btn-primary btn-sm"><em class="icon ni ni-shield-check"></em><span>{{ __('Roles') }} &amp; {{ __('effective permissions') }}</span></a>
                                        </div>
                                        @endcan
                                        @if(!$access_rights)

                                        <div class="text-center py-2">
                                            <p class="text-muted mb-3">{{ __('No legacy access rights recorded for this employee.') }}</p>
                                        </div>

                                    @else

                                        @php
                                            $modules = [
                                                'store' => 'Store',
                                                'sales' => 'Sales',
                                                'expenses' => 'Expenses',
                                                'banking' => 'Banking',
                                                'assets' => 'Assets',
                                                'dashboard' => 'Dashboard',
                                                'wakala' => 'Wakala',
                                                'income' => 'Income',
                                                'production' => 'Production',
                                            ];
                                        @endphp

                                        <p class="small text-soft text-center mb-2">{{ __('Legacy access levels (used only while no role is assigned)') }}</p>

                                        <!-- TABLE -->
                                        <table class="table table-middle mb-0">
                                            <tbody>

                                                @foreach($modules as $key => $label)
                                                    <tr>
                                                        <td class="tb-col">
                                                            <div class="media-group">

                                                                <div class="media media-md flex-shrink-0 media-middle media-circle">
                                                                    <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="">
                                                                </div>

                                                                <div class="media-text">

                                                                    <span class="title">{{ $label }}</span>

                                                                    <span class="text smaller">
                                                                        {{ match((int) $access_rights->$key) {
                                                                            0 => 'No Access',
                                                                            1 => 'View Only',
                                                                            2 => 'View & Add',
                                                                            3 => 'Full Access',
                                                                            default => 'Unknown'
                                                                        } }}
                                                                    </span>

                                                                </div>

                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach

                                            </tbody>
                                        </table>

                                    @endif
                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

@include('backend.layout.footer')