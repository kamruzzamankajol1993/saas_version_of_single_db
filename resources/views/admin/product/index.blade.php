@extends('admin.master.master')
@section('title', 'Product List')
@section('css')
{{-- Select2 CSS --}}
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
    /* --- Font & Layout Adjustments --- */
    .main-content { font-size: 0.9rem; }
    .main-content h2 { font-size: 1.6rem; }
    .main-content h5 { font-size: 1.1rem; }

    /* Forms & Buttons */
    .form-control, .form-select, .btn { font-size: 0.875rem; }
    .form-label { font-size: 0.85rem; font-weight: 500; margin-bottom: 0.3rem; }

    /* Cards */
    .card-body, .card-header, .card-footer { padding: 1rem; }

    /* Tables */
    .table { font-size: 0.875rem; }
    .table th, .table td { padding: 0.6rem 0.5rem; vertical-align: middle; }
    .pagination { font-size: 0.875rem; }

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

    /* Table Column Specifics */
    .img-thumbnail { border-radius: 6px; }
    .text-primary-custom { color: var(--primary-color); font-weight: 600; }
    .product-info-cell h6 { font-size: 0.9rem; margin-bottom: 2px; font-weight: 600; }
    .product-info-cell small { color: #6c757d; }
    
    /* Alternative Button Style */
    .btn-xs { padding: 0.2rem 0.4rem; font-size: 0.75rem; border-radius: 0.2rem; }
</style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <h2 class="mb-0">Product List</h2>
            <div>
                {{-- NEW IMPORT BUTTON --}}
                <button type="button" data-bs-toggle="modal" data-bs-target="#importProductModal" class="btn btn-success text-white me-2">
                    <i class="fas fa-file-import me-1"></i> Import Excel
                </button>

                <a href="{{ route('product.create') }}" class="btn text-white" style="background-color: var(--primary-color); white-space: nowrap;">
                    <i data-feather="plus" class="me-1" style="width:18px; height:18px;"></i> Add New Product
                </a>
            </div>
        </div>

        {{-- Filter Section --}}
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Filter Products</h5>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-md-3">
                        <label for="supplierFilter" class="form-label">Supplier</label>
                        <select id="supplierFilter" class="form-select select2">
                            <option value="">All Suppliers</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="groupFilter" class="form-label">Group</label>
                        <select id="groupFilter" class="form-select select2">
                            <option value="">All Groups</option>
                            @foreach($groups as $group)
                                <option value="{{ $group->id }}">{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="priceFilter" class="form-label">Price Sort</label>
                        <select id="priceFilter" class="form-select select2">
                            <option value="" selected>Default</option>
                            <option value="price_asc">Low to High</option>
                            <option value="price_desc">High to Low</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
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
                    {{-- Bulk Actions --}}
                    <div id="bulkActionContainer" style="display: none;">
                        <div class="dropdown">
                            <button class="btn btn-secondary dropdown-toggle btn-sm" type="button" id="bulkActions" data-bs-toggle="dropdown" aria-expanded="false">
                                Bulk Actions
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="bulkActions">
                                <li><a class="dropdown-item bulk-action-btn" href="#" data-status="1">Set to Active</a></li>
                                <li><a class="dropdown-item bulk-action-btn" href="#" data-status="0">Set to Inactive</a></li>
                            </ul>
                        </div>
                    </div>
                    
                    {{-- Global Search --}}
                    <div style="width: 250px;">
                        <input type="text" id="globalSearch" class="form-control" placeholder="Search name or code...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th width="2%"><input class="form-check-input" type="checkbox" id="selectAllCheckbox"></th>
                                <th width="3%">Sl</th>
                                <th width="10%">Sell Type</th>
                                <th width="30%">Product Name</th>
                                <th width="25%">Price & Quantity</th>
                                <th width="20%">Brand & Group</th>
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
    <form id="deleteForm" method="POST" action="" style="display:none;">
        @csrf
        @method('DELETE')
    </form>
</main>
{{-- NEW IMPORT MODAL --}}
<div class="modal fade" id="importProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Import Products</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="{{ route('product.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Upload Excel/CSV File</label>
                        <input type="file" name="file" class="form-control" required>
                        <div class="mt-2 small text-muted">
                            <strong>Required Columns:</strong> product_name, category_id, brand_id, unit_id, supplier_id, group_id, product_type_id, sell_type_id, rack_id, per_unit_selling_price, per_unit_buying_price, total_unit_per_stripe, total_stripe_per_box, selling_price_per_box, buying_price_per_box.
                            <br>
                            <em>(Product Code, Slug, and Stripe Prices are auto-generated)</em>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Start Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Alternative Medicine Modal --}}
@include('admin.product._partials.alternative_modal')

{{-- Stock Modal (Optional, kept if needed) --}}
<div class="modal fade" id="stockModal" tabindex="-1" aria-labelledby="stockModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="stockModalLabel">Stock Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="stockModalBodyContent"></div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
{{-- Select2 JS --}}
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    
    // Initialize Select2
    $('.select2').select2();

    var currentPage = 1,
        searchQuery = '',
        supplierId = '',
        groupId = '',
        priceSort = '',
        sortColumn = 'id',
        sortDirection = 'desc';

    // --- UPDATED ROUTES OBJECT WITH TENANT CONDITION ---
    var routes = {
        fetch: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.product.data', tenant('id')) }}@else{{ route('ajax.product.data') }}@endif",

        show: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.product.show', [tenant('id'), ':id']) }}@else{{ route('product.show', ':id') }}@endif`.replace(':id', id),

        edit: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.product.edit', [tenant('id'), ':id']) }}@else{{ route('product.edit', ':id') }}@endif`.replace(':id', id),

        delete: id => `@if(function_exists('tenant') && tenant('id')){{ route('tenant.product.destroy', [tenant('id'), ':id']) }}@else{{ route('product.destroy', ':id') }}@endif`.replace(':id', id),

        bulk_status_update: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.product.bulk-status-update', tenant('id')) }}@else{{ route('ajax.product.bulk-status-update') }}@endif",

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
                <td colspan="7" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
                    <p class="mt-2 mb-0">Fetching products...</p>
                </td>
            </tr>`;
        $('#tableBody').html(loaderHtml);

        let finalSort = priceSort ? priceSort : sortColumn;

        $.get(routes.fetch, {
            page: currentPage,
            search: searchQuery, 
            supplier_id: supplierId,
            group_id: groupId,
            sort: finalSort, 
            direction: sortDirection
        }, function (res) {
            let rows = '';
            if (res.data.length === 0) {
                rows = '<tr><td colspan="7" class="text-center">No products found.</td></tr>';
            } else {
                res.data.forEach((product, i) => {
                    const firstImage = product.product_image;
                    const imageUrl = firstImage ? `{{ asset('/') }}${firstImage}` : 'https://placehold.co/50x50';
                    
                    // --- CHANGED: Use dynamic routes for Show/Edit ---
                    const showUrl = routes.show(product.id);
                    const editUrl = routes.edit(product.id);
                    
                    const safeProductName = product.product_name ? product.product_name.replace(/'/g, "&apos;") : '';
                    const categoryName = product.category ? product.category.name : 'Uncategorized';
                    const productType = product.product_type ? product.product_type.name : 'Uncategorized';
                    const sellTypeName = product.sell_type ? product.sell_type.name : 'Standard';
                    const sellTypeLower = sellTypeName.toLowerCase();
                    const brandName = product.brand ? product.brand.name : 'N/A';
                    const groupName = product.medicine_group ? product.medicine_group.name : 'N/A';

                    // --- Logic for Price & Quantity Column ---
                    let priceQuantityHtml = '';
                    if (sellTypeLower.includes('single')) {
                        // Single Unit Display
                        priceQuantityHtml = `
                            <div class="mb-1"><strong>Unit Price:</strong> ${parseFloat(product.per_unit_selling_price).toFixed(2)}</div>
                        `;
                    } else {
                        // Box/Stripe Display
                        priceQuantityHtml = `
                            <div class="d-flex flex-wrap gap-2 mb-1">
                                <span class="badge bg-light text-dark border">Box: ${parseFloat(product.selling_price_per_box).toFixed(2)}</span>
                                <span class="badge bg-light text-dark border">Unit: ${parseFloat(product.per_unit_selling_price).toFixed(2)}</span>
                            </div>
                            <div class="small text-muted">
                                <span>Strip/Box: <strong>${product.total_stripe_per_box}</strong></span> | 
                                <span>Unit/Strip: <strong>${product.total_unit_per_stripe}</strong></span>
                            </div>
                        `;
                    }

                    rows += `<tr>
                        <td><input class="form-check-input product-checkbox" type="checkbox" value="${product.id}"></td>
                        <td>${(res.current_page - 1) * 10 + i + 1}</td>
                        <td><span class="badge bg-info text-dark">${sellTypeName}</span></td>
                        
                        <td>
                            <div class="d-flex align-items-center product-info-cell mb-2">
                                <img src="${imageUrl}" alt="${safeProductName}" width="50" class="img-thumbnail me-2" style="height:50px; object-fit:cover;">
                                <div>
                                    <h6 class="text-primary-custom text-truncate" style="max-width: 200px;" title="${safeProductName}">${safeProductName}</h6>
                                    <small class="d-block text-muted">Code: ${product.product_code || 'N/A'}</small>
                                    <small class="badge bg-secondary" style="font-size: 0.65rem;color:white;">${productType}</small>
                                </div>
                            </div>
                            <button type="button" class="btn btn-xs btn-outline-secondary btn-alternative w-100" data-id="${product.id}">
                                <i class="fas fa-random me-1"></i> Alternatives
                            </button>
                        </td>

                        <td>${priceQuantityHtml}</td>

                        <td>
                            <div style="font-size: 0.85rem;">
                                <div><strong>Brand:</strong> ${brandName}</div>
                                <div><strong>Group:</strong> ${groupName}</div>
                            </div>
                        </td>

                        <td>
                            <div class="d-flex gap-1">
                                <a href="${showUrl}" class="btn btn-sm btn-outline-primary" title="View"><i class="fa fa-eye"></i></a>
                                <a href="${editUrl}" class="btn btn-sm btn-outline-info" title="Edit"><i class="fa fa-edit"></i></a>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-delete" data-id="${product.id}" title="Delete"><i class="fa fa-trash"></i></button>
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
        groupId = $('#groupFilter').val();
        priceSort = $('#priceFilter').val();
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
        $('#groupFilter').val('').trigger('change.select2');
        $('#priceFilter').val('').trigger('change.select2');
        
        searchQuery = '';
        supplierId = '';
        groupId = '';
        priceSort = '';
        currentPage = 1;
        fetchData();
    });

    // --- Alternative Modal Logic ---
    // --- Alternative Modal Logic ---
    $(document).on('click', '.btn-alternative', function(e) {
        e.preventDefault();
        const productId = $(this).data('id');
        const modal = new bootstrap.Modal(document.getElementById('alternativeModal'));
        
        modal.show();
        $('#alternativeTableBody').closest('.modal-body').html(`
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-2 text-muted">Loading alternatives...</p>
            </div>
        `);

        // Generate URL dynamically based on Tenant existence
        let url = "@if(function_exists('tenant') && tenant('id')){{ route('tenant.product.alternatives', [tenant('id'), ':id']) }}@else{{ route('product.alternatives', ':id') }}@endif";
        url = url.replace(':id', productId);

        $.ajax({
            url: url,
            method: 'GET',
            success: function(htmlResponse) {
                $('#alternativeModal .modal-body').html(htmlResponse);
            },
            error: function() {
                $('#alternativeModal .modal-body').html(`
                    <div class="text-center py-5 text-danger">
                        <i class="fas fa-exclamation-circle fa-2x mb-2"></i><br>
                        Failed to load data. Please try again.
                    </div>
                `);
            }
        });
    });

    // --- Bulk Actions & Delete Logic ---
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
    $('.bulk-action-btn').on('click', function(e) {
        e.preventDefault();
        const status = $(this).data('status');
        const selectedIds = $('.product-checkbox:checked').map((_, el) => $(el).val()).get();
        if (selectedIds.length === 0) { Swal.fire('No selection', 'Please select at least one product.', 'info'); return; }
        Swal.fire({
            title: 'Are you sure?', text: `Update ${selectedIds.length} products?`, icon: 'question', showCancelButton: true, confirmButtonText: 'Yes'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: routes.bulk_status_update, method: 'POST', data: { _token: routes.csrf, ids: selectedIds, status: status },
                    success: (res) => { Swal.fire('Success', res.message, 'success'); fetchData(); },
                    error: () => Swal.fire('Error', 'Failed', 'error')
                });
            }
        });
    });

    // --- CHANGED: Delete Logic to use routes.delete() ---
    $(document).on('click', '.btn-delete', function () {
        const id = $(this).data('id');
        const deleteUrl = routes.delete(id); // Use the function from routes object

        Swal.fire({ title: 'Are you sure?', text: "You won't be able to revert this!", icon: 'warning', showCancelButton: true, confirmButtonText: 'Yes, delete it!' }).then((result) => {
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