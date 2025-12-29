@extends('admin.master.master')
@section('title', 'Create Exchange')
@section('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <style>
        .bg-light-blue { background-color: #f3f6f9; }
        .table th { background-color: #e9ecef; font-weight: 600; font-size: 0.85rem; vertical-align: middle;}
        .select2-container { width: 100% !important; }
        .select2-selection__rendered { line-height: 36px !important; }
        .select2-container .select2-selection--single { height: 38px !important; border: 1px solid #ced4da; }
        .select2-selection__arrow { height: 36px !important; }
        
        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #344767;
            border-bottom: 2px solid #ddd;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        {{-- Exchange Form --}}
        <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.exchange.store', tenant('id')) }}@else{{ route('exchange.store') }}@endif" method="POST" id="exchangeForm">
            @csrf
            
            {{-- 1. Invoice Search Section --}}
            <div class="card mb-4 shadow-sm">
                <div class="card-body">
                    <div class="row align-items-end">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Original Invoice No <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" id="search_invoice" class="form-control" placeholder="Enter Invoice No (e.g. POS-20231220-1234)">
                                <button type="button" id="btnSearchInvoice" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div id="invoice_info" class="p-2 bg-light rounded" style="display:none;">
                                <strong>Customer:</strong> <span id="customer_name"></span> <br>
                                <strong>Date:</strong> <span id="invoice_date"></span>
                                <input type="hidden" name="sell_id" id="sell_id">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div id="exchange_area" style="display:none;">
                
                <div class="row">
                    {{-- 2. Return Items Section --}}
                    <div class="col-md-12 mb-4">
                        <div class="card shadow-sm border-danger">
                            <div class="card-header bg-light-danger">
                                <h6 class="mb-0 text-danger fw-bold"><i class="fas fa-undo me-1"></i> Items to Return (From Invoice)</h6>
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-bordered mb-0">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Product</th>
                                            <th>Sell Type</th>
                                            <th>Sold Price</th>
                                            <th>Sold Qty</th>
                                            <th width="15%" class="text-danger">Return Qty</th>
                                            <th>Total Return Value</th>
                                        </tr>
                                    </thead>
                                    <tbody id="returnTableBody">
                                        {{-- Populated via AJAX --}}
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="5" class="text-end fw-bold">Total Returned Amount:</td>
                                            <td><input type="text" name="returned_amount" id="returned_amount" class="form-control fw-bold bg-white text-danger" readonly value="0.00"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- 3. New Purchase Section --}}
                    <div class="col-md-12 mb-4">
                        <div class="card shadow-sm border-success">
                            <div class="card-header bg-light-success">
                                <h6 class="mb-0 text-success fw-bold"><i class="fas fa-cart-plus me-1"></i> New Items to Purchase</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Search Product</label>
                                    <select id="product_search" class="form-control"></select>
                                </div>
                                
                                <table class="table table-bordered align-middle">
                                    <thead class="bg-light">
                                        <tr>
                                            <th width="40%">Product</th>
                                            <th width="15%">Type</th>
                                            <th width="15%">Price</th>
                                            <th width="10%">Quantity</th>
                                            <th width="15%">Total</th>
                                            <th width="5%">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="newItemsTableBody">
                                        {{-- Dynamic Rows --}}
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="4" class="text-end fw-bold">Total New Purchase:</td>
                                            <td><input type="text" name="new_purchase_amount" id="new_purchase_amount" class="form-control fw-bold bg-white text-success" readonly value="0.00"></td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 4. Calculation Summary --}}
                <div class="row justify-content-end">
                    <div class="col-md-5">
                        <div class="card shadow-sm">
                            <div class="card-body bg-light">
                                <h6 class="section-title">Exchange Summary</h6>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span>New Purchase Total:</span>
                                    <span class="fw-bold text-success" id="summary_new">0.00</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2 border-bottom pb-2">
                                    <span>Less: Returned Amount:</span>
                                    <span class="fw-bold text-danger" id="summary_return">0.00</span>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-3 pt-2">
                                    <span class="fw-bold h5">Balance:</span>
                                    <span class="fw-bold h5" id="summary_balance">0.00</span>
                                </div>
                                <p class="small text-muted" id="balance_note">Positive means customer pays, Negative means shop refunds.</p>

                                <div id="payment_section" style="display:none;">
                                    <div class="mb-2">
                                        <label class="fw-bold">Paid Amount (By Customer):</label>
                                        <input type="number" name="paid_amount" id="paid_amount" class="form-control" value="0">
                                    </div>
                                </div>

                                <div id="refund_section" style="display:none;">
                                    <div class="mb-2">
                                        <label class="fw-bold">Refunded Amount (To Customer):</label>
                                        <input type="number" name="refunded_amount" id="refunded_amount" class="form-control" value="0">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="fw-bold">Note:</label>
                                    <textarea name="note" class="form-control" rows="2"></textarea>
                                </div>

                                <button type="submit" class="btn btn-dark w-100 fw-bold">Process Exchange</button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </form>
    </div>

    {{-- INVOICE MODAL --}}
    <div class="modal fade" id="invoiceModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title">Exchange Invoice</h5>
                    <button type="button" class="btn-close" onclick="location.reload()" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="invoiceModalContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary"></div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <div class="btn-group">
                        <a href="#" id="btnPrintA4" target="_blank" class="btn btn-outline-dark">
                            <i class="fas fa-print me-1"></i> A4 Print
                        </a>
                        <a href="#" id="btnPrintPos" target="_blank" class="btn btn-outline-dark">
                            <i class="fas fa-receipt me-1"></i> POS Print
                        </a>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="location.reload()">Close & New</button>
                </div>
            </div>
        </div>
    </div>

