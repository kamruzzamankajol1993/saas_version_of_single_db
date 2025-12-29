@extends('admin.master.master')
@section('title', 'Create Purchase Return')
@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase_return.store', tenant('id')) }}@else{{ route('purchase_return.store') }}@endif" method="POST" id="returnForm">
            @csrf
            <input type="hidden" name="supplier_id" id="supplier_id">
            <input type="hidden" name="purchase_id" id="purchase_id">

            {{-- 1. Search Section --}}
            <div class="card mb-4 shadow-sm">
                <div class="card-body">
                    <div class="row align-items-end">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Search Purchase Invoice <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" id="invoice_search" class="form-control" placeholder="Enter Invoice No (e.g. INV-2023...)">
                                <button type="button" id="btnSearch" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Return Date <span class="text-danger">*</span></label>
                            <input type="text" name="return_date" class="form-control datepicker" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-4" id="supplier_info" style="display:none;">
                            <div class="p-2 bg-light border rounded">
                                <small class="text-muted">Supplier:</small><br>
                                <strong id="supplier_name" class="text-dark"></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Items Section --}}
            <div id="items_section" style="display:none;">
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-light-danger">
                        <h6 class="mb-0 text-danger fw-bold">Select Items to Return</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0 align-middle">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Product</th>
                                        <th>Purchased Qty</th>
                                        <th>Unit Price</th>
                                        <th width="15%" class="text-danger">Return Qty (Unit)</th>
                                        <th width="20%">Return Reason</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody id="productTableBody"></tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="5" class="text-end fw-bold">Total Return Amount:</td>
                                        <td class="text-end fw-bold fs-5 text-danger" id="total_return_display">0.00</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- 3. Payment/Refund Section --}}
                <div class="row justify-content-end">
                    <div class="col-md-5">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h6 class="border-bottom pb-2 mb-3 fw-bold">Refund Settlement</h6>
                                
                                <div class="mb-3 row">
                                    <label class="col-sm-5 col-form-label fw-bold">Total Refundable:</label>
                                    <div class="col-sm-7">
                                        <input type="text" class="form-control fw-bold text-danger bg-white" readonly id="total_return_amount" value="0.00">
                                    </div>
                                </div>

                                <div class="mb-3 row">
                                    <label class="col-sm-5 col-form-label">Amount Refunded:</label>
                                    <div class="col-sm-7">
                                        <input type="number" name="refunded_amount" id="refunded_amount" class="form-control" value="0" min="0" step="0.01">
                                        <small class="text-muted">Amount received from supplier now</small>
                                    </div>
                                </div>

                                <div class="mb-3 row">
                                    <label class="col-sm-5 col-form-label">Payment Type:</label>
                                    <div class="col-sm-7">
                                        <select name="payment_type" class="form-select">
                                            <option value="Cash">Cash</option>
                                            <option value="Bank">Bank</option>
                                            <option value="Adjustment">Adjustment (Credit)</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Note</label>
                                    <textarea name="note" class="form-control" rows="2"></textarea>
                                </div>

                                <button type="submit" class="btn btn-danger w-100 fw-bold p-2">
                                    <i class="fas fa-check-circle me-1"></i> Submit Return
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </form>
    </div>
</main>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    $(".datepicker").flatpickr({ dateFormat: "Y-m-d" });

    // --- Search Invoice ---
    $('#btnSearch').click(function() {
        let invoice = $('#invoice_search').val();
        if(!invoice) { Swal.fire('Error', 'Enter Invoice No', 'error'); return; }

        let url = "@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase_return.search', tenant('id')) }}@else{{ route('purchase_return.search') }}@endif";

        $.post(url, { invoice_no: invoice, _token: "{{ csrf_token() }}" }, function(res) {
            if(res.status) {
                $('#items_section').show();
                $('#supplier_info').show();
                
                // Set Header Data
                $('#supplier_name').text(res.data.supplier.name + ' (' + res.data.supplier.company_name + ')');
                $('#supplier_id').val(res.data.supplier_id);
                $('#purchase_id').val(res.data.id);

                // Render Items
                let rows = '';
                res.data.details.forEach((item, index) => {
                    // Logic to handle unit price calculation display if needed
                    let displayQty = item.quantity;
                    let displayPrice = item.unit_price;

                    rows += `<tr>
                        <td>
                            <span class="fw-bold text-dark">${item.product.product_name}</span>
                            <input type="hidden" name="products[${index}][product_id]" value="${item.product_id}">
                        </td>
                        <td>${displayQty}</td>
                        <td>
                            <input type="hidden" name="products[${index}][unit_price]" value="${item.unit_price}">
                            ${parseFloat(item.unit_price).toFixed(2)}
                        </td>
                        <td>
                            <input type="number" name="products[${index}][quantity]" class="form-control return-qty border-danger" min="0" max="${item.quantity}" value="0">
                            <small class="text-muted">Max: ${item.quantity}</small>
                        </td>
                        <td>
                            <input type="text" name="products[${index}][reason]" class="form-control form-control-sm" placeholder="e.g. Damaged">
                        </td>
                        <td class="text-end fw-bold row-total">0.00</td>
                    </tr>`;
                });
                $('#productTableBody').html(rows);
                calculateTotal();

            } else {
                Swal.fire('Not Found', res.message, 'error');
                $('#items_section').hide();
            }
        });
    });

    // --- Calculations ---
    $(document).on('input', '.return-qty', function() {
        let row = $(this).closest('tr');
        let max = parseFloat($(this).attr('max'));
        let qty = parseFloat($(this).val()) || 0;
        let price = parseFloat(row.find('input[name*="[unit_price]"]').val());

        if(qty > max) {
            Swal.fire('Warning', 'Cannot return more than purchased quantity!', 'warning');
            $(this).val(max);
            qty = max;
        }

        let total = qty * price;
        row.find('.row-total').text(total.toFixed(2));
        calculateTotal();
    });

    function calculateTotal() {
        let total = 0;
        $('.row-total').each(function() {
            total += parseFloat($(this).text()) || 0;
        });
        $('#total_return_display').text(total.toFixed(2));
        $('#total_return_amount').val(total.toFixed(2));
    }

    // --- Submit ---
    $('#returnForm').on('submit', function(e) {
        e.preventDefault();
        
        // Basic validation: Check if total return amount > 0
        if(parseFloat($('#total_return_amount').val()) <= 0) {
            Swal.fire('Error', 'Please enter return quantity for at least one item.', 'error');
            return;
        }

        let btn = $(this).find('button[type="submit"]');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Processing...');

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                if(res.status) {
                    Swal.fire('Success', res.message, 'success').then(() => {
                        window.location.href = "@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase_return.index', tenant('id')) }}@else{{ route('purchase_return.index') }}@endif";
                    });
                } else {
                    Swal.fire('Error', res.message, 'error');
                    btn.prop('disabled', false).text('Submit Return');
                }
            },
            error: function(err) {
                Swal.fire('Error', 'Something went wrong!', 'error');
                btn.prop('disabled', false).text('Submit Return');
            }
        });
    });
});
</script>
@endsection