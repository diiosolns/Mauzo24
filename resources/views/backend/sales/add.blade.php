@include('backend.layout.header')   
                <!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head-between flex-wrap gap g-2">
                                        <div class="nk-block-head-content">
                                            <h2 class="nk-block-title">{{ __('Add Sales & Income') }}</h1>
                                                <nav>
                                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                                        <li class="breadcrumb-item"><a href="{{ route('sales.index') }}">{{ __('Manage') }}</a></li>
                                                        <li class="breadcrumb-item active" aria-current="page">{{ __('Add new') }}</li>
                                                    </ol>
                                                </nav>
                                        </div>
                                        @can('sales.create')
                                        <div class="nk-block-head-content">
                                            <a href="{{ route('imports.show', 'sales') }}" class="btn btn-light" title="{{ __('Add many at once from a CSV file') }}"><em class="icon ni ni-upload"></em><span>{{ __('Import from CSV') }}</span></a>
                                        </div>
                                        @endcan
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


<form action="{{ route('sales.store') }}" method="POST">
    @csrf

    <div class="row g-gs p-2 pt-3 mb-3">
        <!-- Transaction Date -->
        <div class="col-lg-6">
            <div class="form-group">
                <label class="form-label">{{ __('Transaction date') }}</label>
                <div class="form-control-wrap">
                    <input type="date" name="transdate" class="form-control" value="{{ date('Y-m-d') }}" required="">
                </div>
            </div>
        </div>

        <!-- Due Date -->
        <div class="col-lg-6">
            <div class="form-group">
                <label class="form-label">{{ __('Due date') }}</label>
                <div class="form-control-wrap">
                    <input type="date" name="duedate" class="form-control" value="{{ date('Y-m-d') }}" required="">
                </div>
            </div>
        </div>

        <!-- Customer -->
        <div class="col-lg-6">
            <div class="form-group">
                <label class="form-label">{{ __('Customer') }}</label>
                <div class="form-control-wrap">
                    <select name="customerid" class="js-select" data-search="true" data-sort="false" required="">
                        <option value="">{{ __('Choose customer') }}</option>
                        @foreach ($Customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Delivery Status -->
        <div class="col-lg-6">
            <div class="form-group">
                <label class="form-label">{{ __('Delivery') }}</label>
                <div class="form-control-wrap">
                    <select name="delivery" class="js-select" data-search="true" data-sort="false" required="">
                        <option value="Done" selected>{{ __('Done') }}</option>
                        <option value="Pending">{{ __('Pending') }}</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Add Sold Items Section -->
        <div class="col-lg-12">
            <h5 class="title">{{ __('Add Sold Items') }}</h5>
            <div class="table-responsive">
                <table class="table table-middle table-sm mb-0 full-width-table" style="width: 100% !important;">
                    <thead class="table-light table-head-sm ">
                        <tr>
                            <th class="tb-col" style="width: 50% !important;">{{ __('Item') }}</th>
                            <th class="tb-col" style="width: 23% !important;">{{ __('Qnty') }}</th>
                            <th class="tb-col" style="width: 25% !important;">{{ __('Amount') }}</th>
                            <th class="tb-col tb-col-end tb-col-sm1" style="width: 2% !important;"><em class="icon ni ni-cross"></em></th>
                        </tr>
                    </thead>
                    <tbody id="items-wrapper">
                        <!-- Dynamic Items Will Be Appended Here -->
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-primary mt-2" id="add-item">{{ __('Add Item') }}</button>
            <h5 class="pt-1">{{ __('Total sales:') }} <span id="total-sales">0</span></h5>
        </div>

        <!-- Add Other Services Section -->
        <div class="col-lg-12">
            <h5 class="title">{{ __('Add Other Services') }}</h5>
            <div class="table-responsive">
                <table class="table table-middle table-sm mb-0 full-width-table" style="width: 100% !important;">
                    <thead class="table-light table-head-sm ">
                        <tr>
                            <th class="tb-col" style="width: 50% !important;">{{ __('Service') }}</th>
                            <th class="tb-col" style="width: 23% !important;">{{ __('Qnty') }}</th>
                            <th class="tb-col" style="width: 25% !important;">{{ __('Amount') }}</th>
                            <th class="tb-col tb-col-end tb-col-sm1" style="width: 2% !important;"><em class="icon ni ni-cross"></em></th>
                        </tr>
                    </thead>
                    <tbody id="services-wrapper">
                        <!-- Dynamic Services Will Be Appended Here -->
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-primary mt-2" id="add-service">{{ __('Add Service') }}</button>
            <h5 class="pt-2">{{ __('Total income:') }} <span id="total-income">0</span></h5>
        </div>

        <!-- Total Amounts -->
        <div class="col-lg-12">
            <h4 class="text-color-primary"><b>{{ __('Total amount:') }} <span id="total-amount">0</span></b></h4>
        </div>

        <!-- Amount Total and Paid -->
        <div class="col-lg-6">
            <div class="form-group">
                <label class="form-label">{{ __('Total Amount') }}</label>
                <div class="form-control-wrap">
                    <input type="number" name="amounttotal" class="form-control" required="">
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="form-group">
                <label class="form-label">{{ __('Amount Paid') }}</label>
                <div class="form-control-wrap">
                    <input type="number" name="amountpaid" class="form-control" required="">
                </div>
            </div>
        </div>
        @include('backend.partials.payment-method')

        <!-- Remarks -->
        <div class="col-lg-12">
            <div class="form-group">
                <label class="form-label">{{ __('Remarks') }}</label>
                <div class="form-control-wrap">
                    <textarea class="form-control" rows="2" name="remarks"></textarea>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="col-lg-12">
            <button type="submit" class="btn btn-primary">{{ __('Save Record') }}</button>
        </div>
    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        let itemIndex = 0;
        let serviceIndex = 0;

        // Initialize Select2 for all current selects
        function initializeSelect2() {
            $('.select2').select2({
                width: '100%', // Adjust the width to fit the container
                placeholder: @json(__('Search here')), // Placeholder for the main select box
                allowClear: true // Allow clearing the selection
            }).on('select2:open', function() {
                setTimeout(() => {
                    // Find the search input field inside the currently open dropdown
                    let searchField = document.querySelector('.select2-container--open .select2-search__field');
                    if (searchField) {
                        searchField.focus();
                        searchField.setAttribute('placeholder', 'Search ...'); // Set the search field placeholder
                    }
                }, 0);
            });
        }


        function updateTotal() {
            let totalSales = 0;
            let totalIncome = 0;

            // Calculate total sales
            document.querySelectorAll('#items-wrapper tr').forEach(function(row) {
                const qnty = parseFloat(row.querySelector('[name^="items"][name$="[qnty]"]').value) || 0;
                const price = parseFloat(row.querySelector('[name^="items"][name$="[total_amount]"]').value) || 0;
                const amount = price;
                totalSales += amount;
            });

            // Calculate total income
            document.querySelectorAll('#services-wrapper tr').forEach(function(row) {
                const qnty = parseFloat(row.querySelector('[name^="services"][name$="[qnty]"]').value) || 0;
                const price = parseFloat(row.querySelector('[name^="services"][name$="[total_amount]"]').value) || 0;
                const amount = price;
                totalIncome += amount;
            });
            
            const totalAmount = totalSales + totalIncome;

            // Update totals in DOM
            document.getElementById('total-sales').innerText = totalSales.toFixed(0);
            document.getElementById('total-income').innerText = totalIncome.toFixed(0);
            document.getElementById('total-amount').innerText = (totalSales + totalIncome).toFixed(0);
            
            // Set amounttotal and amountpaid to the totalAmount
            document.querySelector('input[name="amounttotal"]').value = totalAmount.toFixed(0);
            document.querySelector('input[name="amountpaid"]').value = totalAmount.toFixed(0);
        }

        // Add Item
        document.getElementById('add-item').addEventListener('click', function() {
            const wrapper = document.getElementById('items-wrapper');
            const row = `
                <tr>
                    <td class="tb-col">
                        <select class="form-control select2" name="items[${itemIndex}][itemid]" required="">
                            <option value="">Choose an item</option>
                            @foreach ($Products as $product)
                                <option value="{{ \App\Support\Html::inTemplate($product->id) }}" data-stock="{{ \App\Support\Html::inTemplate($product->qnty) }}">{{ \App\Support\Html::inTemplate($product->name) }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td class="tb-col"><input type="number" name="items[${itemIndex}][qnty]" class="form-control item-quantity" required=""></td>
                    <td class="tb-col"><input type="number" name="items[${itemIndex}][total_amount]" class="form-control" required=""></td>
                    <td class="tb-col tb-col-end tb-col-sm1"><button type="button" class="btn btn-color-dark btn-hover-danger btn-icon btn-soft btn-sm remove-item"><em class="icon ni ni-cross"></em></button></td>
                </tr>
            `;
            wrapper.insertAdjacentHTML('beforeend', row);
            itemIndex++;

            // Initialize Select2 for newly added select inputs
            initializeSelect2();
        });

        // Event delegation for dynamically added items and stock validation
        document.addEventListener('input', function(e) {
            if (e.target.matches('.item-quantity')) {
                const row = e.target.closest('tr');
                const selectedItem = row.querySelector('select[name^="items"]');
                const enteredQuantity = parseFloat(e.target.value) || 0;
                const stockAvailable = parseFloat(selectedItem.options[selectedItem.selectedIndex].dataset.stock) || 0;

                if (enteredQuantity > stockAvailable) {
                    alert(@json(__('Entered quantity exceeds available stock for this product!')));
                    e.target.value = stockAvailable; // Optionally set to max available stock
                }
            }
            if (e.target.matches('[name^="items"][name$="[qnty]"], [name^="items"][name$="[total_amount]"], [name^="services"][name$="[qnty]"], [name^="services"][name$="[total_amount]"]')) {
                updateTotal();
            }
        });

        // Add Service (unchanged)
        document.getElementById('add-service').addEventListener('click', function() {
            const wrapper = document.getElementById('services-wrapper');
            const row = `
                <tr>
                    <td class="tb-col">
                        <select class="form-control select2" name="services[${serviceIndex}][serviceid]" required="">
                            <option value="">Choose a service</option>
                            @foreach ($Dropdowns as $dropdown)
                                <option value="{{ \App\Support\Html::inTemplate($dropdown->id) }}">{{ \App\Support\Html::inTemplate($dropdown->keyword) }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td class="tb-col"><input type="number" name="services[${serviceIndex}][qnty]" class="form-control" required=""></td>
                    <td class="tb-col"><input type="number" name="services[${serviceIndex}][total_amount]" class="form-control" required=""></td>
                    <td class="tb-col tb-col-end tb-col-sm1"><button type="button" class="btn btn-color-dark btn-hover-danger btn-icon btn-soft btn-sm remove-service"><em class="icon ni ni-cross"></em></button></td>
                </tr>
            `;
            wrapper.insertAdjacentHTML('beforeend', row);
            serviceIndex++;

            // Initialize Select2 for newly added select inputs
            initializeSelect2();
        });

        // Remove item or service (unchanged)
        document.addEventListener('click', function(e) {
            if (e.target.closest('.remove-item') || e.target.closest('.remove-service')) {
                e.target.closest('tr').remove();
                updateTotal();
            }
        });

        // Initialize Select2 for the first time on page load
        initializeSelect2();
    });
