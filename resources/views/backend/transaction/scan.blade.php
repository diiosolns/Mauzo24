<style type="text/css">
    /* ========================= */
/* QR Scanner Styling */
/* ========================= */

#reader {
    border: 1px solid #e5e9f2;
    border-radius: 8px;
    padding: 10px;
    background: #fff;
}

/* Scanner Buttons */
#reader button {

    background-color: #6576ff; /* match primary */
    color: #fff;

    border: none;
    border-radius: 6px;

    padding: 6px 12px;

    font-size: 13px;
    font-weight: 500;

    margin: 4px;

    transition: 0.2s;
}

/* Hover */
#reader button:hover {

    background-color: #364a63;

}

/* Dropdown camera select */
#reader select {

    border-radius: 6px;
    border: 1px solid #dbdfea;

    padding: 5px 8px;

    font-size: 13px;

}

/* Scanner video box */
#reader video {

    border-radius: 8px;

}

/* Scanner text labels */
#reader span {

    font-size: 13px;
    color: #526484;

}

#reader__scan_region svg path,
#reader__scan_region svg line,
#reader__scan_region svg polyline {

    stroke: var(--bs-primary) !important;

}

</style>              



@include('backend.layout.header')  
<!-- content -->
<div class="nk-content">
    <div class="container-fluid">
        <div class="nk-content-inner">
            <div class="nk-content-body">
                <!-- Display All Errors & Success at the Top -->
                @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <!-- end error/ success display view -->
                <div class="row g-gs">
                    <div class="col-xxl-7">
                        <div class="row g-gs">



                            <div class="col-md-12">
                                <!-- ========================= -->
                                <!-- QR Scanner -->
                                <!-- ========================= -->

                                    <!-- <h5>{{ __('Scan Item QR Code') }}</h5> -->

                                    <div id="reader" ></div>

                                    <div class="mt-2">
                                        <small class="text-muted">
                                            {{ __('Scan product QR to add item') }}
                                        </small>
                                    </div>

                            </div><!-- .col -->



                            
                        </div><!-- .row -->
                    </div><!-- .col -->
                </div><!-- .row -->





                <!-- Display Scanned Items here -->
                <div class="row g-gs mt-4">
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-body flex-grow-0 py-2">
                                <div class="card-title-group">
                                    <div class="card-title">
                                        <h5 class="title">{{ __('Order Items') }}</h5>
                                    </div>
                                    <div class="card-tools d-none1 d-sm-inline-block">
                                        <span id="grand-total" class="amount h1 text-primary">0</span>
                                    </div>
                                </div><!-- .card-title-group -->
                            </div><!-- .card-body -->

                            <form action="{{ route('transaction.scan_store') }}" method="POST">
                            @csrf
                            <div class="table-responsive mb-3">
                                
                                <table class="table table-middle mb-0">
                                    <tbody id="cart-items">
                                        <!-- Products will be added here -->
                                    </tbody>
                                </table>

                            </div>
                            
                            <div class=" pt-2 pl-2 pr-2 pb-2" style="margin-left: 20px;">
                                <button type="button" class="btn btn-warning btn-md"onclick="clearCart()">{{ __('Clear Cart') }} </button>
                            </div>

                            <div class="row g-gs p-2 pt-3 mb-3">
                                <!-- Transaction Date -->
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label class="form-label">{{ __('Transaction Date') }}</label>
                                        <div class="form-control-wrap">
                                            <input type="date" name="transdate" class="form-control" value="{{ date('Y-m-d') }}" required="">
                                        </div>
                                    </div>
                                </div>

                                <!-- Type -->
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label class="form-label">{{ __('Transaction Type') }}</label>
                                        <div class="form-control-wrap">
                                            <select name="type" class="js-select" data-search="true" data-sort="false" required="">
                                                <option value="">{{ __('Choose type') }}</option>
                                                <option value="Income" selected>{{ __('Income') }}</option>
                                                <option value="Purchase">{{ __('Purchases') }}</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <!-- Customer -->
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label class="form-label">{{ __('Customer/Supplier') }}</label>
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

                                <!-- Paid Amount -->
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label class="form-label">{{ __('Amount Paid') }}</label>
                                        <div class="form-control-wrap">
                                            <input type="hidden" name="amounttotal" value="0" id="amount-total">
                                            <input type="number" name="amountpaid" value="0" class="form-control" id="amount-paid" required="">
                                        </div>
                                    </div>
                                </div>

                                @include('backend.partials.payment-method')

                                <!-- Submit Button -->
                                <div class="col-lg-12 d-grid">
                                    <button type="submit" class="btn btn-primary">{{ __('Save Record') }}</button>
                                </div>
                            </div>

                            </form>
                        </div><!-- .card -->
                    </div>
                </div>
                <!-- End Scanned Items Display -->



            </div>
        </div>
    </div>
</div> <!-- .nk-content -->



@include('backend.layout.footer') 



<!-- ========================= -->
<!-- QR Script -->
<!-- ========================= -->

<!-- <script src="https://unpkg.com/html5-qrcode"></script> -->
<script src="{{ asset('backend/js/html5-qrcode/html5-qrcode.min.js') }}"></script>

<script>

let html5QrcodeScanner =
    new Html5QrcodeScanner(
        "reader",
        {
            fps: 10,
            qrbox: 250
        }
    );

html5QrcodeScanner.render(onScanSuccess);

// Loading all products into JS
const products = @json($Products);
const productMap = {};

// Build fast lookup
products.forEach(p => {
    productMap[p.barcode] = p;
});


/* ========================= */
/* QR Scan Success */
/* ========================= */

let lastScan = "";
let lastScanTime = 0;

