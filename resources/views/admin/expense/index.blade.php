@extends('admin.master.master')

@section('title', 'Expense List')

@section('css')
    {{-- Flatpickr CSS for Date Range --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .amount-text { font-weight: 700; color: #dc3545; } /* Red color for expense amount */
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        {{-- 1. Header Section --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Expense List</h4>
            
            @if(function_exists('tenant') && tenant('id'))
                <a href="{{ route('tenant.expense.create', tenant('id')) }}" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Add Expense
                </a>
            @else
                <a href="{{ route('expense.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Add Expense
                </a>
            @endif
        </div>

        {{-- 2. Filters Section --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-3">
                    {{-- Date Filter --}}
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Date Range</label>
                        <input type="text" id="dateFilter" class="form-control" placeholder="Select Date Range">
                    </div>
                    
                    {{-- Category Filter --}}
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Category</label>
                        <select id="categoryFilter" class="form-select">
                            <option value="">All Categories</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    {{-- Account Filter --}}
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Paid From</label>
                        <select id="accountFilter" class="form-select">
                            <option value="">All Accounts</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Search Filter --}}
                    <div class="col-md-3">
                         <label class="form-label small text-muted">Search Ref/Note</label>
                         <input type="text" id="searchInput" class="form-control" placeholder="Search...">
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Table Section --}}
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive position-relative">
                    
                    {{-- Loader --}}
                    <div id="loader" class="text-center position-absolute w-100 h-100 bg-white" 
                         style="display: none; z-index: 10; opacity: 0.8; top:0;">
                        <div class="spinner-border text-primary mt-5" role="status"></div>
                    </div>

                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>SL</th>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Paid From</th>
                                <th>Ref No</th>
                                <th>Amount</th>
                                <th>Note</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            {{-- Data will be loaded here via AJAX --}}
                        </tbody>
                    </table>
                </div>
                
                {{-- Pagination --}}
                <div class="d-flex justify-content-between align-items-center p-3">
                    <div id="paginationInfo" class="text-muted small"></div>
                    <ul id="paginationLinks" class="pagination mb-0"></ul>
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

    let currentPage = 1;
    let debounceTimer;

    // Initialize Flatpickr for Date Range
    $("#dateFilter").flatpickr({
        mode: "range",
        dateFormat: "Y-m-d",
        onClose: function() {
            currentPage = 1;
            fetchData();
        }
    });

    // Define Routes (Tenant Aware)
    const routes = {
        data: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.expense.data', tenant('id')) }}@else{{ route('ajax.expense.data') }}@endif",
        edit: (id) => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.expense.edit', [tenant('id'), ':id']) }}@else{{ route('expense.edit', ':id') }}@endif".replace(':id', id),
        delete: (id) => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.expense.destroy', [tenant('id'), ':id']) }}@else{{ route('expense.destroy', ':id') }}@endif".replace(':id', id),
    };

    // 1. Fetch Data Function
    function fetchData() {
        $('#loader').show();
        
        // Split Date Range
        let dates = $('#dateFilter').val().split(' to ');
        let start_date = dates[0] || '';
        let end_date = dates[1] || dates[0] || '';

        $.ajax({
            url: routes.data,
            type: "GET",
            data: {
                page: currentPage,
                start_date: start_date,
                end_date: end_date,
                category_id: $('#categoryFilter').val(),
                account_id: $('#accountFilter').val(),
                // If you added search logic in controller:
                search: $('#searchInput').val() 
            },
            success: function(response) {
                renderTable(response.data, response.current_page, response.per_page || 10);
                renderPagination(response);
                $('#loader').hide();
            },
            error: function() {
                $('#tableBody').html('<tr><td colspan="8" class="text-center text-danger py-4">Failed to load data.</td></tr>');
                $('#loader').hide();
            }
        });
    }

    // 2. Render Table Function
    function renderTable(data, page, perPage) {
        let html = '';
        if (data.length === 0) {
            html = '<tr><td colspan="8" class="text-center text-muted py-4">No expenses found.</td></tr>';
        } else {
            let startSl = (page - 1) * perPage; 
            
            $.each(data, function(index, item) {
                let sl = startSl + index + 1;
                let dateFormatted = new Date(item.date).toLocaleDateString('en-GB'); // DD/MM/YYYY

                html += `
                    <tr>
                        <td>${sl}</td>
                        <td>${dateFormatted}</td>
                        <td><span class="badge bg-info text-dark">${item.category ? item.category.name : 'N/A'}</span></td>
                        <td>
                            <span class="d-block">${item.account ? item.account.name : 'Unknown'}</span>
                        </td>
                        <td>${item.reference_no ? item.reference_no : '-'}</td>
                        <td class="amount-text">${parseFloat(item.amount).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                        <td><small class="text-muted">${item.note ? item.note : ''}</small></td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="${routes.edit(item.id)}" class="btn btn-outline-info" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button class="btn btn-outline-danger btn-delete" data-id="${item.id}" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });
        }
        $('#tableBody').html(html);
    }

    // 3. Render Pagination Function
    function renderPagination(response) {
        let html = '';
        if(response.total > 0) {
            let from = (response.current_page - 1) * response.per_page + 1;
            let to = Math.min(response.current_page * response.per_page, response.total);
            $('#paginationInfo').text(`Showing ${from} to ${to} of ${response.total} entries`);
        } else {
            $('#paginationInfo').text('');
        }

        if (response.last_page > 1) {
            // Previous Button
            html += `<li class="page-item ${response.current_page === 1 ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="${response.current_page - 1}">&laquo;</a>
                     </li>`;
            
            let start = Math.max(1, response.current_page - 2);
            let end = Math.min(response.last_page, response.current_page + 2);

            for (let i = start; i <= end; i++) {
                let active = (i === response.current_page) ? 'active' : '';
                html += `<li class="page-item ${active}">
                            <a class="page-link" href="#" data-page="${i}">${i}</a>
                         </li>`;
            }

            // Next Button
            html += `<li class="page-item ${response.current_page === response.last_page ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="${response.current_page + 1}">&raquo;</a>
                     </li>`;
        }
        $('#paginationLinks').html(html);
    }

    // --- EVENTS ---

    // Filter Change Events
    $('#categoryFilter, #accountFilter').on('change', function() {
        currentPage = 1;
        fetchData();
    });

    // Search Event with Debounce
    $('#searchInput').on('keyup', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            currentPage = 1;
            fetchData();
        }, 500);
    });

    // Pagination Click Event
    $(document).on('click', '.page-link', function(e) {
        e.preventDefault();
        let page = $(this).data('page');
        if (page && page !== currentPage) {
            currentPage = page;
            fetchData();
        }
    });

    // Delete Event
    $(document).on('click', '.btn-delete', function() {
        let id = $(this).data('id');
        let url = routes.delete(id);

        Swal.fire({
            title: 'Delete Expense?',
            text: "This will refund the amount to the account!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    type: 'DELETE',
                    data: { _token: "{{ csrf_token() }}" },
                    success: function(response) {
                        Swal.fire('Deleted!', response.success || 'Expense deleted successfully.', 'success');
                        fetchData();
                    },
                    error: function(xhr) {
                        Swal.fire('Error!', xhr.responseJSON.error || 'Something went wrong.', 'error');
                    }
                });
            }
        });
    });

    // Initial Load
    fetchData();
});
</script>
@endsection