</main>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    
    // --- 1. SEARCH INVOICE (Tenant Aware) ---
    $('#btnSearchInvoice').on('click', function() {
        let invoice = $('#search_invoice').val();
        if(!invoice) {
            Swal.fire('Error', 'Please enter invoice number', 'error');
            return;
        }

        let searchUrl = "@if(function_exists('tenant') && tenant('id')){{ route('tenant.exchange.search', tenant('id')) }}@else{{ route('exchange.search') }}@endif";

        $.ajax({
            url: searchUrl,
            type: "POST",
            data: { 
                invoice_no: invoice, 
                _token: "{{ csrf_token() }}" 
            },
            success: function(res) {
                if(res.status) {
                    $('#exchange_area').show();
                    $('#invoice_info').show();
                    $('#customer_name').text(res.data.customer ? res.data.customer.name : 'Walk-in');
                    $('#invoice_date').text(res.data.sell_date);
                    $('#sell_id').val(res.data.id);

                    // Populate Return Table
                    let rows = '';
                    res.data.details.forEach((item, index) => {
                        let price = parseFloat(item.price || item.unit_price || 0); 
                        
                        rows += `
                            <tr>
                                <td>
                                    ${item.product.product_name}
                                    <input type="hidden" name="return_items[${index}][product_id]" value="${item.product_id}">
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">${item.sell_type}</span>
                                    <input type="hidden" name="return_items[${index}][sell_type]" value="${item.sell_type}">
                                </td>
                                <td>
                                    <input type="number" name="return_items[${index}][price]" class="form-control-plaintext p-0" readonly value="${price}">
                                </td>
                                <td>${item.quantity}</td>
                                <td>
                                    <input type="number" name="return_items[${index}][quantity]" class="form-control return-qty" min="0" max="${item.quantity}" value="0">
                                </td>
                                <td>
                                    <span class="return-subtotal fw-bold">0.00</span>
                                </td>
                            </tr>
                        `;
                    });
                    $('#returnTableBody').html(rows);
                    calculateSummary();
                } else {
                    Swal.fire('Error', res.message, 'error');
                    $('#exchange_area').hide();
                }
            },
            error: function() {
                Swal.fire('Error', 'Something went wrong searching the invoice.', 'error');
            }
        });
    });

    // --- 2. CALCULATE RETURN TOTAL ---
    $(document).on('input', '.return-qty', function() {
        let row = $(this).closest('tr');
        let price = parseFloat(row.find('input[name*="[price]"]').val()) || 0;
        let qty = parseFloat($(this).val()) || 0;
        let max = parseFloat($(this).attr('max'));

        if(qty > max) {
            alert("Cannot return more than sold quantity!");
            $(this).val(max);
            qty = max;
        }

        let subtotal = price * qty;
        row.find('.return-subtotal').text(subtotal.toFixed(2));
        
        let totalReturn = 0;
        $('.return-subtotal').each(function() {
            totalReturn += parseFloat($(this).text()) || 0;
        });
        $('#returned_amount').val(totalReturn.toFixed(2));
        calculateSummary();
    });

    // --- 3. NEW PRODUCT SEARCH (Tenant Aware) ---
    $('#product_search').select2({
        placeholder: "Search new product...",
        allowClear: true,
        ajax: {
            // NOTE: Using Sell Controller's search method as it has the correct price data
            url: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.sell.searchProducts', tenant('id')) }}@else{{ route('sell.searchProducts') }}@endif",
            dataType: 'json',
            delay: 250,
            data: function (params) { return { term: params.term }; },
            processResults: function (data) { return { results: data }; }
        }
    });

    let newRowCount = 0;
    $('#product_search').on('select2:select', function (e) {
        let data = e.params.data;
        addNewItemRow(data);
        $('#product_search').val(null).trigger('change');
    });

    // --- ADD ROW WITH DYNAMIC PRICE LOGIC ---
    function addNewItemRow(product) {
        newRowCount++;
        
        let sellTypeHtml = '';
        let initialPrice = 0; 
        
        // Options
        let optionUnit = `<option value="unit">Per Unit</option>`;
        let optionStripe = `<option value="stripe">Full Stripe</option>`;
        let optionBox = `<option value="box">Full Box</option>`;

        // Determine Initial Price based on Sell Type Name
        if(product.sell_type_name === 'Single Unit') {
            sellTypeHtml = `<input type="text" class="form-control bg-light" readonly value="Single Unit">
                            <input type="hidden" name="new_items[${newRowCount}][sell_type]" value="unit">`;
            initialPrice = parseFloat(product.price_unit) || 0;
        } 
        else {
            // IMPORTANT: Inject data attributes for dynamic price change
            sellTypeHtml = `<select class="form-select new-sell-type" name="new_items[${newRowCount}][sell_type]" 
                                data-price-unit="${product.price_unit}" 
                                data-price-stripe="${product.price_stripe}" 
                                data-price-box="${product.price_box}">`;
            
            if(product.sell_type_name === 'Full Stripe') {
                sellTypeHtml += optionStripe + optionBox;
                initialPrice = parseFloat(product.price_stripe) || 0;
            } else {
                sellTypeHtml += optionUnit + optionStripe + optionBox;
                initialPrice = parseFloat(product.price_unit) || 0; 
            }
            sellTypeHtml += `</select>`;
        }

        let html = `
            <tr>
                <td>
                    <span class="fw-bold text-primary">${product.text}</span>
                    <input type="hidden" name="new_items[${newRowCount}][product_id]" value="${product.id}">
                </td>
                <td>${sellTypeHtml}</td>
                <td>
                    <input type="number" name="new_items[${newRowCount}][price]" class="form-control new-price bg-light" readonly value="${initialPrice}" step="0.01">
                </td>
                <td>
                    <input type="number" name="new_items[${newRowCount}][quantity]" class="form-control new-qty text-center" value="1" min="1">
                </td>
                <td>
                    <input type="number" class="form-control new-subtotal bg-light" readonly value="${initialPrice}" step="0.01">
                </td>
                <td>
                    <button type="button" class="btn btn-danger btn-sm remove-row"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `;
        $('#newItemsTableBody').append(html);
        calculateNewTotal();
    }

    // --- 4. HANDLE SELL TYPE CHANGE (DYNAMIC PRICE) ---
    $(document).on('change', '.new-sell-type', function() {
        let row = $(this).closest('tr');
        let selectedType = $(this).val(); 
        
        // Fetch prices from data attributes
        let priceUnit = parseFloat($(this).data('price-unit')) || 0;
        let priceStripe = parseFloat($(this).data('price-stripe')) || 0;
        let priceBox = parseFloat($(this).data('price-box')) || 0;

        let newPrice = 0;
        if(selectedType === 'unit') newPrice = priceUnit;
        else if(selectedType === 'stripe') newPrice = priceStripe;
        else if(selectedType === 'box') newPrice = priceBox;

        // Update Price Input and Recalculate
        row.find('.new-price').val(newPrice);
        updateNewRowTotal(row);
    });

    $(document).on('input', '.new-qty', function() {
        updateNewRowTotal($(this).closest('tr'));
    });

    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
        calculateNewTotal();
    });

    function updateNewRowTotal(row) {
        let price = parseFloat(row.find('.new-price').val()) || 0;
        let qty = parseFloat(row.find('.new-qty').val()) || 0;
        row.find('.new-subtotal').val((price * qty).toFixed(2));
        calculateNewTotal();
    }

    function calculateNewTotal() {
        let total = 0;
        $('.new-subtotal').each(function() {
            total += parseFloat($(this).val()) || 0;
        });
        $('#new_purchase_amount').val(total.toFixed(2));
        calculateSummary();
    }

    // --- 5. FINAL SUMMARY ---
    function calculateSummary() {
        let returned = parseFloat($('#returned_amount').val()) || 0;
        let newBuy = parseFloat($('#new_purchase_amount').val()) || 0;
        let balance = newBuy - returned;

        $('#summary_new').text(newBuy.toFixed(2));
        $('#summary_return').text(returned.toFixed(2));
        $('#summary_balance').text(balance.toFixed(2));

        if(balance > 0) {
            $('#summary_balance').removeClass('text-danger').addClass('text-success');
            $('#balance_note').text("Customer needs to PAY this amount.");
            $('#payment_section').show();
            $('#refund_section').hide();
            $('#paid_amount').val(balance.toFixed(2));
            $('#refunded_amount').val(0);
        } else if(balance < 0) {
            $('#summary_balance').removeClass('text-success').addClass('text-danger');
            $('#balance_note').text("Shop needs to REFUND this amount.");
            $('#payment_section').hide();
            $('#refund_section').show();
            $('#refunded_amount').val(Math.abs(balance).toFixed(2));
            $('#paid_amount').val(0);
        } else {
            $('#summary_balance').removeClass('text-danger text-success');
            $('#balance_note').text("Even Exchange.");
            $('#payment_section').hide();
            $('#refund_section').hide();
            $('#paid_amount').val(0);
            $('#refunded_amount').val(0);
        }
    }

    // --- 6. SUBMIT AND SHOW MODAL ---
    $('#exchangeForm').on('submit', function(e) {
        e.preventDefault();
        
        let submitBtn = $(this).find('button[type="submit"]');
        submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Processing...');
        
        let formUrl = $(this).attr('action');

        $.ajax({
            url: formUrl,
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                if(res.status) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: res.message,
                        showConfirmButton: false,
                        timer: 1000
                    });

                    // Prepare Print URLs
                    let id = res.exchange_id;
                    let viewUrl = "@if(function_exists('tenant') && tenant('id')){{ route('tenant.exchange.view.modal', [tenant('id'), ':id']) }}@else{{ route('exchange.view.modal', ':id') }}@endif".replace(':id', id);
                    let a4Url = "@if(function_exists('tenant') && tenant('id')){{ route('tenant.exchange.print.a4', [tenant('id'), ':id']) }}@else{{ route('exchange.print.a4', ':id') }}@endif".replace(':id', id);
                    let posUrl = "@if(function_exists('tenant') && tenant('id')){{ route('tenant.exchange.print.pos', [tenant('id'), ':id']) }}@else{{ route('exchange.print.pos', ':id') }}@endif".replace(':id', id);

                    // Set Buttons & Content
                    $('#btnPrintA4').attr('href', a4Url);
                    $('#btnPrintPos').attr('href', posUrl);
                    
                    $('#invoiceModal').modal('show');
                    
                    $.get(viewUrl, function(html) {
                        $('#invoiceModalContent').html(html);
                    }).fail(function() {
                        $('#invoiceModalContent').html('<div class="text-danger text-center">Failed to load invoice.</div>');
                    });

                } else {
                    Swal.fire('Error', res.message, 'error');
                    submitBtn.prop('disabled', false).text('Process Exchange');
                }
            },
            error: function(err) {
                let msg = 'Something went wrong!';
                if(err.responseJSON && err.responseJSON.message) msg = err.responseJSON.message;
                Swal.fire('Error', msg, 'error');
                submitBtn.prop('disabled', false).text('Process Exchange');
            }
        });
    });

});
</script>
@endsection