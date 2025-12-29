@extends('admin.master.master')

@section('title', 'Purchase Return List')

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .table th { background-color: #f8f9fa; color: #344767; font-weight: 600; text-transform: uppercase; font-size: 0.85rem; }
        .table td { vertical-align: middle; font-size: 0.9rem; }
        .badge-soft-warning { color: #664d03; background-color: #fff3cd; border: 1px solid #ffecb5; }
        .badge-soft-success { color: #198754; background-color: #d1e7dd; border: 1px solid #badbcc; }
        .badge-soft-danger { color: #842029; background-color: #f8d7da; border: 1px solid #f5c2c7; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Purchase Returns</h4>
            <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase_return.create', tenant('id')) }}@else{{ route('purchase_return.create') }}@endif" class="btn btn-danger">
                <i class="fas fa-undo me-1"></i> New Return
            </a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                {{-- Filters --}}
                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <input type="text" id="startDate" class="form-control datepicker" placeholder="Start Date">
                    </div>
                    <div class="col-md-3">
                        <input type="text" id="endDate" class="form-control datepicker" placeholder="End Date">
                    </div>
                    <div class="col-md-3 ms-auto">
                        <input type="text" id="searchInput" class="form-control" placeholder="Search Return No, Supplier...">
                    </div>
                </div>

                {{-- Table --}}
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th>SL</th>
                                <th>Date</th>
                                <th>Return No</th>
                                <th>Original Inv</th>
                                <th>Supplier</th>
                                <th class="text-end">Return Amount</th>
                                <th class="text-end">Refunded</th>
                                <th class="text-end">Due</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody"></tbody>
                    </table>
                </div>
                
                {{-- Pagination --}}
                <div class="d-flex justify-content-center mt-3">
                    <ul class="pagination" id="pagination"></ul>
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
    $(".datepicker").flatpickr({ dateFormat: "Y-m-d" });

    let currentPage = 1, search = '', startDate = '', endDate = '';

    // Tenant Aware Routes
    const routes = {
        data: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase_return.data', tenant('id')) }}@else{{ route('purchase_return.data') }}@endif",
        // Updated: Added Show Route
        show: id => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase_return.show', [tenant('id'), ':id']) }}@else{{ route('purchase_return.show', ':id') }}@endif".replace(':id', id),
    };

    function fetchData() {
        $('#tableBody').html('<tr><td colspan="10" class="text-center py-4"><div class="spinner-border text-secondary"></div></td></tr>');
        
        $.get(routes.data, { page: currentPage, search: search, start_date: startDate, end_date: endDate }, function(res) {
            let html = '';
            if(res.data.length === 0) {
                html = '<tr><td colspan="10" class="text-center text-muted">No records found</td></tr>';
            } else {
                res.data.forEach((item, index) => {
                    let sl = (res.current_page - 1) * res.per_page + index + 1;
                    let date = new Date(item.return_date).toLocaleDateString('en-GB');
                    let originalInv = item.original_purchase ? item.original_purchase.invoice_no : '-';
                    
                    // Status Badge Logic
                    let statusBadge = '';
                    if(parseFloat(item.due_amount) > 0) {
                        statusBadge = '<span class="badge badge-soft-warning">Due</span>';
                    } else {
                        statusBadge = '<span class="badge badge-soft-success">Settled</span>';
                    }
                    
                    html += `<tr>
                        <td>${sl}</td>
                        <td>${date}</td>
                        <td class="fw-bold text-danger">${item.return_invoice_no}</td>
                        <td>${originalInv}</td>
                        <td>${item.supplier.name}<br><small class="text-muted">${item.supplier.company_name}</small></td>
                        <td class="text-end fw-bold text-danger">${parseFloat(item.total_return_amount).toFixed(2)}</td>
                        <td class="text-end text-success">${parseFloat(item.refunded_amount).toFixed(2)}</td>
                        <td class="text-end fw-bold">${parseFloat(item.due_amount).toFixed(2)}</td>
                        <td class="text-center">${statusBadge}</td>
                        <td class="text-center">
                            {{-- Direct Link to Show Page --}}
                            <a href="${routes.show(item.id)}" class="btn btn-sm btn-info text-white" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>`;
                });
            }
            $('#tableBody').html(html);
            renderPagination(res);
        });
    }

    function renderPagination(res) {
        let html = '';
        if(res.last_page > 1) {
            // First & Prev
            html += `<li class="page-item ${res.current_page === 1 ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="1">First</a>
                     </li>`;
            html += `<li class="page-item ${res.current_page === 1 ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="${res.current_page - 1}">Prev</a>
                     </li>`;

            // Page Numbers (Show window of 5)
            let start = Math.max(1, res.current_page - 2);
            let end = Math.min(res.last_page, res.current_page + 2);

            for(let i = start; i <= end; i++) {
                let active = i === res.current_page ? 'active' : '';
                html += `<li class="page-item ${active}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
            }

            // Next & Last
            html += `<li class="page-item ${res.current_page === res.last_page ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="${res.current_page + 1}">Next</a>
                     </li>`;
            html += `<li class="page-item ${res.current_page === res.last_page ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="${res.last_page}">Last</a>
                     </li>`;
        }
        $('#pagination').html(html);
    }

    // Events
    $('#searchInput, #startDate, #endDate').on('input change', function() {
        search = $('#searchInput').val();
        startDate = $('#startDate').val();
        endDate = $('#endDate').val();
        currentPage = 1;
        fetchData();
    });

    $(document).on('click', '.page-link', function(e) {
        e.preventDefault();
        let page = $(this).data('page');
        if(page && page !== currentPage) {
            currentPage = page;
            fetchData();
        }
    });

    fetchData();
});
</script>
@endsection