/* NEW: running index for items */
let itemCounter = 0;

function onScanSuccess(decodedText) {

    let now = Date.now();

    // Prevent duplicate fast scans
    if (
        decodedText === lastScan &&
        now - lastScanTime < 1500
    ) {
        return;
    }

    lastScan = decodedText;
    lastScanTime = now;

    const product = productMap[decodedText];

    if(product){

        addItem(product);
        playBeep();

    }
    else{

        alert(@json(__('Product not found')));

    }

}

function playBeep() {

    /*let beep = new Audio(
        "https://actions.google.com/sounds/v1/cartoon/wood_plank_flicks.ogg"
    );*/

    let beep = new Audio(
        "{{ asset('sounds/beep1.ogg') }}"
    );

    beep.play();

}

function stopScanner() {

    html5QrcodeScanner.clear();

}


/* ========================= */
/* Add Item */
/* ========================= */

function escHtml(v) {
    return String(v == null ? '' : v).replace(/[&<>"'`]/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; });
}

function addItem(product) {

    let tbody = document.getElementById("cart-items");
    let rowId = "product-" + product.id;
    let existingRow = document.getElementById(rowId);

    // If product already exists → increase qty
    if (existingRow) {

        let qtyInput = existingRow.querySelector(".qty");
        qtyInput.value = parseInt(qtyInput.value) + 1;
        updateRowTotal(existingRow);

        return;
    }

    /* FIXED: use running index */
    let itemIndex = itemCounter++;

    let unitPrice = parseFloat(product.unitprice) || 0;
    let qnty = parseFloat(product.qnty) || 1;
    let qty = 1;
    let total = unitPrice * qty;

    let row = `
        <tr id="${rowId}">

            <td class="tb-col">
                <div class="media-group">
                    <div class="media media-md flex-shrink-0 media-middle media-circle">
                        <img src="{{ asset('backend/images/avatar/aa.jpg') }}">
                    </div>

                    <div class="media-text">

                        <div class="title py-2 d-flex justify-content-between align-items-center">
                            <span>${escHtml(product.name)}</span>
                            <span class="row-total amount h4 text-bg-success-soft">${formatNumber(total)}</span>
                        </div>

                        <span class="text smaller">
                            <div class="input-group">
                                <input type="hidden" name="items[${itemIndex}][itemid]" value="${product.id}">
                                <input onchange="updateRowTotal(this.closest('tr'))" type="number" name="items[${itemIndex}][qnty]" value="${qty}" min="1" max="${qnty}" class="qty form-control" placeholder="" aria-label=@json(__('Quantity')) aria-describedby="button-addon1">
                                <input onchange="updateRowTotal(this.closest('tr'))" type="number" name="items[${itemIndex}][price]" value="${unitPrice}" min="0"  class="unit-price form-control" placeholder="" aria-label=@json(__('Unit Price')) aria-describedby="button-addon1">
                                <button onclick="removeItem('${rowId}')" class="btn btn-outline-danger" type="button" id="button-addon1"><em class="icon ni ni-cross"></em></button>
                            </div>
                        </span>

                    </div>
                </div>
            </td>
        </tr>
    `;

    tbody.insertAdjacentHTML("beforeend", row);

    updateGrandTotal();
}



/* ========================= */
/* Remove Item */
/* ========================= */

function removeItem(rowId) {

    if(confirm(@json(__('Remove this item?')))){

        let row = document.getElementById(rowId);

        if(row){
            row.remove();
            updateGrandTotal();
        }
    }
}


/* ========================= */
/* Update Row Total */
/* ========================= */

function updateRowTotal(row) {

    let qtyInput =
        row.querySelector(".qty");

    let priceInput =
        row.querySelector(".unit-price");

    let qty =
        parseFloat(qtyInput.value) || 0;

    let price =
        parseFloat(priceInput.value) || 0;

    /* FIXED: get max from input */
    let maxQty =
        parseFloat(qtyInput.getAttribute("max")) || 1;

    // Prevent exceeding stock
    if (qty > maxQty) {

        alert(@json(__('Quantity exceeds available stock!')));

        qty = maxQty;
        qtyInput.value = maxQty;
    }

    // Auto remove if qty = 0
    if(qty <= 0){

        row.remove();
        updateGrandTotal();
        return;
    }

    let total = qty * price;

    row.querySelector(".row-total")
        .innerText = formatNumber(total);

    updateGrandTotal();
}



/* ========================= */
/* Clear Cart */
/* ========================= */

function clearCart() {

    if(confirm(@json(__('Clear all items?')))){

        document
            .getElementById("cart-items")
            .innerHTML = "";

        updateGrandTotal();
    }

}



/* ========================= */
/* Grand Total */
/* ========================= */

function updateGrandTotal() {

    let totals =
        document.querySelectorAll(".row-total");

    let sum = 0;

    totals.forEach(el => {

        sum += parseFloat(
            el.innerText.replace(/,/g, '')
        ) || 0;

    });

    document.getElementById("grand-total")
        .innerText = formatNumber(sum);

    // Update amount input automatically
    document.getElementById("amount-paid").value = sum;
    document.getElementById("amount-total").value = sum;
}



function formatNumber(number) {

    return number.toLocaleString('en-TZ');

}



/* ========================= */
/* Prevent Empty Submit */
/* ========================= */

document.querySelector("form")
    .addEventListener("submit", function(e){

        let rows =
            document.querySelectorAll("#cart-items tr");

        if(rows.length === 0){

            alert(@json(__('Cart is empty!')));
            e.preventDefault();

        }

});


/* ========================= */
/* Restart Scanner */
/* ========================= */

function restartScanner(){

    html5QrcodeScanner.render(onScanSuccess);

}

</script>