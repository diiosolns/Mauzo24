@include('backend.layout.header')                 

<!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">Booking List</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                                                        <li class="breadcrumb-item"><a href="#">Booking</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">Booking Tracking</li>
                                                    </ol>
                                                </nav>
                                        </div>
                                        <div class="nk-block-head-content">
                                            <ul class="d-flex">
                                                <li>
                                                    <a href="#" class="btn btn-md d-md-none btn-primary">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>Create</span>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a href="#" class="btn btn-primary d-none d-md-inline-flex">
                                                        <em class="icon ni ni-plus"></em>
                                                        <span>Create Request</span>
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
                                                    <th class="tb-col tb-col-check" data-sortable="false">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" value="">
                                                        </div>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">Request id</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">Requester</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">Provider</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">Amount</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">Booking Fee</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">Pick & Derivery</span>
                                                    </th>
                                                    <th class="tb-col tb-col-xl">
                                                        <span class="overline-title">Date</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">Service</span>
                                                    </th>
                                                    <th class="tb-col">
                                                        <span class="overline-title">Location</span>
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
                                                @foreach ($bookings as $booking)
                                                <tr>
                                                    <td class="tb-col tb-col-check">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" value="{{ $booking->id }}">
                                                        </div>
                                                    </td>
                                                    <td class="tb-col">
                                                        <a href="{{ route('booking.details',$booking->id) }}" class="text-light">RQ{{ $booking->id }}</a>
                                                    </td>
                                                    <td class="tb-col"><a href="{{ route('profile.view',$booking->customer_id) }}">
                                                        <span>{{ $booking->customer->username }}</span>
                                                        <small>{{ $booking->customer->phone }}</small>
                                                        <small>{{ $booking->customer->email }}</small></a>
                                                    </td>
                                                    <td class="tb-col"><a href="{{ route('profile.view',$booking->service_provider_id) }}">
                                                        <span>{{ $booking->provider->full_name }}</span>
                                                        <small>{{ $booking->provider->email }}</small>
                                                        <small>{{ $booking->provider->address }}</small></a>
                                                    </td>
                                                    <td class="tb-col"><span>{{ $booking->booking_amount }}</span></td>
                                                    <td class="tb-col"><span>{{ $booking->booking_fee }}</span></td>
                                                    <td class="tb-col"><span>{{ $booking->pic_delivery_fee }}</span></td>
                                                    <td class="tb-col tb-col-xl"><span>{{ $booking->booking_date }}</span></td>
                                                    <td class="tb-col"><span>{{ $booking->service_name }}</span></td>
                                                    <td class="tb-col"><span>{{ $booking->booking_location }}</span></td>
                                                    <td class="tb-col">
                                                        <span class="badge text-bg-success-soft">{{ $booking->status }}</span>
                                                    </td>
                                                    <td class="tb-col tb-col-end">
                                                        <div class="d-flex justify-content-end gap g-2">
                                                            <div class="gap-col">
                                                                <button type="button" class="btn btn-sm btn-icon btn-lighter" title="Print">
                                                                    <em class="icon ni ni-printer"></em>
                                                                </button>
                                                            </div>
                                                            <div class="gap-col">
                                                                <a href="{{ route('booking.details',$booking->id) }}" class="btn btn-sm btn-lighter"> Preview </a>
                                                            </div>
                                                        </div>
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