</script>







                                            </div><!-- .col -->
                                            <div class="col-md-4">
                                        <div class="card h-100">
                                            <div class="card-body flex-grow-0 py-2">
                                                <div class="card-title-group">
                                                    <div class="card-title">
                                                        <h5 class="title">{{ __('System Input Data') }}</h5>
                                                    </div>
                                                    <div class="card-tools d-none d-sm-inline-block">
                                                        <a href="{{ route('product.index') }}" class="btn btn-sm btn-soft btn-secondary"><span>{{ __('See all') }}</span> <em class="icon ni ni-chevron-right"></em></a>
                                                    </div>
                                                </div><!-- .card-title-group -->
                                            </div><!-- .card-body -->
                                            <div class="table-responsive">
                                                <table class="table table-middle mb-0">
                                                    <tbody>
                                                        <tr>
                                                            <td class="tb-col">
                                                                <div class="media-group">
                                                                    <div class="media media-md flex-shrink-0 media-middle media-circle">
                                                                        <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="">
                                                                    </div>
                                                                    <div class="media-text">
                                                                        <a href="{{ route('product.index') }}" class="title">{{ __('Products (Sold Items)') }}</a>
                                                                        <span class="text smaller">{{ \App\Support\Prefs::number($productCount, 0) }}</span>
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
                                                                                    <a href="{{ route('product.index') }}"><em class="icon ni ni-edit"></em><span>{{ __('Add new') }}</span></a>
                                                                                </li>
                                                                                <li>
                                                                                    <a href="{{ route('product.index') }}"><em class="icon ni ni-eye"></em><span>{{ __('View Details') }}</span></a>
                                                                                </li>
                                                                            </ul>
                                                                        </div>
                                                                    </div>
                                                                </div><!-- dropdown -->
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="tb-col">
                                                                <div class="media-group">
                                                                    <div class="media media-md flex-shrink-0 media-middle media-circle">
                                                                        <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="">
                                                                    </div>
                                                                    <div class="media-text">
                                                                        <a href="{{ route('dropdown.index') }}" class="title">{{ __('Services (Non-inventory)') }}</a>
                                                                        <span class="text smaller">{{ \App\Support\Prefs::number($dropdownCount, 0) }}</span>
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
                                                                                    <a href="{{ route('dropdown.index') }}"><em class="icon ni ni-edit"></em><span>{{ __('Add new') }}</span></a>
                                                                                </li>
                                                                                <li>
                                                                                    <a href="{{ route('dropdown.index') }}"><em class="icon ni ni-eye"></em><span>{{ __('View Details') }}</span></a>
                                                                                </li>
                                                                            </ul>
                                                                        </div>
                                                                    </div>
                                                                </div><!-- dropdown -->
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="tb-col">
                                                                <div class="media-group">
                                                                    <div class="media media-md flex-shrink-0 media-middle media-circle">
                                                                        <img src="{{ asset('backend/images/avatar/aa.jpg') }}" alt="">
                                                                    </div>
                                                                    <div class="media-text">
                                                                        <a href="{{ route('customer.index') }}" class="title">{{ __('Customers') }}</a>
                                                                        <span class="text smaller">{{ \App\Support\Prefs::number($customerCount, 0) }}</span>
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
                                                                                    <a href="{{ route('customer.index') }}"><em class="icon ni ni-edit"></em><span>{{ __('Add new') }}</span></a>
                                                                                </li>
                                                                                <li>
                                                                                    <a href="{{ route('customer.index') }}"><em class="icon ni ni-eye"></em><span>{{ __('View Details') }}</span></a>
                                                                                </li>
                                                                            </ul>
                                                                        </div>
                                                                    </div>
                                                                </div><!-- dropdown -->
                                                            </td>
                                                        </tr>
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