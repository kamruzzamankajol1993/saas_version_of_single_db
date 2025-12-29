@extends('admin.master.master')
@section('title', 'Manage Sorting')
@section('css')
    {{-- Select2 & FontAwesome --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <style>
        /* --- Custom Styles matching Purchase Module --- */
        .header-info { 
            background: #fff; 
            padding: 15px 20px; 
            border-left: 5px solid #5e72e4; 
            border-radius: 8px; 
            margin-bottom: 25px; 
            box-shadow: 0 0 10px rgba(0,0,0,0.05); 
        }
        .info-label { font-size: 0.85rem; color: #8898aa; text-transform: uppercase; letter-spacing: 0.5px; }
        .info-value { font-size: 1.1rem; font-weight: 700; color: #32325d; }
        
        .table th { 
            background: #f6f9fc; 
            font-size: 0.8rem; 
            text-transform: uppercase; 
            color: #8898aa; 
            font-weight: 700; 
            vertical-align: middle;
        }
        .table td { vertical-align: middle; font-size: 0.9rem; }
        
        /* Form & Input Styles */
        .select2-container { width: 100% !important; }
        .select2-container--default .select2-selection--single { height: 40px; border: 1px solid #dee2e6; display: flex; align-items: center; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px; }
        
        .qty-input, .price-input { text-align: center; font-weight: 600; max-width: 100px; margin: 0 auto; }
        .status-select { min-width: 120px; }
        .radio-group { display: flex; gap: 10px; justify-content: center; align-items: center; }
        .radio-group label { margin-bottom: 0; cursor: pointer; font-size: 0.85rem; }

        /* Select2 Dropdown Customization */
        .select2-product-name { font-weight: 600; color: #32325d; margin-left: 5px; }
        .select2-badge { font-size: 0.7rem; padding: 2px 6px; border-radius: 4px; background: #e9ecef; color: #525f7f; font-weight: 600; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        {{-- 1. Header Information --}}
        <div class="header-info d-flex justify-content-between align-items-center">
            <div class="d-flex gap-5">
                <div>
                    <div class="info-label">Supplier</div>
                    <div class="info-value">{{ $supplier->company_name }}</div>
                </div>
                <div>
                    <div class="info-label">Brand</div>
                    <div class="info-value">{{ $brand->brand_name ?? $brand->name }}</div>
                </div>
            </div>
            
            {{-- Back Button --}}
            <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.vendor_sorting.index', tenant('id')) }}@else{{ route('vendor_sorting.index') }}@endif" class="btn btn-outline-secondary btn-sm shadow-none">
                <i class="fas fa-arrow-left me-1"></i> Back to List
            </a>
        </div>

        {{-- 2. Add Products Section --}}
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-header bg-white border-bottom pb-3">
                <h6 class="mb-0 fw-bold text-primary"><i class="fas fa-plus-circle me-2"></i> Add Medicine to List</h6>
            </div>
            <div class="card-body">
                
                {{-- Form Action --}}
                <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.vendor_sorting.store', tenant('id')) }}@else{{ route('vendor_sorting.store') }}@endif" method="POST">
                    @csrf
                    <input type="hidden" name="supplier_id" value="{{ $supplier->id }}">
                    <input type="hidden" name="brand_id" value="{{ $brand->id }}">

                    {{-- Product Search --}}
                    <div class="mb-4">
                        <label class="form-label fw-bold">Select Product to Add</label>
                        <select id="product_search" class="form-control select2">
                            <option></option>
                            @foreach($products as $prod)
                                <option value="{{ $prod->id }}" 
                                    data-name="{{ $prod->product_name }}"
                                    data-type="{{ $prod->productType->name ?? '' }}"
                                    data-group="{{ $prod->medicineGroup->name ?? '' }}"
                                    data-buying-price="{{ $prod->buying_price ?? 0 }}"
                                    data-box-price="{{ $prod->buying_price_per_box ?? 0 }}"
                                    data-sell-type="{{ $prod->sellType->name ?? '' }}">
                                    {{ $prod->product_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Temporary Table --}}
                    <div class="table-responsive border rounded mb-3">
                        <table class="table table-bordered text-center align-middle mb-0">
                            <thead>
                                <tr>
                                    <th width="30%" class="text-start ps-3">Product Name</th>
                                    <th width="10%">Quantity</th>
                                    <th width="15%">Buying Price</th>
                                    <th width="20%">Purchase Type</th>
                                    <th width="20%">Status</th>
                                    <th width="5%">Action</th>
                                </tr>
                            </thead>
                            <tbody id="tempBody">
                                <tr id="emptyRow">
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="fas fa-info-circle me-1"></i> Select a product above to add it here.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- Total & Submit --}}
                    <div class="d-flex justify-content-end align-items-center mt-3">
                        <h5 class="me-4 mb-0 text-muted">Total: <span id="tempTotal" class="text-success fw-bold">0.00</span></h5>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fas fa-save me-1"></i> Save to Sort List
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 3. Sorting List (Pending) --}}
        <div class="card mb-4 shadow-sm border-0 border-top border-4 border-warning">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="mb-0 fw-bold text-warning"><i class="fas fa-list-ul me-2"></i> Sorting List (Pending)</h6>
                <div class="d-flex gap-2">
                    <button class="btn btn-success btn-sm btn-action" data-action="move_to_order" style="display:none;" id="btnMoveOrder">
                        <i class="fas fa-arrow-right me-1"></i> Move to Order
                    </button>
                    <button class="btn btn-danger btn-sm btn-action" data-action="delete_sort" style="display:none;" id="btnDeleteSort">
                        <i class="fas fa-trash me-1"></i> Delete Selected
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0 align-middle">
                        <thead>
                            <tr>
                                <th width="5%" class="text-center"><input type="checkbox" id="checkAllSort" class="form-check-input"></th>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Type</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sortedItems as $item)
                            <tr>
                                <td class="text-center"><input type="checkbox" class="form-check-input checkSort" value="{{ $item->id }}"></td>
                                <td><span class="fw-bold text-dark">{{ $item->product_name }}</span></td>
                                <td>{{ $item->quantity }}</td>
                                <td><span class="badge bg-light text-dark border">{{ ucfirst($item->purchase_type) }}</span></td>
                                <td>{{ number_format($item->buying_price, 2) }}</td>
                                <td>
                                    @php 
                                        $colors = ['normal'=>'success', 'emergency'=>'danger', 'sort'=>'warning', 'customer_need'=>'info'];
                                        $color = $colors[$item->status] ?? 'secondary';
                                    @endphp
                                    <span class="badge bg-{{ $color }}">{{ ucfirst(str_replace('_',' ', $item->status)) }}</span>
                                </td>
                                <td class="text-center">
                                    {{-- Edit Button --}}
                                    @php 
                                        $editRoute = (function_exists('tenant') && tenant('id')) 
                                            ? route('tenant.vendor_sorting.edit', [tenant('id'), $item->id]) 
                                            : route('vendor_sorting.edit', $item->id);
                                    @endphp
                                    <a href="{{ $editRoute }}" class="btn btn-link text-info p-0 me-2" title="Edit">
                                        <i class="fas fa-pencil-alt"></i>
                                    </a>
                                    
                                    {{-- Delete Button --}}
                                    <button class="btn btn-link text-danger p-0 btn-single-delete" data-id="{{ $item->id }}" data-type="sort" title="Delete">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No items in sorting list.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- 4. Order List (Final) --}}
        <div class="card mb-4 shadow-sm border-0 border-top border-4 border-success">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="mb-0 fw-bold text-success"><i class="fas fa-check-circle me-2"></i> Order List (Final)</h6>
                <div class="d-flex gap-2">
                    <button class="btn btn-warning btn-sm btn-action text-white" data-action="move_back" style="display:none;" id="btnMoveBack">
                        <i class="fas fa-arrow-left me-1"></i> Move Back
                    </button>
                    
                    {{-- Copy Button --}}
                    @if($sortingOrderItems->isNotEmpty())
                    <button type="button" class="btn btn-info btn-sm shadow-sm text-white copy-btn" data-target-table="#orderListTable">
                        <i class="fas fa-copy me-1"></i> Copy
                    </button>
                    @endif
                    
                    <button class="btn btn-dark btn-sm shadow-sm">
                        <i class="fas fa-file-pdf me-1"></i> PDF
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    {{-- ID added for Copy functionality --}}
                    <table class="table table-striped mb-0 align-middle" id="orderListTable">
                        <thead>
                            <tr>
                                <th width="5%" class="text-center"><input type="checkbox" id="checkAllOrder" class="form-check-input"></th>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Type</th>
                                <th>Subtotal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $grandTotal = 0; @endphp
                            @forelse($sortingOrderItems as $item)
                            @php 
                                $sub = $item->quantity * $item->buying_price; 
                                $grandTotal += $sub; 
                            @endphp
                            {{-- Data Attributes for Copy Logic --}}
                            <tr data-product-name="{{ $item->product_name }}" data-purchase-type="{{ $item->purchase_type }}">
                                <td class="text-center"><input type="checkbox" class="form-check-input checkOrder" value="{{ $item->id }}"></td>
                                <td><span class="fw-bold text-dark">{{ $item->product_name }}</span></td>
                                <td class="quantity-text">{{ $item->quantity }}</td>
                                <td><span class="badge bg-light text-dark border">{{ ucfirst($item->purchase_type) }}</span></td>
                                <td>{{ number_format($sub, 2) }}</td>
                                <td><span class="badge bg-success">Confirmed</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No items in order list.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-light">
                                <td colspan="4" class="text-end fw-bold">Total Amount:</td>
                                <td colspan="2" class="fw-bold text-success">{{ number_format($grandTotal, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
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
    
    // --- 1. Select2 Formatting & Initialization ---
    function formatProduct(product) {
        if (!product.id) return product.text;
        var $el = $(product.element);
        var $res = $('<span></span>');
        
        if($el.data('type')) {
            $res.append(`<span class="select2-badge">${$el.data('type')}</span>`);
        }
        $res.append(`<span class="select2-product-name">${product.text}</span>`);
        return $res;
    }

    $('#product_search').select2({
        placeholder: "Search and select a product...",
        allowClear: true,
        templateResult: formatProduct,
        templateSelection: formatProduct
    });

    // --- 2. Add Row Logic ---
    $('#product_search').on('select2:select', function(e) {
        var data = e.params.data;
        var $el = $(data.element);
        var id = data.id;
        
        // Prevent Duplicate Entry
        if($('#row_'+id).length > 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Duplicate Item',
                text: 'This product is already in the list.',
                timer: 2000,
                showConfirmButton: false
            });
            $('#product_search').val(null).trigger('change');
            return;
        }

        $('#emptyRow').hide();

        // Get Data
        var name = $el.data('name');
        var unitPrice = parseFloat($el.data('buying-price')) || 0;
        var boxPrice = parseFloat($el.data('box-price')) || 0;
        var typeName = $el.data('type');

        var html = `
            <tr id="row_${id}">
                <td class="text-start ps-3">
                    <span class="fw-bold text-primary">${name}</span>
                    <br><small class="text-muted">${typeName}</small>
                    <input type="hidden" name="products[${id}][product_id]" value="${id}">
                </td>
                <td>
                    <input type="number" name="products[${id}][quantity]" class="form-control form-control-sm qty-input" value="1" min="1" required>
                </td>
                <td>
                    <input type="number" name="products[${id}][buying_price]" class="form-control form-control-sm price-input" value="${unitPrice.toFixed(2)}" step="0.01" readonly>
                    {{-- Hidden fields to store base prices --}}
                    <input type="hidden" class="unit-price-base" value="${unitPrice}">
                    <input type="hidden" class="box-price-base" value="${boxPrice}">
                </td>
                <td>
                    <div class="radio-group">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input type-radio" type="radio" name="products[${id}][purchase_type]" value="piece" checked id="p_${id}">
                            <label class="form-check-label" for="p_${id}">Piece</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input type-radio" type="radio" name="products[${id}][purchase_type]" value="box" id="b_${id}">
                            <label class="form-check-label" for="b_${id}">Box</label>
                        </div>
                    </div>
                </td>
                <td>
                    <select name="products[${id}][status]" class="form-select form-select-sm status-select">
                        <option value="normal">Normal</option>
                        <option value="emergency">Emergency</option>
                        <option value="sort">Sort</option>
                        <option value="customer_need">Customer Need</option>
                    </select>
                </td>
                <td>
                    <button type="button" class="btn btn-link text-danger p-0 remove-row" title="Remove"><i class="fas fa-trash-alt"></i></button>
                </td>
            </tr>
        `;

        $('#tempBody').append(html);
        calculateTempTotal();
        $('#product_search').val(null).trigger('change');
    });

    // --- 3. Dynamic Events (Price Toggle, Remove, Total) ---
    
    // Toggle Price based on Piece/Box
    $(document).on('change', '.type-radio', function() {
        var row = $(this).closest('tr');
        var isBox = $(this).val() === 'box';
        var price = isBox ? parseFloat(row.find('.box-price-base').val()) : parseFloat(row.find('.unit-price-base').val());
        row.find('.price-input').val(price.toFixed(2));
        calculateTempTotal();
    });

    // Remove Row
    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
        if($('#tempBody tr').length === 1) $('#emptyRow').show();
        calculateTempTotal();
    });

    // Qty Change Recalculate
    $(document).on('input', '.qty-input', function() {
        calculateTempTotal();
    });

    // Calculate Total Function
    function calculateTempTotal() {
        var total = 0;
        $('#tempBody tr:not(#emptyRow)').each(function() {
            var qty = parseFloat($(this).find('.qty-input').val()) || 0;
            var price = parseFloat($(this).find('.price-input').val()) || 0;
            total += qty * price;
        });
        $('#tempTotal').text(total.toFixed(2));
    }

    // --- 4. AJAX Bulk Actions Configuration ---
    const routes = {
        move_to_order: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.vendor_sorting.move_to_order', tenant('id')) }}@else{{ route('vendor_sorting.move_to_order') }}@endif",
        move_back: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.vendor_sorting.move_back', tenant('id')) }}@else{{ route('vendor_sorting.move_back') }}@endif",
        delete_items: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.vendor_sorting.delete_items', tenant('id')) }}@else{{ route('vendor_sorting.delete_items') }}@endif",
        csrf: "{{ csrf_token() }}"
    };

    // --- 5. Bulk Action Helper ---
    function performAction(ids, url, type = null) {
        if(ids.length === 0) return;
        
        Swal.fire({
            title: 'Are you sure?',
            text: "This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, proceed!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    method: 'POST',
                    data: { _token: routes.csrf, ids: ids, type: type },
                    success: function(res) {
                        Swal.fire('Success', res.success, 'success').then(() => location.reload());
                    },
                    error: function() {
                        Swal.fire('Error', 'Something went wrong.', 'error');
                    }
                });
            }
        });
    }

    // --- 6. Event Listeners for Bulk Actions ---

    // Sort List Checkboxes
    $('#checkAllSort').click(function() {
        $('.checkSort').prop('checked', this.checked);
        toggleSortBtns();
    });
    $('.checkSort').change(function() { toggleSortBtns(); });

    function toggleSortBtns() { 
        var len = $('.checkSort:checked').length;
        if(len > 0) {
            $('#btnMoveOrder, #btnDeleteSort').fadeIn(200);
        } else {
            $('#btnMoveOrder, #btnDeleteSort').fadeOut(200);
        }
    }

    // Order List Checkboxes
    $('#checkAllOrder').click(function() {
        $('.checkOrder').prop('checked', this.checked);
        toggleOrderBtns();
    });
    $('.checkOrder').change(function() { toggleOrderBtns(); });

    function toggleOrderBtns() {
        var len = $('.checkOrder:checked').length;
        if(len > 0) {
            $('#btnMoveBack').fadeIn(200);
        } else {
            $('#btnMoveBack').fadeOut(200);
        }
    }

    // Action Buttons Click Handler
    $('.btn-action').click(function() {
        var action = $(this).data('action');
        var ids = [];
        
        if (action === 'move_to_order' || action === 'delete_sort') {
            $('.checkSort:checked').each(function() { ids.push($(this).val()); });
            
            if (action === 'move_to_order') performAction(ids, routes.move_to_order);
            else performAction(ids, routes.delete_items, 'sort');
        } 
        else if (action === 'move_back') {
            $('.checkOrder:checked').each(function() { ids.push($(this).val()); });
            performAction(ids, routes.move_back);
        }
    });

    // Single Delete Handler
    $('.btn-single-delete').click(function() {
        var id = $(this).data('id');
        var type = $(this).data('type');
        performAction([id], routes.delete_items, type);
    });

    // --- 7. COPY BUTTON LOGIC ---
    $('.copy-btn').on('click', function() {
        const button = $(this);
        const targetTableId = button.data('target-table');
        const tableBody = $(targetTableId).find('tbody');
        let copyString = '';

        tableBody.find('tr').each(function() {
            const row = $(this);
            if (row.find('td').length > 1) { 
                // Data attributes from TR
                const productName = row.data('product-name');
                const purchaseTypeRaw = row.data('purchase-type');
                
                // Get quantity text
                const quantity = row.find('.quantity-text').text().trim();
                
                // Formatting
                const purchaseTypeFormatted = (purchaseTypeRaw === 'piece') ? 'pcs' : 'Box';
                
                // Final String Format: "Product Name - 5 pcs"
                if(productName && quantity) {
                    copyString += `${productName} - ${quantity} ${purchaseTypeFormatted}\n`;
                }
            }
        });

        if (copyString) {
            navigator.clipboard.writeText(copyString).then(() => {
                const originalHtml = button.html();
                button.removeClass('btn-info').addClass('btn-success').html('<i class="fas fa-check me-1"></i> Copied!');
                setTimeout(() => {
                    button.removeClass('btn-success').addClass('btn-info').html(originalHtml);
                }, 2000);
            }, () => {
                Swal.fire('Failed', 'Could not copy text.', 'error');
            });
        } else {
            Swal.fire('Empty List', 'There is nothing to copy.', 'info');
        }
    });

});
</script>
@endsection