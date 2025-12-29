@extends('admin.master.master')
@section('title', 'Edit Purchase')
@section('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <style>
        .form-label { font-weight: 600; font-size: 0.85rem; color: #344767; }
        .form-control, .form-select { font-size: 0.9rem; border-color: #d2d6da; }
        .table th { font-size: 0.8rem; text-transform: uppercase; background: #f8f9fa; color: #344767; }
        .table td { vertical-align: middle; }
        .box-info-badge { font-size: 0.7rem; background: #e9ecef; color: #495057; padding: 2px 5px; border-radius: 4px; display: block; margin-bottom: 2px; }
        .total-section { background: #f8f9fa; padding: 15px; border-radius: 8px; }
        .total-row { display: flex; justify-content: space-between; margin-bottom: 8px; align-items: center; }
        .total-row input { text-align: right; max-width: 150px; }
        .flatpickr-input { background-color: white !important; }

        .purchase-type-group { background: #fff; padding: 10px; border: 1px solid #d2d6da; border-radius: 0.5rem; display: flex; gap: 15px; align-items: center; height: 41px;}
        .form-check-inline { margin-right: 0; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
             <h4>Edit Purchase: {{ $purchase->invoice_no }}</h4>
             {{-- TENANT: Back Button --}}
             <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase.index', tenant('id')) }}@else{{ route('purchase.index') }}@endif" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back to List
            </a>
        </div>
        
        {{-- TENANT: Form Action --}}
        <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase.update', [tenant('id'), $purchase->id]) }}@else{{ route('purchase.update', $purchase->id) }}@endif" method="POST" enctype="multipart/form-data" id="purchaseForm">
            @csrf
            @method('PUT')
            
            <div class="card mb-4 shadow-sm">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Entry Date <span class="text-danger">*</span></label>
                            <input type="text" name="purchase_date" class="form-control datepicker" value="{{ $purchase->purchase_date }}" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Invoice ID <span class="text-danger">*</span></label>
                            <input type="text" name="invoice_no" class="form-control" value="{{ $purchase->invoice_no }}" readonly>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Supplier <span class="text-danger">*</span></label>
                            <select name="supplier_id" id="supplier_id" class="form-select select2" required>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" {{ $purchase->supplier_id == $supplier->id ? 'selected' : '' }}>
                                        {{ $supplier->name }} ({{ $supplier->company_name }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Invoice Image</label>
                            <input type="file" name="invoice_image" class="form-control">
                            @if($purchase->invoice_image)
                                <a href="{{ asset($purchase->invoice_image) }}" target="_blank" class="small text-primary mt-1 d-block">View Current Image</a>
                            @endif
                        </div>
                    </div>

                    <div class="row align-items-end">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Purchase Type</label>
                            <div class="purchase-type-group">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="is_online_purchase" id="offline" value="0" {{ $purchase->is_online_purchase ? '' : 'checked' }}>
                                    <label class="form-check-label" for="offline">Offline (Supplier)</label>
                                </div>
                                <div class="form-check form-check-inline ms-3">
                                    <input class="form-check-input" type="radio" name="is_online_purchase" id="online" value="1" {{ $purchase->is_online_purchase ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold text-primary" for="online">Online (All)</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-8 mb-3">
                            <label class="form-label">Search Product</label>
                            <select id="product_search" class="form-control"></select>
                            <small class="text-danger" id="supplier_error" style="display:none;">Please select a supplier first.</small>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Product Table Section --}}
            <div class="card mb-4 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0" id="purchaseTable">
                            <thead>
                                <tr>
                                    <th width="5%">SL</th>
                                    <th width="20%">Product Name</th>
                                    <th width="15%">Quantity (Box)</th>
                                    <th width="15%">Buying Price (Box)</th>
                                    <th width="10%">Free/Paid</th>
                                    <th width="15%">Expire Date</th>
                                    <th width="15%">Subtotal</th>
                                    <th width="5%">Action</th>
                                </tr>
                            </thead>
                            <tbody id="purchaseTableBody">
                                @foreach($purchase->details as $index => $detail)
                                    @php
                                        // Reverse Calculation logic
                                        $product = $detail->product;
                                        $isSingle = $product->sellType && stripos($product->sellType->name, 'single') !== false;
                                        
                                        if ($isSingle) {
                                            $boxQty = $detail->quantity;
                                            $boxPrice = $detail->unit_price;
                                            $boxInfo = '';
                                        } else {
                                            $unitsPerBox = ($product->total_stripe_per_box ?? 1) * ($product->total_unit_per_stripe ?? 1);
                                            $boxQty = ($unitsPerBox > 0) ? ($detail->quantity / $unitsPerBox) : $detail->quantity;
                                            $boxPrice = $detail->unit_price * $unitsPerBox; 
                                            $boxInfo = ($product->total_stripe_per_box ?? 1) . '(Strip) X ' . ($product->total_unit_per_stripe ?? 1) . '(Unit/Strip)';
                                        }
                                    @endphp

                                    <tr id="row_{{ $detail->product_id }}">
                                        <td>{{ $index + 1 }}</td>
                                        <td>
                                            <span class="fw-bold text-primary">{{ $product->product_name }}</span>
                                            <input type="hidden" name="products[{{ $index + 1 }}][product_id]" value="{{ $detail->product_id }}">
                                        </td>
                                        <td>
                                            @if($boxInfo) <span class="box-info-badge">{{ $boxInfo }}</span> @endif
                                            <input type="number" name="products[{{ $index + 1 }}][quantity]" class="form-control form-control-sm quantity-input" value="{{ $boxQty }}" min="1" required>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" name="products[{{ $index + 1 }}][buying_price]" class="form-control form-control-sm price-input" value="{{ number_format($boxPrice, 2, '.', '') }}" required>
                                        </td>
                                        <td>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input free-radio" type="radio" name="products[{{ $index + 1 }}][is_free]" value="0" {{ !$detail->is_free ? 'checked' : '' }}>
                                                <label class="form-check-label" style="font-size:0.8rem;">Paid</label>
                                            </div>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input free-radio" type="radio" name="products[{{ $index + 1 }}][is_free]" value="1" {{ $detail->is_free ? 'checked' : '' }}>
                                                <label class="form-check-label" style="font-size:0.8rem;">Free</label>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="text" name="products[{{ $index + 1 }}][expiry_date]" class="form-control form-control-sm datepicker-dynamic" value="{{ $detail->expiry_date }}">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" name="products[{{ $index + 1 }}][subtotal]" class="form-control form-control-sm subtotal-input bg-light" readonly value="{{ number_format($detail->sub_total, 2, '.', '') }}">
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-danger btn-sm remove-row"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Footer / Totals Section --}}
            <div class="row justify-content-end">
                <div class="col-md-5">
                    <div class="total-section">
                         <div class="mb-3">
                            <label class="form-label">Note</label>
                            <textarea name="note" class="form-control" rows="2">{{ $purchase->note }}</textarea>
                        </div>

                        <div class="total-row">
                            <label>Subtotal:</label>
                            <input type="number" name="sub_total" id="sub_total" class="form-control bg-white" readonly value="{{ $purchase->sub_total }}">
                        </div>
                        <div class="total-row">
                            <label>Discount:</label>
                            <input type="number" name="discount" id="discount" class="form-control" value="{{ $purchase->discount }}" min="0">
                        </div>
                        <div class="total-row" id="shipping_row" style="display: {{ $purchase->is_online_purchase ? 'flex' : 'none' }};">
                            <label>Shipping Cost:</label>
                            <input type="number" name="shipping_cost" id="shipping_cost" class="form-control" value="{{ $purchase->shipping_cost }}" min="0">
                        </div>
                        <div class="total-row">
                            <label>Grand Total:</label>
                            <input type="number" name="grand_total" id="grand_total" class="form-control bg-light" readonly value="{{ $purchase->grand_total }}" style="font-weight:bold;">
                        </div>
                        <div class="total-row">
                            <label>Paid Amount:</label>
                            <input type="number" name="paid_amount" id="paid_amount" class="form-control" value="{{ $purchase->paid_amount }}" min="0">
                        </div>
                        <div class="total-row">
                            <label>Due Amount:</label>
                            <input type="number" name="due_amount" id="due_amount" class="form-control bg-light" readonly value="{{ $purchase->due_amount }}">
                        </div>
                        <div class="total-row">
                            <label>Payment Type:</label>
                            <select name="payment_type" class="form-select" style="max-width: 150px;">
                                <option value="Cash" {{ $purchase->payment_type == 'Cash' ? 'selected' : '' }}>Cash</option>
                                <option value="Bank" {{ $purchase->payment_type == 'Bank' ? 'selected' : '' }}>Bank</option>
                                <option value="Mobile Banking" {{ $purchase->payment_type == 'Mobile Banking' ? 'selected' : '' }}>Mobile Banking</option>
                            </select>
                        </div>
                    </div>
                    <div class="text-end mt-3">
                         <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase.index', tenant('id')) }}@else{{ route('purchase.index') }}@endif" class="btn btn-secondary btn-lg me-2">Cancel</a>
                        <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save me-1"></i> Update Purchase</button>
                    </div>
                </div>
            </div>

        </form>
    </div>
</main>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
$(document).ready(function() {
    
    // 0. Variables
    let rowCount = {{ count($purchase->details) }};

    // 1. Initialize Datepickers
    $(".datepicker").flatpickr({ dateFormat: "Y-m-d", allowInput: true });
    $(".datepicker-dynamic").flatpickr({ dateFormat: "Y-m-d", allowInput: true });

    // 2. Initialize Supplier
    $('#supplier_id').select2();
    
    // 3. TENANT: Construct Search URL
    var searchUrl = "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.purchase.search-products', tenant('id')) }}@else{{ route('ajax.purchase.search-products') }}@endif";

    // 4. Purchase Type Logic
    function checkSearchAvailability() {
        const isOnline = $('input[name="is_online_purchase"]:checked').val() == '1';
        const hasSupplier = $('#supplier_id').val();

        if (isOnline || hasSupplier) {
            $('#product_search').prop('disabled', false);
            $('#supplier_error').hide();
        } else {
            $('#product_search').prop('disabled', true);
        }
    }

    $('input[name="is_online_purchase"]').on('change', function() {
        checkSearchAvailability();
        if($(this).val() == '1') {
            $('#shipping_row').css('display', 'flex');
        } else {
            $('#shipping_row').hide();
            $('#shipping_cost').val(0);
            calculateTotals();
        }
    });

    $('#supplier_id').on('change', function() {
        checkSearchAvailability();
    });

    checkSearchAvailability();

    // 5. Initialize Product Search
    $('#product_search').select2({
        placeholder: "Search product here...",
        allowClear: true,
        ajax: {
            url: searchUrl, // Using Tenant URL
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    term: params.term,
                    supplier_id: $('#supplier_id').val(),
                    is_online: $('input[name="is_online_purchase"]:checked').val() 
                };
            },
            processResults: function (data) {
                return { results: data };
            },
            cache: true
        }
    });

    // 6. Add Product Row
    $('#product_search').on('select2:select', function (e) {
        var data = e.params.data;
        addProductRow(data);
        $(this).val(null).trigger('change');
    });

    function addProductRow(product) {
        if ($(`input[name*="[product_id]"][value="${product.id}"]`).length > 0) {
            alert("Product already added!");
            return;
        }

        rowCount++;
        
        let infoSpan = '';
        if (product.box_info && product.box_info.trim() !== '') {
            infoSpan = `<span class="box-info-badge">${product.box_info}</span>`;
        }

        let html = `
            <tr id="row_${product.id}">
                <td>${rowCount}</td>
                <td>
                    <span class="fw-bold text-primary">${product.product_name}</span>
                    <input type="hidden" name="products[${rowCount}][product_id]" value="${product.id}">
                </td>
                <td>
                    ${infoSpan}
                    <input type="number" name="products[${rowCount}][quantity]" class="form-control form-control-sm quantity-input" value="1" min="1" required>
                </td>
                <td>
                    <input type="number" step="0.01" name="products[${rowCount}][buying_price]" class="form-control form-control-sm price-input" value="${product.buying_price}" required>
                </td>
                <td>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input free-radio" type="radio" name="products[${rowCount}][is_free]" value="0" checked>
                        <label class="form-check-label" style="font-size:0.8rem;">Paid</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input free-radio" type="radio" name="products[${rowCount}][is_free]" value="1">
                        <label class="form-check-label" style="font-size:0.8rem;">Free</label>
                    </div>
                </td>
                <td>
                    <input type="text" name="products[${rowCount}][expiry_date]" class="form-control form-control-sm datepicker-dynamic">
                </td>
                <td>
                    <input type="number" step="0.01" name="products[${rowCount}][subtotal]" class="form-control form-control-sm subtotal-input bg-light" readonly value="${product.buying_price}">
                </td>
                <td>
                    <button type="button" class="btn btn-danger btn-sm remove-row"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `;
        
        $('#purchaseTableBody').append(html);
        $(".datepicker-dynamic").flatpickr({ dateFormat: "Y-m-d", allowInput: true });
        calculateTotals();
    }

    // 7. Calculations
    $(document).on('input change', '.quantity-input, .price-input, .free-radio', function() {
        let row = $(this).closest('tr');
        let qty = parseFloat(row.find('.quantity-input').val()) || 0;
        let price = parseFloat(row.find('.price-input').val()) || 0;
        let isFree = row.find('input[type="radio"]:checked').val() == '1';

        let subtotal = 0;
        if (!isFree) subtotal = qty * price;

        row.find('.subtotal-input').val(subtotal.toFixed(2));
        calculateTotals();
    });

    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
        calculateTotals();
    });

    function calculateTotals() {
        let subTotal = 0;
        $('.subtotal-input').each(function() {
            subTotal += parseFloat($(this).val()) || 0;
        });

        $('#sub_total').val(subTotal.toFixed(2));
        let discount = parseFloat($('#discount').val()) || 0;
        let shipping = parseFloat($('#shipping_cost').val()) || 0;
        let grandTotal = subTotal - discount + shipping;
        
        $('#grand_total').val(grandTotal.toFixed(2));
        let paid = parseFloat($('#paid_amount').val()) || 0;
        let due = grandTotal - paid;
        
        $('#due_amount').val(due.toFixed(2));
    }

    $('#discount, #shipping_cost, #paid_amount').on('input', function() {
        calculateTotals();
    });
});
</script>
@endsection