@extends('admin.master.master')
@section('title', 'Medicine Sorting List')
@section('css')
    {{-- Select2 CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .stock-display { font-size: 0.85rem; }
        .stock-badge { background: #e9ecef; color: #333; padding: 2px 6px; border-radius: 4px; margin-right: 4px; font-weight: 600; }
        .pagination { margin-bottom: 0; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        <h4>Medicine Sorting Information</h4>
        
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-3">
                    <div style="width: 300px;">
                        <input type="text" id="searchInput" class="form-control" placeholder="Search by Brand or Supplier...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th width="5%">SL</th>
                                <th width="30%">Brand Name</th>
                                <th width="30%">Supplier Name</th>
                                <th width="20%">Sort Quantity</th>
                                <th width="15%">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody"></tbody>
                    </table>
                </div>
                
                {{-- Pagination (Matching Purchase Blade Structure) --}}
                <div class="d-flex justify-content-center mt-3">
                    <nav>
                        <ul class="pagination" id="pagination"></ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection

@section('script')
<script>
$(document).ready(function() {
    let currentPage = 1;
    let searchQuery = '';

    // --- Dynamic Routes ---
    const routes = {
        fetch: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.vendor_sorting.data', tenant('id')) }}@else{{ route('vendor_sorting.data') }}@endif",
        manage: (brand, supplier) => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.vendor_sorting.manage', [tenant('id'), ':brand', ':supplier']) }}@else{{ route('vendor_sorting.manage', [':brand', ':supplier']) }}@endif"
            .replace(':brand', brand)
            .replace(':supplier', supplier)
    };

    // --- Fetch Data Function ---
    function fetchData() {
        // Loader
        $('#tableBody').html('<tr><td colspan="5" class="text-center py-4"><div class="spinner-border text-primary"></div></td></tr>');

        $.get(routes.fetch, { page: currentPage, search: searchQuery }, function(res) {
            let rows = '';
            if(res.data.length === 0) {
                rows = '<tr><td colspan="5" class="text-center">No records found.</td></tr>';
            } else {
                res.data.forEach((item, i) => {
                    let sl = (res.current_page - 1) * 10 + i + 1;
                    
                    // Safe access to relations
                    let brandName = item.brand ? (item.brand.brand_name || item.brand.name) : 'N/A';
                    let supplierName = item.supplier ? item.supplier.company_name : 'N/A';
                    
                    // Sort Quantity Badge
                    let sortQtyDisplay = item.sort_count > 0 
                        ? `<span class="badge bg-warning text-dark">${item.sort_count} Items</span>` 
                        : `<span class="badge bg-secondary">Empty</span>`;

                    let manageUrl = routes.manage(item.brand_id, item.supplier_id);

                    rows += `
                        <tr>
                            <td>${sl}</td>
                            <td class="fw-bold text-primary">${brandName}</td>
                            <td>${supplierName}</td>
                            <td>${sortQtyDisplay}</td>
                            <td>
                                <a href="${manageUrl}" class="btn btn-sm btn-primary">
                                    <i class="fas fa-list-check me-1"></i> Manage
                                </a>
                            </td>
                        </tr>
                    `;
                });
            }
            $('#tableBody').html(rows);

            // --- Pagination Logic (Same as Purchase Blade) ---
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

    // --- Initial Load ---
    fetchData();

    // --- Search Event ---
    let debounceTimer;
    $('#searchInput').on('keyup', function() {
        clearTimeout(debounceTimer);
        searchQuery = $(this).val();
        debounceTimer = setTimeout(() => {
            currentPage = 1;
            fetchData();
        }, 400);
    });

    // --- Pagination Click Event ---
    $(document).on('click', '.page-link', function (e) {
        e.preventDefault();
        let page = $(this).data('page');
        if(page && page !== currentPage) {
            currentPage = page;
            fetchData();
        }
    });
});
</script>
@endsection