@extends('admin.master.master')
@section('title', 'Stock Adjustment')
@section('css')
    {{-- Dependencies --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .stock-display { font-size: 0.85rem; }
        .stock-badge { background: #e9ecef; color: #333; padding: 2px 6px; border-radius: 4px; margin-right: 4px; font-weight: 600; }
        .text-unit { color: #2dce89; font-weight: bold; }
        .text-box { color: #5e72e4; font-weight: bold; }
        .text-strip { color: #11cdef; font-weight: bold; }
        .pagination { margin-bottom: 0; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        <h4>Stock Adjustment</h4>
        
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-3">
                    <div style="width: 300px;">
                        <input type="text" id="searchInput" class="form-control" placeholder="Search Product Name/Code...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th width="5%">SL</th>
                                <th width="30%">Product Details</th>
                                <th width="15%">Sell Type</th>
                                <th width="35%">Current Stock Info</th>
                                <th width="15%">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody"></tbody>
                    </table>
                </div>
                
                {{-- Pagination --}}
                <div class="d-flex justify-content-center mt-3">
                    <nav>
                        <ul class="pagination" id="pagination"></ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    {{-- Adjustment Modal --}}
    <div class="modal fade" id="adjustmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Adjust Stock</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="adjustmentForm">
                        @csrf
                        <input type="hidden" name="product_id" id="adj_product_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Product</label>
                            <input type="text" id="adj_product_name" class="form-control" readonly>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date</label>
                                <input type="text" name="date" class="form-control datepicker" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Type</label>
                                <select name="adjustment_type" class="form-select" required>
                                    <option value="addition">Add (+)</option>
                                    <option value="subtraction">Subtract (-)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Quantity (In Units)</label>
                            <input type="number" name="quantity" class="form-control" min="1" required>
                            <small class="text-muted" id="unit_hint">Enter total units (e.g. For 1 Box, check unit/box and enter that amount)</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Note</label>
                            <textarea name="note" class="form-control" rows="2"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">Save Adjustment</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- History Modal --}}
    <div class="modal fade" id="historyModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Adjustment History</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="historyContent">
                    {{-- Loaded via AJAX --}}
                </div>
            </div>
        </div>
    </div>
</main>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    $(".datepicker").flatpickr({ dateFormat: "Y-m-d" });

    let currentPage = 1;
    let searchQuery = '';

    // --- Routes Config ---
    const routes = {
        fetch: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.stock_adjustment.data', tenant('id')) }}@else{{ route('stock_adjustment.data') }}@endif",
        store: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.stock_adjustment.store', tenant('id')) }}@else{{ route('stock_adjustment.store') }}@endif",
        history: id => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.stock_adjustment.history', [tenant('id'), ':id']) }}@else{{ route('stock_adjustment.history', ':id') }}@endif".replace(':id', id),
    };

    // --- Fetch Data ---
    function fetchData() {
        // Loader
        $('#tableBody').html('<tr><td colspan="5" class="text-center py-4"><div class="spinner-border text-primary"></div></td></tr>');

        $.get(routes.fetch, { page: currentPage, search: searchQuery }, function(res) {
            let rows = '';
            if(res.data.length === 0) {
                rows = '<tr><td colspan="5" class="text-center">No products found.</td></tr>';
            } else {
                res.data.forEach((prod, i) => {
                    
                    let stockDisplay = '';
                    let totalUnits = parseFloat(prod.current_stock_units) || 0;
                    
                    const isSingle = prod.sell_type && prod.sell_type.name.toLowerCase().includes('single');

                    if (isSingle) {
                        // --- Single Unit Display ---
                        stockDisplay = `<span class="fw-bold text-unit fs-6">${totalUnits} Units</span>`;
                    } else {
                        // --- Box/Strip Calculation ---
                        let unitsPerStripe = parseFloat(prod.total_unit_per_stripe) || 1;
                        let stripesPerBox = parseFloat(prod.total_stripe_per_box) || 1;
                        let unitsPerBox = unitsPerStripe * stripesPerBox;

                        // Calculation
                        let boxes = Math.floor(totalUnits / unitsPerBox);
                        let remainingAfterBox = totalUnits % unitsPerBox;
                        
                        let stripes = Math.floor(remainingAfterBox / unitsPerStripe);
                        let looseUnits = remainingAfterBox % unitsPerStripe;

                        stockDisplay = `
                            <div class="stock-display">
                                <div class="d-flex flex-wrap gap-2 mb-1">
                                    <span class="stock-badge text-box">Box: ${boxes}</span>
                                    <span class="stock-badge text-strip">Strip: ${stripes}</span>
                                    <span class="stock-badge text-unit">Unit: ${looseUnits}</span>
                                </div>
                                <small class="text-muted d-block border-top pt-1">
                                    Total: <strong>${totalUnits}</strong> Units
                                    <br>
                                    (1 Box = ${stripesPerBox} Strip X ${unitsPerStripe} Unit)
                                </small>
                            </div>
                        `;
                    }

                    rows += `
                        <tr>
                            <td>${(res.current_page - 1) * 10 + i + 1}</td>
                            <td>
                                <span class="fw-bold text-primary">${prod.product_name}</span><br>
                                <small class="text-muted">
                                    ${prod.medicine_group?.name || ''} 
                                    ${prod.brand ? '| ' + prod.brand.name : ''}
                                </small>
                            </td>
                            <td><span class="badge bg-info text-dark">${prod.sell_type?.name || 'N/A'}</span></td>
                            <td>${stockDisplay}</td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button class="btn btn-sm btn-primary btn-adjust" data-id="${prod.id}" data-name="${prod.product_name}" title="Update Stock">
                                        <i class="fas fa-sliders-h"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-secondary btn-history" data-id="${prod.id}" title="View History">
                                        <i class="fas fa-history"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                });
            }
            $('#tableBody').html(rows);

            // --- Pagination Logic (ADDED) ---
            let paginationHtml = '';
            if (res.last_page > 1) {
                // First & Prev
                paginationHtml += `<li class="page-item ${res.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="1">First</a></li>`;
                paginationHtml += `<li class="page-item ${res.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.current_page - 1}">Prev</a></li>`;
                
                // Page Numbers
                const startPage = Math.max(1, res.current_page - 2);
                const endPage = Math.min(res.last_page, res.current_page + 2);
                
                for (let i = startPage; i <= endPage; i++) {
                    paginationHtml += `<li class="page-item ${i === res.current_page ? 'active' : ''}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
                }
                
                // Next & Last
                paginationHtml += `<li class="page-item ${res.current_page === res.last_page ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.current_page + 1}">Next</a></li>`;
                paginationHtml += `<li class="page-item ${res.current_page === res.last_page ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.last_page}">Last</a></li>`;
            }
            $('#pagination').html(paginationHtml);

        });
    }

    fetchData();

    // --- Search ---
    let debounceTimer;
    $('#searchInput').on('keyup', function() {
        clearTimeout(debounceTimer);
        searchQuery = $(this).val();
        debounceTimer = setTimeout(() => {
            currentPage = 1;
            fetchData();
        }, 400);
    });

    // --- Pagination Click Event (ADDED) ---
    $(document).on('click', '.page-link', function (e) {
        e.preventDefault();
        let page = $(this).data('page');
        if(page && page !== currentPage) {
            currentPage = page;
            fetchData();
        }
    });

    // --- Open Adjust Modal ---
    $(document).on('click', '.btn-adjust', function() {
        $('#adj_product_id').val($(this).data('id'));
        $('#adj_product_name').val($(this).data('name'));
        $('#adjustmentForm')[0].reset();
        // Reset to default date
        document.querySelector('#adjustmentForm .datepicker')._flatpickr.setDate("{{ date('Y-m-d') }}");
        $('#adjustmentModal').modal('show');
    });

    // --- Submit Adjustment ---
    $('#adjustmentForm').on('submit', function(e) {
        e.preventDefault();
        $.post(routes.store, $(this).serialize())
            .done(function(res) {
                $('#adjustmentModal').modal('hide');
                Swal.fire('Success', res.message, 'success');
                fetchData(); // Reload table to show new stock
            })
            .fail(function(err) {
                let msg = 'Failed to adjust stock';
                if(err.responseJSON && err.responseJSON.message) msg = err.responseJSON.message;
                Swal.fire('Error', msg, 'error');
            });
    });

    // --- History Modal ---
    $(document).on('click', '.btn-history', function() {
        const id = $(this).data('id');
        $('#historyContent').html('<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>');
        $('#historyModal').modal('show');
        
        $.get(routes.history(id), function(html) {
            $('#historyContent').html(html);
        });
    });
});
</script>
@endsection