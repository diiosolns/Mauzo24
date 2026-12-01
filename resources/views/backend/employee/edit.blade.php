@include('backend.layout.header')   

<div class="nk-content">
    <div class="container">
        <div class="nk-content-inner">
            <div class="nk-content-body">

                <!-- Header -->
                <div class="nk-block-head">
                    <div class="nk-block-head-between flex-wrap gap g-2">
                        <div class="nk-block-head-content">

                            <h2 class="nk-block-title">{{ __('Edit Employee Profile') }}</h2>

                            <nav>
                                <ol class="breadcrumb breadcrumb-arrow mb-0">
                                    <li class="breadcrumb-item">
                                        <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
                                    </li>

                                    <li class="breadcrumb-item">
                                        <a href="{{ route('employee.index') }}">{{ __('Manage') }}</a>
                                    </li>

                                    <li class="breadcrumb-item active">
                                        {{ __('Edit Employee') }}
                                    </li>
                                </ol>
                            </nav>

                        </div>
                    </div>
                </div>

                <div class="nk-block">
                    <div class="card">

                        <!-- Errors -->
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

                            <!-- FORM -->
                            <div class="col-md-8">

                                <form action="{{ route('employee.update', $employee->id) }}" method="POST">
                                    
                                    @csrf
                                    @method('PUT')

                                    <div class="row g-gs p-2 pt-3 mb-3">

                                        <!-- Name -->
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label class="form-label">{{ __('Full Name') }}</label>
                                                <input type="text"
                                                       name="name"
                                                       class="form-control"
                                                       value="{{ old('name', $employee->name) }}"
                                                       required>
                                            </div>
                                        </div>

                                        <!-- Phone -->
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label class="form-label">{{ __('Phone No.') }}</label>
                                                <input type="text"
                                                       name="phone"
                                                       class="form-control"
                                                       value="{{ old('phone', $employee->phone) }}"
                                                       required>
                                            </div>
                                        </div>

                                        <!-- Email -->
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label class="form-label">{{ __('Mail Address') }}</label>
                                                <input type="email"
                                                       name="email"
                                                       class="form-control"
                                                       value="{{ old('email', $employee->email) }}">
                                            </div>
                                        </div>

                                        <!-- Role -->
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label class="form-label">{{ __('Position') }}</label>

                                                <select name="role"
                                                        class="js-select"
                                                        required>

                                                    <option value="">{{ __('Choose role') }}</option>

                                                    <option value="Owner"
                                                        {{ $employee->role=='Owner' ? 'selected' : '' }}>
                                                        {{ __('Administrator') }}
                                                    </option>

                                                    <option value="Worker"
                                                        {{ $employee->role=='Worker' ? 'selected' : '' }}>
                                                        {{ __('Supper Worker') }}
                                                    </option>

                                                    <option value="Worker2"
                                                        {{ $employee->role=='Worker2' ? 'selected' : '' }}>
                                                        {{ __('Normal Worker') }}
                                                    </option>

                                                </select>
                                            </div>
                                        </div>

                                        <!-- Password (Optional) -->
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label class="form-label">
                                                    {{ __('New Password (optional)') }}
                                                </label>

                                                <input type="password"
                                                       name="password"
                                                       class="form-control"
                                                       placeholder="{{ __('Leave blank to keep current') }}">
                                            </div>
                                        </div>

                                        <!-- Expire Date -->
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label class="form-label">{{ __('Expire Date') }}</label>

                                                <input type="date"
                                                       name="expdate"
                                                       class="form-control"
                                                       value="{{ old('expdate', $employee->expdate) }}">
                                            </div>
                                        </div>

                                        <!-- Registered By -->
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label class="form-label">{{ __('Registered by') }}</label>

                                                <input type="text"
                                                       class="form-control"
                                                       value="{{ Auth::user()->name }}"
                                                       disabled>
                                            </div>
                                        </div>

                                        <!-- Submit -->
                                        <div class="col-lg-12">
                                            <button type="submit"
                                                    class="btn btn-primary">
                                                {{ __('Update Record') }}
                                            </button>
                                        </div>

                                    </div>

                                </form>

                            </div>

                            <!-- RIGHT PANEL -->
                            <div class="col-md-4">

                                <div class="card h-100">

                                    <div class="card-body flex-grow-0 py-2">

                                        <div class="card-title-group">
                                            <h5 class="title">{{ __('My Employees') }}</h5>

                                            <a href="{{ route('employee.index') }}"
                                               class="btn btn-sm btn-soft btn-secondary">
                                                {{ __('See all') }}
                                            </a>

                                        </div>

                                    </div>

                                    <div class="table-responsive">

                                        <table class="table table-middle mb-0">

                                            <tbody>

                                                @foreach ($Employees as $emp)

                                                <tr>

                                                    <td>

                                                        <div class="media-group">

                                                            <div class="media media-md media-circle">

                                                                <img src="{{ asset('backend/images/users/'.$emp->userimg) }}">

                                                            </div>

                                                            <div class="media-text">

                                                                <a href="{{ route('employee.show', $emp->id) }}"
                                                                   class="title">

                                                                    {{ $emp->name }}

                                                                </a>

                                                                <span class="text smaller">

                                                                    {{ $emp->phone }}

                                                                </span>

                                                            </div>

                                                        </div>

                                                    </td>

                                                </tr>

                                                @endforeach

                                            </tbody>

                                        </table>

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