@extends('admin.master.master')
@section('title', 'Damage & Lost List')
@section('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .table th { font-size: 0.85rem; text-transform: uppercase; background: #f8f9fa; color: #344767; font-weight: 600; }
        .table td { vertical-align: middle; font-size: 0.9rem; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Damage & Lost Reports</h4>
            {{-- Tenant Conditional Link --}}
            <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.damage-lost.create', tenant('id')) }}@else{{ route('damage-lost.create') }}@endif" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> Report New
            </a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-3">
                    <div></div>
                    <div style="width: 250px;">
                        <input type="text" id="searchInput" class="form-control" placeholder="Search Product...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th width="5%">SL</th>
                                <th width="15%">Date</th>
                                <th width="25%">Product</th>
                                <th width="10%">Type</th>
                                <th width="10%">Qty</th>
                                <th width="20%">Reported By</th>
                                <th width="15%">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody"></tbody>
                    </table>
                </div>
                
                <div class="d-flex justify-content-center mt-3">
                    <nav>
                        <ul class="pagination" id="pagination"></ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    {{-- Delete Form --}}
    <form id="deleteForm" method="POST" style="display:none;">
        @csrf
        @method('DELETE')
    </form>
</main>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    let currentPage = 1;
    let search = '';

    // --- Routes Config ---
    const routes = {
        fetch: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.damage-lost.data', tenant('id')) }}@else{{ route('ajax.damage-lost.data') }}@endif",
        edit: id => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.damage-lost.edit', [tenant('id'), ':id']) }}@else{{ route('damage-lost.edit', ':id') }}@endif".replace(':id', id),
        delete: id => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.damage-lost.destroy', [tenant('id'), ':id']) }}@else{{ route('damage-lost.destroy', ':id') }}@endif".replace(':id', id),
    };

    function fetchData() {
        $('#tableBody').html('<tr><td colspan="7" class="text-center py-4"><div class="spinner-border text-primary"></div></td></tr>');

        $.get(routes.fetch, { page: currentPage, search: search }, function(res) {
            let rows = '';
            if(res.data.length === 0) {
                rows = '<tr><td colspan="7" class="text-center">No records found.</td></tr>';
            } else {
                res.data.forEach((item, i) => {
                    let sl = (res.current_page - 1) * 10 + i + 1;
                    
                    // Type Badge
                    let typeBadge = item.type === 'damaged' 
                        ? '<span class="badge bg-warning text-dark">Damaged</span>' 
                        : '<span class="badge bg-danger">Lost</span>';

                    rows += `
                        <tr>
                            <td>${sl}</td>
                            <td>${item.date}</td>
                            <td>
                                <span class="fw-bold text-primary">${item.product?.product_name || 'N/A'}</span>
                                <br><small class="text-muted">${item.product?.product_code || ''}</small>
                            </td>
                            <td>${typeBadge}</td>
                            <td class="fw-bold text-danger">-${item.quantity}</td>
                            <td>${item.user?.name || 'N/A'}</td>
                            <td>
                                <a href="${routes.edit(item.id)}" class="btn btn-sm btn-info me-1"><i class="fas fa-edit"></i></a>
                                <button class="btn btn-sm btn-danger btn-delete" data-id="${item.id}"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    `;
                });
            }
            $('#tableBody').html(rows);
            
            // Pagination (Simplified)
            let paginationHtml = '';
            if(res.last_page > 1) {
                paginationHtml += `<li class="page-item ${res.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.current_page - 1}">Prev</a></li>`;
                paginationHtml += `<li class="page-item ${res.current_page === res.last_page ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${res.current_page + 1}">Next</a></li>`;
            }
            $('#pagination').html(paginationHtml);
        });
    }

    fetchData();

    // Search
    $('#searchInput').on('keyup', function() {
        search = $(this).val();
        currentPage = 1;
        fetchData();
    });

    // Pagination
    $(document).on('click', '.page-link', function(e) {
        e.preventDefault();
        let page = $(this).data('page');
        if(page) {
            currentPage = page;
            fetchData();
        }
    });

    // Delete
    $(document).on('click', '.btn-delete', function() {
        let id = $(this).data('id');
        let url = routes.delete(id);
        
        Swal.fire({
            title: 'Are you sure?',
            text: "This will revert the stock deduction!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.getElementById('deleteForm');
                form.action = url;
                form.submit();
            }
        });
    });
});
</script>
@endsection