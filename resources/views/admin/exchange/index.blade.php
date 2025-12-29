@extends('admin.master.master')

@section('title', 'Exchange List')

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
        .badge-soft-success {
            color: #198754;
            background-color: #d1e7dd;
            border: 1px solid #badbcc;
        }
        .badge-soft-warning {
            color: #664d03;
            background-color: #fff3cd;
            border: 1px solid #ffecb5;
        }
        .badge-soft-dark {
            color: #212529;
            background-color: #e2e3e5;
            border: 1px solid #d3d6d8;
        }

        /* Pagination */
        .pagination-wrapper {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }
        
        /* Action Button */
        .view-modal-btn {
            cursor: pointer;
        }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        {{-- Header Section --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Exchange History</h4>
            
            {{-- Tenant Aware Create Button --}}
            <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.exchange.create', tenant('id')) }}@else{{ route('exchange.create') }}@endif" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> New Exchange
            </a>
        </div>

        {{-- Main Card --}}
        <div class="card shadow-sm">
            <div class="card-body">
                
                {{-- Filters & Search --}}
                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted">From Date</label>
                        <input type="text" id="startDate" class="form-control datepicker" placeholder="Start Date">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted">To Date</label>
                        <input type="text" id="endDate" class="form-control datepicker" placeholder="End Date">
                    </div>
                    <div class="col-md-3 ms-auto">
                        <label class="form-label small fw-bold text-muted">Search</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" id="searchInput" class="form-control" placeholder="Invoice, Customer...">
                        </div>
                    </div>
                </div>

                {{-- AJAX Table --}}
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th>SL</th>
                                <th>Date</th>
                                <th>Exchange Inv</th>
                                <th>Original Inv</th>
                                <th>Customer</th>
                                <th class="text-end text-danger">Returned</th>
                                <th class="text-end text-success">New Purchase</th>
                                <th class="text-end">Balance</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Action</th>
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

    {{-- INVOICE VIEW MODAL --}}
    <div class="modal fade" id="invoiceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title">Exchange Invoice</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="invoiceModalContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2">Loading Invoice...</p>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    {{-- Print Options --}}
                    <div class="btn-group">
                        <a href="#" id="btnPrintA4" target="_blank" class="btn btn-outline-dark">
                            <i class="fas fa-print me-1"></i> A4 Print
                        </a>
                        <a href="#" id="btnPrintPos" target="_blank" class="btn btn-outline-dark">
                            <i class="fas fa-receipt me-1"></i> POS Print
                        </a>
                    </div>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

</main>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
$(document).ready(function() {
    
    // --- Initialization ---
    let currentPage = 1;
    let searchQuery = '';
    let startDate = '';
    let endDate = '';
    
    $(".datepicker").flatpickr({ dateFormat: "Y-m-d" });

    // --- Dynamic Routes (Tenant Aware) ---
    const routes = {
        fetch: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.exchange.data', tenant('id')) }}@else{{ route('exchange.data') }}@endif",
        viewModal: id => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.exchange.view.modal', [tenant('id'), ':id']) }}@else{{ route('exchange.view.modal', ':id') }}@endif".replace(':id', id),
        printA4: id => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.exchange.print.a4', [tenant('id'), ':id']) }}@else{{ route('exchange.print.a4', ':id') }}@endif".replace(':id', id),
        printPos: id => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.exchange.print.pos', [tenant('id'), ':id']) }}@else{{ route('exchange.print.pos', ':id') }}@endif".replace(':id', id),
    };

    // --- 1. Fetch Data Function ---
    function fetchData() {
        $('#tableBody').html('<tr><td colspan="10" class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></td></tr>');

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
            html = '<tr><td colspan="10" class="text-center text-muted py-4">No exchange records found.</td></tr>';
        } else {
            $.each(data, function(index, item) {
                let sl = (page - 1) * 10 + index + 1;
                let date = new Date(item.exchange_date).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
                
                // Customer Info
                let customerName = item.customer ? item.customer.name : 'Walk-in';
                
                // Original Invoice Link
                let originalInv = item.original_sell 
                    ? `<span class="text-primary">${item.original_sell.invoice_no}</span>` 
                    : '<span class="text-muted">N/A</span>';

                // Status & Balance Logic
                let balanceHtml = '';
                let statusBadge = '';
                let payable = parseFloat(item.payable_amount);
                let refundable = parseFloat(item.refundable_amount);

                if(payable > 0) {
                    balanceHtml = `<span class="fw-bold text-dark">+ ${payable.toFixed(2)}</span>`;
                    statusBadge = `<span class="badge badge-soft-success">Paid Extra</span>`;
                } else if(refundable > 0) {
                    balanceHtml = `<span class="fw-bold text-danger">- ${refundable.toFixed(2)}</span>`;
                    statusBadge = `<span class="badge badge-soft-warning">Refunded</span>`;
                } else {
                    balanceHtml = `<span class="text-muted">0.00</span>`;
                    statusBadge = `<span class="badge badge-soft-dark">Even</span>`;
                }

                // Action Buttons
                let viewBtn = `<button class="btn btn-sm btn-info view-modal-btn" data-id="${item.id}" title="View & Print"><i class="fas fa-eye"></i></button>`;

                html += `
                    <tr>
                        <td>${sl}</td>
                        <td>${date}</td>
                        <td class="fw-bold text-dark">${item.invoice_no}</td>
                        <td>${originalInv}</td>
                        <td>${customerName}</td>
                        <td class="text-end text-danger fw-bold">${parseFloat(item.returned_amount).toFixed(2)}</td>
                        <td class="text-end text-success fw-bold">${parseFloat(item.new_purchase_amount).toFixed(2)}</td>
                        <td class="text-end">${balanceHtml}</td>
                        <td class="text-center">${statusBadge}</td>
                        <td class="text-center">${viewBtn}</td>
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

    // --- 4. View Modal & Print Logic ---
    $(document).on('click', '.view-modal-btn', function() {
        let id = $(this).data('id');
        
        // Update Print Links
        $('#btnPrintA4').attr('href', routes.printA4(id));
        $('#btnPrintPos').attr('href', routes.printPos(id));

        // Reset Modal Content
        $('#invoiceModalContent').html('<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>');
        
        // Show Modal
        $('#invoiceModal').modal('show');

        // Fetch Content
        $.get(routes.viewModal(id), function(html) {
            $('#invoiceModalContent').html(html);
        }).fail(function() {
            $('#invoiceModalContent').html('<div class="text-danger text-center py-4">Failed to load invoice details.</div>');
        });
    });

    // --- 5. Filters & Search ---
    fetchData(); // Initial Load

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

});
</script>
@endsection