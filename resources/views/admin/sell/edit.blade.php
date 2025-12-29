@extends('admin.master.master')
@section('title', 'Edit Sale')
@section('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <style>
        .bg-light-blue { background-color: #f3f6f9; }
        .table th { background-color: #e9ecef; font-weight: 600; text-transform: uppercase; font-size: 0.85rem; vertical-align: middle;}
        .total-section { background-color: #fff; padding: 20px; border-radius: 8px; border: 1px solid #dee2e6; }
        .select2-container { width: 100% !important; }
        .select2-selection__rendered { line-height: 36px !important; }
        .select2-container .select2-selection--single { height: 38px !important; border: 1px solid #ced4da; }
        .select2-selection__arrow { height: 36px !important; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.sell.update', [tenant('id'), $sell->id]) }}@else{{ route('sell.update', $sell->id) }}@endif" method="POST" id="sellForm">
            @csrf
            @method('PUT')
            
            {{-- Top Section --}}
            <div class="card mb-4 shadow-sm">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold text-danger">Entry Date *</label>
                            <input type="text" name="sell_date" class="form-control bg-light-blue datepicker" value="{{ $sell->sell_date }}" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold text-danger">Invoice Number *</label>
                            <input type="text" name="invoice_no" class="form-control bg-light-blue" value="{{ $sell->invoice_no }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold text-danger">Customer *</label>
                            <div class="d-flex">
                                <select name="customer_id" id="customer_id" class="form-select select2" required>
                                    {{-- CHECK IF CURRENT CUSTOMER IS WALK-IN --}}
                                    <option value="walk-in-customer" {{ ($sell->customer && $sell->customer->phone == '0000000000') ? 'selected' : '' }}>Walk-in Customer</option>
                                    
                                    {{-- OTHER CUSTOMERS --}}
                                    @foreach($customers as $cus)
                                        <option value="{{ $cus->id }}" {{ $sell->customer_id == $cus->id ? 'selected' : '' }}>
                                            {{ $cus->name }} ({{ $cus->phone }})
                                        </option>
                                    @endforeach
                                </select>
                                {{-- Trigger Modal Button --}}
                                <button type="button" class="btn btn-primary ms-2" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Product Search Section --}}
            <div class="card mb-4 shadow-sm">
                <div class="card-body">
                    <label class="form-label fw-bold text-danger">Search Product *</label>
                    <select id="product_search" class="form-control"></select>
                </div>
            </div>

            {{-- Product Table Section --}}
            <div class="card mb-4 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead>
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="40%">Medicine Name</th>
                                    <th width="15%">Sell Type</th>
                                    <th width="15%">Price</th>
                                    <th width="10%">Quantity</th>
                                    <th width="10%">Total Price</th>
                                    <th width="5%">Action</th>
                                </tr>
                            </thead>
                            <tbody id="productTableBody">
                                @foreach($sell->details as $index => $item)
                                @php
                                    $product = $item->product;
                                    $sellTypeName = $product->sellType ? $product->sellType->name : '';
                                    
                                    // Prices using correct column names
                                    $priceUnit = $product->per_unit_selling_price ?? 0;
                                    $priceStripe = $product->selling_price_per_stripe ?? 0;
                                    $priceBox = $product->selling_price_per_box ?? 0;
                                    
                                    $rowId = $index + 1000;

                                    // Format Name: Type - Name - Group
                                    $pParts = array_filter([
                                        $product->productType->name ?? null,
                                        $product->product_name,
                                        $product->medicineGroup->name ?? null
                                    ]);
                                    $displayName = implode(' - ', $pParts);
                                @endphp
                                <tr id="row_{{ $rowId }}">
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <span class="fw-bold text-primary">{{ $displayName }}</span>
                                        <input type="hidden" name="products[{{ $rowId }}][product_id]" value="{{ $product->id }}">
                                    </td>
                                    <td>
                                        @if($sellTypeName == 'Single Unit')
                                            <input type="text" class="form-control bg-light" readonly value="Single Unit">
                                            <input type="hidden" name="products[{{ $rowId }}][sell_type]" value="unit">
                                        @else
                                            <select class="form-select sell-type-select" name="products[{{ $rowId }}][sell_type]" 
                                                data-price-unit="{{ $priceUnit }}" 
                                                data-price-stripe="{{ $priceStripe }}" 
                                                data-price-box="{{ $priceBox }}">
                                                
                                                @if($sellTypeName != 'Full Stripe')
                                                    <option value="unit" {{ $item->sell_type == 'unit' ? 'selected' : '' }}>Per Unit</option>
                                                @endif
                                                <option value="stripe" {{ $item->sell_type == 'stripe' ? 'selected' : '' }}>Full Stripe</option>
                                                <option value="box" {{ $item->sell_type == 'box' ? 'selected' : '' }}>Full Box</option>
                                            </select>
                                        @endif
                                    </td>
                                    <td>
                                        <input type="number" name="products[{{ $rowId }}][price]" class="form-control price-input bg-light" readonly value="{{ $item->price }}" step="0.01">
                                    </td>
                                    <td>
                                        <input type="number" name="products[{{ $rowId }}][quantity]" class="form-control qty-input text-center" value="{{ $item->quantity }}" min="1">
                                    </td>
                                    <td>
                                        <input type="number" name="products[{{ $rowId }}][sub_total]" class="form-control total-input bg-light" readonly value="{{ $item->total_price }}" step="0.01">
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

            {{-- Calculation Section --}}
            <div class="row justify-content-end">
                <div class="col-md-5">
                    <div class="total-section shadow-sm">
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span class="fw-bold">Sub-Total:</span>
                            <span id="display_sub_total" class="fw-bold">{{ $sell->sub_total }}</span>
                            <input type="hidden" name="sub_total" id="sub_total" value="{{ $sell->sub_total }}">
                        </div>

                        <div class="row mb-2 align-items-center">
                            <div class="col-4 fw-bold">Discount Type:</div>
                            <div class="col-8 text-end">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input discount-type" type="radio" name="discount_type" value="fixed" {{ $sell->discount_type == 'fixed' ? 'checked' : '' }}>
                                    <label class="form-check-label">Fixed</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input discount-type" type="radio" name="discount_type" value="percent" {{ $sell->discount_type == 'percent' ? 'checked' : '' }}>
                                    <label class="form-check-label">Percent</label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold">Discount:</span>
                            <input type="number" name="discount" id="discount" class="form-control w-50 text-end" value="{{ $sell->discount }}" min="0">
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold">Payment Type:</span>
                            <select name="payment_type" class="form-select w-50">
                                <option value="Cash" {{ $sell->payment_type == 'Cash' ? 'selected' : '' }}>Cash</option>
                                <option value="Bkash" {{ $sell->payment_type == 'Bkash' ? 'selected' : '' }}>Bkash</option>
                                <option value="Card" {{ $sell->payment_type == 'Card' ? 'selected' : '' }}>Card</option>
                            </select>
                        </div>

                        <div class="d-flex justify-content-between mb-3 bg-light p-2 rounded">
                            <span class="fw-bold">Total Payable:</span>
                            <input type="number" name="grand_total" id="grand_total" class="form-control w-50 text-end bg-white fw-bold border-0" readonly value="{{ $sell->grand_total }}">
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span class="fw-bold">Paid Amount:</span>
                            <input type="number" name="paid_amount" id="paid_amount" class="form-control w-50 text-end" value="{{ $sell->paid_amount }}">
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span class="fw-bold">Due Amount:</span>
                            <input type="number" name="due_amount" id="due_amount" class="form-control w-50 text-end bg-light fw-bold text-danger" readonly value="{{ $sell->due_amount }}">
                        </div>

                        <button type="submit" class="btn btn-warning w-100 fw-bold text-white mt-2">
                            <i class="fas fa-edit me-1"></i> Update Sale
                        </button>
                    </div>
                </div>
            </div>

        </form>
    </div>

    {{-- ADD CUSTOMER MODAL --}}
    <div class="modal fade" id="addCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title">Add New Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addCustomerForm">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-bold">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Enter full name" required>
                            <span class="text-danger small error-text name_error"></span>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Phone <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control" placeholder="Enter phone number" required>
                            <span class="text-danger small error-text phone_error"></span>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Address <span class="text-danger">*</span></label>
                            <textarea name="address" class="form-control" rows="2" placeholder="Enter address" required></textarea>
                            <span class="text-danger small error-text address_error"></span>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Save Customer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</main>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    $('.select2').select2();
    $(".datepicker").flatpickr({ dateFormat: "Y-m-d" });

    // --- CUSTOMER AJAX ADD LOGIC ---
    $('#addCustomerForm').on('submit', function(e) {
        e.preventDefault();
        
        $('.error-text').text('');
        let submitBtn = $(this).find('button[type="submit"]');
        submitBtn.prop('disabled', true).text('Saving...');

        // Route URL (Tenant Aware)
        let url = "@if(function_exists('tenant') && tenant('id')){{ route('tenant.customer.ajax.store', tenant('id')) }}@else{{ route('customer.ajax.store') }}@endif";

        $.ajax({
            url: url,
            method: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                if (res.success) {
                    $('#addCustomerModal').modal('hide');
                    $('#addCustomerForm')[0].reset();
                    
                    let newOption = new Option(res.customer.name + ' (' + res.customer.phone + ')', res.customer.id, true, true);
                    $('#customer_id').append(newOption).trigger('change');
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
                submitBtn.prop('disabled', false).text('Save Customer');
            },
            error: function(err) {
                submitBtn.prop('disabled', false).text('Save Customer');
                if (err.status === 422) {
                    $.each(err.responseJSON.errors, function(key, val) {
                        $('.' + key + '_error').text(val[0]);
                    });
                } else {
                    Swal.fire('Error', 'Something went wrong!', 'error');
                }
            }
        });
    });

    // 1. AJAX Product Search
    $('#product_search').select2({
        placeholder: "Search Product...",
        allowClear: true,
        ajax: {
            url: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.sell.searchProducts', tenant('id')) }}@else{{ route('sell.searchProducts') }}@endif",
            dataType: 'json',
            delay: 250,
            data: function (params) { return { term: params.term }; },
            processResults: function (data) { return { results: data }; },
            cache: true
        }
    });

    let rowCount = 2000; 

    // 2. Add New Row
    $('#product_search').on('select2:select', function (e) {
        let data = e.params.data;
        addProductRow(data);
        $('#product_search').val(null).trigger('change');
    });

    function addProductRow(product) {
        rowCount++;
        
        let sellTypeHtml = '';
        let initialPrice = 0;
        let typeName = product.sell_type_name; 

        // Options
        let optionUnit = `<option value="unit">Per Unit</option>`;
        let optionStripe = `<option value="stripe">Full Stripe</option>`;
        let optionBox = `<option value="box">Full Box</option>`;

        if(typeName === 'Single Unit') {
            sellTypeHtml = `<input type="text" class="form-control bg-light" readonly value="Single Unit">
                            <input type="hidden" name="products[${rowCount}][sell_type]" value="unit">`;
            initialPrice = parseFloat(product.price_unit) || 0;
        } 
        else {
            sellTypeHtml = `<select class="form-select sell-type-select" name="products[${rowCount}][sell_type]" 
                                data-price-unit="${product.price_unit}" 
                                data-price-stripe="${product.price_stripe}" 
                                data-price-box="${product.price_box}">`;
            
            if(typeName === 'Full Stripe') {
                sellTypeHtml += optionStripe + optionBox;
                initialPrice = parseFloat(product.price_stripe) || 0;
            } else {
                sellTypeHtml += optionUnit + optionStripe + optionBox;
                initialPrice = parseFloat(product.price_unit) || 0; 
            }
            sellTypeHtml += `</select>`;
        }

        let html = `
            <tr id="row_${rowCount}">
                <td>new</td>
                <td>
                    <span class="fw-bold text-primary">${product.text}</span>
                    <input type="hidden" name="products[${rowCount}][product_id]" value="${product.id}">
                </td>
                <td>${sellTypeHtml}</td>
                <td>
                    <input type="number" name="products[${rowCount}][price]" class="form-control price-input bg-light" readonly value="${initialPrice}" step="0.01">
                </td>
                <td>
                    <input type="number" name="products[${rowCount}][quantity]" class="form-control qty-input text-center" value="1" min="1">
                </td>
                <td>
                    <input type="number" name="products[${rowCount}][sub_total]" class="form-control total-input bg-light" readonly value="${initialPrice}" step="0.01">
                </td>
                <td>
                    <button type="button" class="btn btn-danger btn-sm remove-row"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `;

        $('#productTableBody').append(html);
        calculateGrandTotal();
    }

    // 3. Sell Type Change Event
    $(document).on('change', '.sell-type-select', function() {
        let row = $(this).closest('tr');
        let selectedType = $(this).val(); 
        
        let priceUnit = parseFloat($(this).data('price-unit')) || 0;
        let priceStripe = parseFloat($(this).data('price-stripe')) || 0;
        let priceBox = parseFloat($(this).data('price-box')) || 0;

        let newPrice = 0;
        if(selectedType === 'unit') newPrice = priceUnit;
        else if(selectedType === 'stripe') newPrice = priceStripe;
        else if(selectedType === 'box') newPrice = priceBox;

        row.find('.price-input').val(newPrice);
        updateRowTotal(row);
    });

    $(document).on('input', '.qty-input', function() {
        updateRowTotal($(this).closest('tr'));
    });

    function updateRowTotal(row) {
        let price = parseFloat(row.find('.price-input').val()) || 0;
        let qty = parseFloat(row.find('.qty-input').val()) || 0;
        let total = price * qty;
        row.find('.total-input').val(total.toFixed(2));
        calculateGrandTotal();
    }

    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
        calculateGrandTotal();
    });

    // 4. Calculations
    function calculateGrandTotal() {
        let subTotal = 0;
        $('.total-input').each(function() {
            subTotal += parseFloat($(this).val()) || 0;
        });

        $('#display_sub_total').text(subTotal.toFixed(2));
        $('#sub_total').val(subTotal);

        let discountVal = parseFloat($('#discount').val()) || 0;
        let discountType = $('input[name="discount_type"]:checked').val();
        let discountAmount = 0;

        if(discountType === 'percent') {
            discountAmount = (subTotal * discountVal) / 100;
        } else {
            discountAmount = discountVal;
        }

        let payable = subTotal - discountAmount;
        if(payable < 0) payable = 0;

        $('#grand_total').val(payable.toFixed(2));
        calculateDue();
    }

    function calculateDue() {
        let payable = parseFloat($('#grand_total').val()) || 0;
        let paid = parseFloat($('#paid_amount').val()) || 0;
        let due = payable - paid;
        $('#due_amount').val(due.toFixed(2));
    }

    // 5. Footer Events
    $('#discount, input[name="discount_type"]').on('input change', function() {
        calculateGrandTotal();
    });

    $('#paid_amount').on('input', function() {
        calculateDue();
    });

});
</script>
@endsection