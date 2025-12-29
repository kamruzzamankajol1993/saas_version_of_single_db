@extends('admin.master.master')
@section('title', 'Purchase List')
@section('css')
{{-- Select2 CSS --}}
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
    /* --- Font & Layout Adjustments --- */
    .main-content { font-size: 0.9rem; }
    .form-control, .form-select, .btn { font-size: 0.875rem; }
    .form-label { font-size: 0.85rem; font-weight: 500; margin-bottom: 0.3rem; }
    
    /* Select2 Customization */
    .select2-container .select2-selection--single {
        height: 38px;
        border: 1px solid #ced4da;
        border-radius: 0.25rem;
        padding: 5px 10px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
        right: 10px;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 24px;
        color: #495057;
        padding-left: 0;
    }
    .select2-container { width: 100% !important; }
</style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <h2 class="mb-0">Purchase List</h2>
            <div>
                <a href="{{ route('purchase.create') }}" class="btn text-white" style="background-color: var(--primary-color); white-space: nowrap;">
                    <i class="fas fa-plus me-1"></i> Create Purchase
                </a>
            </div>
        </div>

        {{-- Filter Section --}}
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Filter Purchases</h5>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-md-4">
                        <label for="supplierFilter" class="form-label">Supplier</label>
                        <select id="supplierFilter" class="form-select select2">
                            <option value="">All Suppliers</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->name }} ({{ $supplier->company_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="sortFilter" class="form-label">Sort By Amount</label>
                        <select id="sortFilter" class="form-select select2">
                            <option value="id" selected>Default (Date)</option>
                            <option value="amount_asc">Total: Low to High</option>
                            <option value="amount_desc">Total: High to Low</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button class="btn btn-primary me-2 w-50" id="filterBtn">Filter</button>
                        <button class="btn btn-secondary w-50" id="resetBtn">Reset</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Table Section --}}
        <div class="card">
            <div class="card-body">
                @include('flash_message')
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    {{-- Bulk Actions (Optional for Purchase, kept structure) --}}
                    <div id="bulkActionContainer" style="display: none;">
                        <button class="btn btn-danger btn-sm" type="button" id="bulkDelete">
                             Delete Selected
                        </button>
                    </div>
                    
                    {{-- Global Search --}}
                    <div style="width: 250px;">
                        <input type="text" id="globalSearch" class="form-control" placeholder="Search Invoice or Supplier...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th width="2%"><input class="form-check-input" type="checkbox" id="selectAllCheckbox"></th>
                                <th width="3%">Sl</th>
                                <th width="10%">Date</th>
                                <th width="15%">Invoice No</th>
                                <th width="20%">Supplier</th>
                                <th width="10%">Total</th>
                                <th width="10%">Paid</th>
                                <th width="10%">Due</th>
                                <th width="10%">Payment</th>
                                <th width="10%">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            {{-- Data via AJAX --}}
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <div class="text-muted"></div>
                <nav>
                    <ul class="pagination justify-content-center" id="pagination"></ul>
                </nav>
            </div>
        </div>
    </div>
    
    {{-- Delete Form --}}
    <form id="deleteForm" method="POST" action="" style="display:none;">
        @csrf
        @method('DELETE')
    </form>
</main>
@endsection

@section('script')
{{-- Select2 JS --}}
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    
    // Initialize Select2
    $('.select2').select2();

    var currentPage = 1,
        searchQuery = '',
        supplierId = '',
        sortColumn = 'id',
        sortDirection = 'desc';

    // --- ROUTES OBJECT (Matches Product Pattern) ---
    var routes = {
        fetch: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.purchase.data', tenant('id')) }}@else{{ route('ajax.purchase.data') }}@endif",

        edit: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase.edit', [tenant('id'), ':id']) }}@else{{ route('purchase.edit', ':id') }}@endif`.replace(':id', id),

        delete: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase.destroy', [tenant('id'), ':id']) }}@else{{ route('purchase.destroy', ':id') }}@endif`.replace(':id', id),

        csrf: "{{ csrf_token() }}"
    };
    
    // Debounce for search
    function debounce(func, delay) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), delay);
        };
    }

    function fetchData() {
        const loaderHtml = `
            <tr>
                <td colspan="10" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
                    <p class="mt-2 mb-0">Fetching purchases...</p>
                </td>
            </tr>`;
        $('#tableBody').html(loaderHtml);

        $.get(routes.fetch, {
            page: currentPage,
            search: searchQuery, 
            supplier_id: supplierId,
            sort: sortColumn, 
            direction: sortDirection
        }, function (res) {
            let rows = '';
            if (res.data.length === 0) {
                rows = '<tr><td colspan="10" class="text-center">No purchases found.</td></tr>';
            } else {
                res.data.forEach((item, i) => {
                    
                    const editUrl = routes.edit(item.id);
                    
                    // Formatting Values
                    let grandTotal = parseFloat(item.grand_total).toFixed(2);
                    let paidAmount = parseFloat(item.paid_amount).toFixed(2);
                    let dueAmount = parseFloat(item.due_amount).toFixed(2);
                    let date = new Date(item.purchase_date).toLocaleDateString();

                    // Logic for Due Badge
                    let dueBadge = dueAmount > 0 
                        ? `<span class="badge bg-danger">Due: ${dueAmount}</span>` 
                        : `<span class="badge bg-success">Paid</span>`;

                    // Online Badge
                    let onlineBadge = item.is_online_purchase == 1 
                        ? '<br><span class="badge bg-info text-dark" style="font-size:0.65rem;">Online</span>' 
                        : '';

                    rows += `<tr>
                        <td><input class="form-check-input product-checkbox" type="checkbox" value="${item.id}"></td>
                        <td>${(res.current_page - 1) * 10 + i + 1}</td>
                        <td>${date}</td>
                        <td>
                            <span class="fw-bold text-primary">${item.invoice_no}</span>
                            ${onlineBadge}
                        </td>
                        <td>
                            ${item.supplier ? item.supplier.name : '<span class="text-danger">Deleted</span>'}
                            <br><small class="text-muted">${item.supplier ? item.supplier.company_name : ''}</small>
                        </td>
                        
                        <td class="fw-bold">${grandTotal}</td>
                        <td class="text-success">${paidAmount}</td>
                        <td>${dueBadge}</td>
                        <td><span class="badge bg-secondary">${item.payment_type}</span></td>

                        <td>
                            <div class="d-flex gap-1">
                                <a href="${editUrl}" class="btn btn-sm btn-outline-info" title="Edit"><i class="fa fa-edit"></i></a>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-delete" data-id="${item.id}" title="Delete"><i class="fa fa-trash"></i></button>
                            </div>
                        </td>
                    </tr>`;
                });
            }
            $('#tableBody').html(rows);

            // Pagination Logic
            let paginationHtml = '';
            if (res.last_page > 1) {
                paginationHtml += `<li class="page-item ${res.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="1">First</a></li>`;
                paginationHtml += `<li class="page-item ${res.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.current_page - 1}">Prev</a></li>`;
                const startPage = Math.max(1, res.current_page - 2);
                const endPage = Math.min(res.last_page, res.current_page + 2);
                for (let i = startPage; i <= endPage; i++) {
                    paginationHtml += `<li class="page-item ${i === res.current_page ? 'active' : ''}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
                }
                paginationHtml += `<li class="page-item ${res.current_page === res.last_page ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.current_page + 1}">Next</a></li>`;
                paginationHtml += `<li class="page-item ${res.current_page === res.last_page ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.last_page}">Last</a></li>`;
            }
            $('#pagination').html(paginationHtml);
        });
    }

    // --- Events ---
    $('#filterBtn').on('click', function() {
        searchQuery = $('#globalSearch').val();
        supplierId = $('#supplierFilter').val();
        sortColumn = $('#sortFilter').val();
        if(sortColumn.includes('amount')) {
             // sortColumn is already 'amount_desc' or 'amount_asc' handled in controller
             sortDirection = 'desc'; 
        } else {
             sortDirection = 'desc';
        }

        currentPage = 1; 
        fetchData();
    });

    $('#globalSearch').on('keyup', debounce(function() {
        searchQuery = $(this).val();
        fetchData();
    }, 400));

    $('#resetBtn').on('click', function() {
        $('#globalSearch').val('');
        $('#supplierFilter').val('').trigger('change.select2');
        $('#sortFilter').val('id').trigger('change.select2');
        
        searchQuery = '';
        supplierId = '';
        sortColumn = 'id';
        currentPage = 1;
        fetchData();
    });

    // --- Bulk Action UI Logic ---
    function updateBulkActionVisibility() {
        const checkedCount = $('.product-checkbox:checked').length;
        if (checkedCount > 0) $('#bulkActionContainer').show();
        else $('#bulkActionContainer').hide();
    }
    $('#selectAllCheckbox').on('click', function() {
        $('.product-checkbox').prop('checked', $(this).prop('checked'));
        updateBulkActionVisibility();
    });
    $(document).on('click', '.product-checkbox', function() {
        $('#selectAllCheckbox').prop('checked', $('.product-checkbox:checked').length === $('.product-checkbox').length);
        updateBulkActionVisibility();
    });

    // --- Delete Logic ---
    $(document).on('click', '.btn-delete', function () {
        const id = $(this).data('id');
        const deleteUrl = routes.delete(id); 

        Swal.fire({ 
            title: 'Are you sure?', 
            text: "This will delete the purchase and all stock data! You won't be able to revert this!", 
            icon: 'warning', 
            showCancelButton: true, 
            confirmButtonText: 'Yes, delete it!',
            confirmButtonColor: '#d33',
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.getElementById('deleteForm');
                form.action = deleteUrl;
                form.submit();
            }
        });
    });
    
    $(document).on('click', '.page-link', function (e) {
        e.preventDefault();
        currentPage = $(this).data('page');
        fetchData();
    });

    fetchData(); // Initial Load
});
</script>
@endsection