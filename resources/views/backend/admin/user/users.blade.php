 @include('backend.layout.header')                 
                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">Users List</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">User Manage</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">Users</li>
                                                    </ol>
                                                </nav>
                                        </div>
                                        <div class="nk-block-head-content">
                                            <ul class="d-flex">
                                                <li>
                                                    <a href="#" class="btn btn-md d-md-none btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>Add</span>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a href="{{ route('admin.users.index') }}" class="btn btn-primary d-none d-md-inline-flex" data-bs-toggle="modal" data-bs-target="#addUserModal">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>Add User</span>
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div><!-- .nk-block-head-between -->
                                </div><!-- .nk-block-head -->
                                <div class="nk-block">
                                    <div class="card">
                                        <table class="datatable-init table" data-nk-container="table-responsive">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="tb-col">
                                                        <span class="overline-title">Users</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">E-mail</span>
                                                    </th>
                                                    <th class="tb-col tb-col-xl">
                                                        <span class="overline-title">Role</span>
                                                    </th>
                                                    <th class="tb-col tb-col-xl">
                                                        <span class="overline-title">Joined Date</span>
                                                    </th>
                                                    <th class="tb-col tb-col-xxl">
                                                        <span class="overline-title">E-mail Verified Date</span>
                                                    </th>
                                                    <th class="tb-col tb-col-xxl">
                                                        <span class="overline-title">Last Update</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">Status</span>
                                                    </th>
                                                    <th class="tb-col tb-col-end" data-sortable="false">
                                                        <span class="overline-title">Action</span>
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($users as $user)
                                                <tr>
                                                    <td class="tb-col">
                                                        <div class="media-group">
                                                            <div class="media media-md media-middle media-circle">
                                                                <img src="backend/images/avatar/{{ $user->img }}" alt="user">
                                                            </div>
                                                            <div class="media-text">
                                                                <a href="{{ route('admin.users.profile', $user->id) }}" class="title">{{ $user->username }}</a>
                                                                <span class="small text">{{ $user->phone }}</span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="tb-col">{{ $user->email }}</td>
                                                    <td class="tb-col">{{ ucfirst($user->role) }}</td>
                                                    <td class="tb-col">{{ $user->created_at }}</td>
                                                    <td class="tb-col tb-col-xxl">{{ $user->email_verified_at }}</td>
                                                    <td class="tb-col tb-col-xxl">{{ $user->updated_at }}</td>
                                                    <td class="tb-col">
                                                        <span class="badge text-bg-success-soft">Active</span>
                                                    </td>
                                                    <td class="tb-col tb-col-end">
                                                        <div class="dropdown">
                                                            <a href="#" class="btn btn-sm btn-icon btn-zoom me-n1" data-bs-toggle="dropdown">
                                                                <em class="icon ni ni-more-v"></em>
                                                            </a>
                                                            <div class="dropdown-menu dropdown-menu-sm dropdown-menu-end">
                                                                <div class="dropdown-content py-1">
                                                                    <ul class="link-list link-list-hover-bg-primary link-list-md">
                                                                        <li>
                                                                            <a href="{{ route('admin.users.edit', $user->id) }}"><em class="icon ni ni-edit"></em><span>Edit</span></a>
                                                                        </li>
                                                                        <li>
                                                                            <a href="{{ route('admin.users.delete', $user->id) }}"><em class="icon ni ni-trash"></em><span>Delete</span></a>
                                                                        </li>
                                                                        <li>
                                                                            <a href="{{ route('admin.users.profile', $user->id) }}"><em class="icon ni ni-eye"></em><span>View Details</span></a>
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
                                    </div><!-- .card -->
                                </div><!-- .nk-block -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->

@include('backend.layout.footer')  