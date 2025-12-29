@extends('admin.master.master')

@section('title')
Sell List | {{ $ins_name ?? '' }}
@endsection

@section('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
    /* Custom Table Styling */
    .table th {
        background-color: #f8f9fa;
        color: #344767;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.85rem;
        vertical-align: middle;
    }
    .table td {
        vertical-align: middle;
        font-size: 0.9rem;
    }
    
    /* Badge Styling */
    .badge-status { 
        padding: 6px 10px; 
        border-radius: 4px; 
        font-weight: 600; 
        font-size: 11px; 
    }
    .badge-paid { background: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; }
    .badge-due { background: #f8d7da; color: #842029; border: 1px solid #f5c2c7; }

    /* Pagination */
    .pagination-wrapper {
        display: flex;
        justify-content: center;
        margin-top: 20px;
    }
    
    /* Action Buttons */
    .action-btn { margin: 0 2px; }

    /* Bulk Action Bar */
    #bulkActionContainer {
        min-height: 38px;
    }
</style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        {{-- Header Section --}}
        <div class="content-header mb-4">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="page-title mb-0">Sell / Invoice List</h4>
                
                @if(Auth::user()->can('sellAdd')) 
                    {{-- Tenant Aware Route for Create --}}
                    <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.sell.create', tenant('id')) }}@else{{ route('sell.create') }}@endif" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i> New Sale
                    </a>
                @endif
            </div>
        </div>

        {{-- Main Card --}}
        <div class="card shadow-sm">
            <div class="card-body">
                
                {{-- Filters & Search --}}
                <div class="row g-3 mb-3">
                    {{-- Bulk Action --}}
                    <div class="col-md-3 d-flex align-items-end">
                        <div id="bulkActionContainer" style="display:none;">
                            <button class="btn btn-danger btn-sm" id="btnBulkDelete">
                                <i class="fas fa-trash-alt me-1"></i> Delete Selected (<span id="selectedCount">0</span>)
                            </button>
                        </div>
                    </div>

                    {{-- Date Filters --}}
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted">From Date</label>
                        <input type="text" id="startDate" class="form-control datepicker" placeholder="Start Date">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted">To Date</label>
                        <input type="text" id="endDate" class="form-control datepicker" placeholder="End Date">
                    </div>

                    {{-- Search --}}
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted">Search</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" id="searchInput" class="form-control" placeholder="Invoice, Customer...">
                        </div>
                    </div>
                </div>

                {{-- AJAX Table --}}
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th width="3%" class="text-center">
                                    <input type="checkbox" id="checkAll" class="form-check-input">
                                </th>
                                <th width="5%">Sl</th>
                                <th>Date</th>
                                <th>Invoice No</th>
                                <th>Customer Info</th>
                                <th class="text-end">Grand Total</th>
                                <th class="text-end">Paid</th>
                                <th class="text-end">Due</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" width="20%">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            {{-- Data will be loaded here via AJAX --}}
                        </tbody>
                    </table>
                </div>
                
                {{-- Pagination --}}
                <div class="pagination-wrapper">
                    <nav aria-label="Page navigation">
                        <ul class="pagination" id="pagination"></ul>
                    </nav>
                </div>

            </div>
        </div>
    </div>

    {{-- View Invoice Modal --}}
    <div class="modal fade" id="invoiceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title">Invoice Preview</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="invoiceModalContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2">Loading Invoice...</p>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    {{-- Print Buttons --}}
                    <div class="btn-group">
                        <a href="#" id="btnPrintA4" target="_blank" class="btn btn-outline-dark btn-sm">
                            <i class="fas fa-print me-1"></i> A4
                        </a>
                        <a href="#" id="btnPrintA5" target="_blank" class="btn btn-outline-dark btn-sm">
                            <i class="fas fa-print me-1"></i> A5
                        </a>
                        <a href="#" id="btnPrintPos" target="_blank" class="btn btn-outline-dark btn-sm">
                            <i class="fas fa-receipt me-1"></i> POS
                        </a>
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

</main>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
$(document).ready(function() {
    
    // --- Initialization ---
    let currentPage = 1;
    let searchQuery = '';
    let startDate = '';
    let endDate = '';
    
    $(".datepicker").flatpickr({ dateFormat: "Y-m-d" });

    // --- Dynamic Routes ---
    const routes = {
        fetch: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.sell.data', tenant('id')) }}@else{{ route('sell.data') }}@endif",
        
        bulkDelete: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.sell.bulk_delete', tenant('id')) }}@else{{ route('sell.bulk_delete') }}@endif",
        
        edit: id => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.sell.edit', [tenant('id'), ':id']) }}@else{{ route('sell.edit', ':id') }}@endif".replace(':id', id),
        
        show: id => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.sell.show', [tenant('id'), ':id']) }}@else{{ route('sell.show', ':id') }}@endif".replace(':id', id),
        
        pdf: (id, format) => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.sell.pdf', [tenant('id'), ':id', ':format']) }}@else{{ route('sell.pdf', [':id', ':format']) }}@endif".replace(':id', id).replace(':format', format),
        
        viewModal: id => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.sell.view.modal', [tenant('id'), ':id']) }}@else{{ route('sell.view.modal', ':id') }}@endif".replace(':id', id),
        
        delete: id => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.sell.destroy', [tenant('id'), ':id']) }}@else{{ route('sell.destroy', ':id') }}@endif".replace(':id', id),
    };

    // --- 1. Fetch Data Function ---
    function fetchData() {
        $('#tableBody').html('<tr><td colspan="10" class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></td></tr>');
        
        // Reset check all
        $('#checkAll').prop('checked', false);
        $('#bulkActionContainer').hide();

        $.ajax({
            url: routes.fetch,
            type: "GET",
            data: {
                page: currentPage,
                search: searchQuery,
                start_date: startDate,
                end_date: endDate
            },
            success: function(res) {
                renderTable(res.data, res.current_page);
                renderPagination(res);
            },
            error: function(err) {
                $('#tableBody').html('<tr><td colspan="10" class="text-center text-danger">Failed to load data.</td></tr>');
            }
        });
    }

    // --- 2. Render Table Rows ---
    function renderTable(data, page) {
        let html = '';
        if (data.length === 0) {
            html = '<tr><td colspan="10" class="text-center text-muted py-4">No records found.</td></tr>';
        } else {
            $.each(data, function(index, item) {
                let sl = (page - 1) * 10 + index + 1;
                
                // Status Logic
                let dueAmount = parseFloat(item.due_amount);
                let statusBadge = dueAmount > 0 
                    ? `<span class="badge-status badge-due">Due: ${dueAmount}</span>` 
                    : `<span class="badge-status badge-paid">Paid</span>`;

                // Customer Info Logic (Condition for Walk-in)
                let customerName = 'Walk-in Customer';
                let customerPhone = '';
                
                if (item.customer) {
                    customerName = item.customer.name;
                    customerPhone = `<br><small class="text-muted"><i class="fas fa-phone-alt"></i> ${item.customer.phone}</small>`;
                }

                // Action Buttons
                let actions = `
                    <div class="d-flex justify-content-center">
                        <button class="btn btn-sm btn-info action-btn view-modal-btn" data-id="${item.id}" title="Quick View"><i class="fas fa-eye"></i></button>
                        <a href="${routes.show(item.id)}" class="btn btn-sm btn-primary action-btn" title="Details & Pay"><i class="fas fa-file-invoice-dollar"></i></a>
                        <a href="${routes.edit(item.id)}" class="btn btn-sm btn-warning action-btn" title="Edit"><i class="fas fa-edit"></i></a>
                        <button class="btn btn-sm btn-danger action-btn delete-btn" data-id="${item.id}" title="Delete"><i class="fas fa-trash-alt"></i></button>
                    </div>
                `;

                html += `
                    <tr>
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input row-checkbox" value="${item.id}">
                        </td>
                        <td class="text-center">${sl}</td>
                        <td>${item.sell_date}</td>
                        <td class="fw-bold text-primary">${item.invoice_no}</td>
                        <td>
                            <span class="fw-bold text-dark">${customerName}</span>
                            ${customerPhone}
                        </td>
                        <td class="text-end fw-bold">${parseFloat(item.grand_total).toFixed(2)}</td>
                        <td class="text-end text-success">${parseFloat(item.paid_amount).toFixed(2)}</td>
                        <td class="text-end text-danger fw-bold">${parseFloat(item.due_amount).toFixed(2)}</td>
                        <td class="text-center">${statusBadge}</td>
                        <td>${actions}</td>
                    </tr>
                `;
            });
        }
        $('#tableBody').html(html);
    }

    // --- 3. Render Pagination ---
    function renderPagination(res) {
        let html = '';
        if (res.last_page > 1) {
            html += `<li class="page-item ${res.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="1">First</a></li>`;
            html += `<li class="page-item ${res.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.current_page - 1}">Prev</a></li>`;
            let startPage = Math.max(1, res.current_page - 2);
            let endPage = Math.min(res.last_page, res.current_page + 2);
            for (let i = startPage; i <= endPage; i++) {
                let active = (i === res.current_page) ? 'active' : '';
                html += `<li class="page-item ${active}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
            }
            html += `<li class="page-item ${res.current_page === res.last_page ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.current_page + 1}">Next</a></li>`;
            html += `<li class="page-item ${res.current_page === res.last_page ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.last_page}">Last</a></li>`;
        }
        $('#pagination').html(html);
    }

    // --- 4. Event Listeners ---

    fetchData(); // Initial Load

    // Search & Filter
    let debounceTimer;
    $('#searchInput, #startDate, #endDate').on('input change', function() {
        clearTimeout(debounceTimer);
        searchQuery = $('#searchInput').val();
        startDate = $('#startDate').val();
        endDate = $('#endDate').val();
        
        debounceTimer = setTimeout(function() {
            currentPage = 1;
            fetchData();
        }, 400);
    });

    $(document).on('click', '.page-link', function(e) {
        e.preventDefault();
        let page = $(this).data('page');
        if (page && page !== currentPage) {
            currentPage = page;
            fetchData();
        }
    });

    // --- 5. Bulk Selection Logic ---
    $('#checkAll').on('click', function() {
        $('.row-checkbox').prop('checked', this.checked);
        toggleBulkAction();
    });

    $(document).on('click', '.row-checkbox', function() {
        if ($('.row-checkbox:checked').length === $('.row-checkbox').length) {
            $('#checkAll').prop('checked', true);
        } else {
            $('#checkAll').prop('checked', false);
        }
        toggleBulkAction();
    });

    function toggleBulkAction() {
        let count = $('.row-checkbox:checked').length;
        $('#selectedCount').text(count);
        if (count > 0) {
            $('#bulkActionContainer').show();
        } else {
            $('#bulkActionContainer').hide();
        }
    }

    // --- 6. Bulk Delete Action ---
    $('#btnBulkDelete').on('click', function() {
        let selectedIds = [];
        $('.row-checkbox:checked').each(function() {
            selectedIds.push($(this).val());
        });

        if (selectedIds.length === 0) return;

        Swal.fire({
            title: 'Are you sure?',
            text: `You are about to delete ${selectedIds.length} invoices. This cannot be undone!`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, delete all!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: routes.bulkDelete,
                    type: 'POST',
                    data: { 
                        _token: '{{ csrf_token() }}',
                        ids: selectedIds 
                    },
                    success: function(res) {
                        Swal.fire('Deleted!', res.success, 'success');
                        fetchData();
                    },
                    error: function(err) {
                        Swal.fire('Error', 'Failed to delete selected items.', 'error');
                    }
                });
            }
        });
    });

    // View Modal (Existing)
    $(document).on('click', '.view-modal-btn', function() {
        let id = $(this).data('id');
        $('#invoiceModalContent').html('<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>');
        
        // Dynamic Print Links
        $('#btnPrintA4').attr('href', routes.pdf(id, 'a4'));
        $('#btnPrintA5').attr('href', routes.pdf(id, 'a5'));
        $('#btnPrintPos').attr('href', routes.pdf(id, 'pos'));

        $('#invoiceModal').modal('show');
        $.get(routes.viewModal(id), function(html) {
            $('#invoiceModalContent').html(html);
        }).fail(function() {
            $('#invoiceModalContent').html('<div class="text-center text-danger">Failed to load.</div>');
        });
    });

    // Single Delete (Existing)
    $(document).on('click', '.delete-btn', function() {
        let id = $(this).data('id');
        Swal.fire({
            title: 'Are you sure?',
            text: "This will delete the invoice and revert stock!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: routes.delete(id),
                    type: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(res) {
                        Swal.fire('Deleted!', res.success, 'success');
                        fetchData();
                    }
                });
            }
        });
    });

});
</script>
@endsection