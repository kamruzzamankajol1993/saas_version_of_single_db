@extends('admin.master.master')
@section('title', 'Plan List')
@section('css')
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
</style>
@endsection
@section('body')
<main class="main-content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <h2 class="mb-0">Subscription Plans</h2>
            <a href="{{ route('plan.create') }}" class="btn text-white" style="background-color: var(--primary-color); white-space: nowrap;">
                <i data-feather="plus" class="me-1" style="width:18px; height:18px;"></i> Add New Plan
            </a>
        </div>

        <div class="card">
            <div class="card-body">
                @include('flash_message')
                
                {{-- Header Area: Bulk Actions (Left) & Search (Right) --}}
                <div class="d-flex justify-content-between align-items-center mb-3">
                    
                    {{-- Left Side: Bulk Actions --}}
                    {{-- FIX: Removed 'd-inline-block' class and '!important' from style to allow jQuery .hide() to work --}}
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

                    {{-- Right Side: Search Input --}}
                    <div class="ms-auto">
                        <div class="input-group" style="width: 250px;">
                            <input type="text" class="form-control" id="searchInput" placeholder="Search by plan name...">
                            <span class="input-group-text bg-light"><i class="fa fa-search"></i></span>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th><input class="form-check-input" type="checkbox" id="selectAllCheckbox"></th>
                                <th>Sl</th>
                                <th class="sortable" data-column="name" style="cursor: pointer;">Name <i class="fa fa-sort float-end"></i></th>
                                <th class="sortable" data-column="price" style="cursor: pointer;">Price <i class="fa fa-sort float-end"></i></th>
                                <th class="sortable" data-column="duration_days" style="cursor: pointer;">Duration <i class="fa fa-sort float-end"></i></th>
                                <th>Features</th>
                                <th class="sortable" data-column="status" style="cursor: pointer;">Status <i class="fa fa-sort float-end"></i></th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            {{-- Data will be loaded via AJAX --}}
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
</main>
@endsection

@section('script')
<script>
$(document).ready(function() {
    var currentPage = 1,
        planName = '',
        sortColumn = 'id',
        sortDirection = 'desc';

    var routes = {
        fetch: "{{ route('ajax.plan.data') }}",
        destroy: "{{ route('ajax.plan.delete') }}",
        bulk_status_update: "{{ route('ajax.plan.bulk-status-update') }}",
        csrf: "{{ csrf_token() }}"
    };
    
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
                <td colspan="8" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 mb-0">Fetching plans...</p>
                </td>
            </tr>`;
        $('#tableBody').html(loaderHtml);

        $.get(routes.fetch, {
            page: currentPage,
            name: planName,
            sort: sortColumn,
            direction: sortDirection
        }, function (res) {
            let rows = '';
            if (res.data.length === 0) {
                rows = '<tr><td colspan="8" class="text-center">No plans found.</td></tr>';
            } else {
                res.data.forEach((plan, i) => {
                    const statusBadge = plan.is_active == 1 ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>';
                    const popularBadge = plan.is_popular == 1 ? '<span class="badge bg-warning text-dark ms-1" style="font-size: 0.7rem;">Popular</span>' : '';
                    
                    const editUrl = `{{ url('plan') }}/${plan.id}/edit`;
                    
                    rows += `<tr>
                         <td><input class="form-check-input plan-checkbox" type="checkbox" value="${plan.id}"></td>
                        <td>${(res.current_page - 1) * 10 + i + 1}</td>
                        <td>
                            <span class="fw-bold">${plan.name}</span>
                            ${popularBadge}
                        </td>
                        <td>${parseFloat(plan.price).toFixed(2)}</td>
                        <td>${plan.duration_days} Days</td>
                        <td><span class="badge bg-info">${plan.plan_features ? plan.plan_features.length : 0}</span></td>
                        <td>${statusBadge}</td>
                        <td>
                            <a href="${editUrl}" class="btn btn-sm btn-info"><i class="fa fa-edit"></i></a>
                            <button class="btn btn-sm btn-danger btn-delete" data-id="${plan.id}"><i class="fa fa-trash"></i></button>
                        </td>
                    </tr>`;
                });
            }
            $('#tableBody').html(rows);
            // Re-run visibility check in case we reloaded while something was checked (though unlikely with checkboxes)
            updateBulkActionVisibility();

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

    // --- Search Handler ---
    $('#searchInput').on('keyup', debounce(function() {
        planName = $(this).val();
        currentPage = 1; 
        fetchData();
    }, 400));

    // --- Bulk Action Logic ---
    function updateBulkActionVisibility() {
        const checkedCount = $('.plan-checkbox:checked').length;
        if (checkedCount > 0) {
            $('#bulkActionContainer').show();
        } else {
            $('#bulkActionContainer').hide();
        }
    }

    // FIX: Use 'change' instead of 'click' for reliable checkbox state
    $('#selectAllCheckbox').on('change', function() {
        $('.plan-checkbox').prop('checked', $(this).prop('checked'));
        updateBulkActionVisibility();
    });

    // FIX: Use 'change' instead of 'click'
    $(document).on('change', '.plan-checkbox', function() {
        $('#selectAllCheckbox').prop('checked', $('.plan-checkbox:checked').length === $('.plan-checkbox').length);
        updateBulkActionVisibility();
    });

    $('.bulk-action-btn').on('click', function(e) {
        e.preventDefault();
        const status = $(this).data('status');
        const selectedIds = $('.plan-checkbox:checked').map((_, el) => $(el).val()).get();

        if (selectedIds.length === 0) {
            Swal.fire('No selection', 'Please select at least one plan.', 'info');
            return;
        }

        const statusText = status == 1 ? 'Active' : 'Inactive';
        Swal.fire({
            title: `Update ${selectedIds.length} plans?`,
            text: `Set status to "${statusText}" for all selected plans.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, update!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: routes.bulk_status_update,
                    method: 'POST',
                    data: { _token: routes.csrf, ids: selectedIds, status: status },
                    success: (response) => {
                        Swal.fire('Success!', response.message, 'success');
                        fetchData();
                        $('#selectAllCheckbox').prop('checked', false);
                        $('#bulkActionContainer').hide();
                    },
                    error: () => Swal.fire('Error!', 'Something went wrong.', 'error')
                });
            }
        });
    });

    // --- Sorting & Pagination ---
    $(document).on('click', '.sortable', function () {
        let col = $(this).data('column');
        sortDirection = sortColumn === col ? (sortDirection === 'asc' ? 'desc' : 'asc') : 'asc';
        sortColumn = col;
        fetchData();
    });

    $(document).on('click', '.page-link', function (e) {
        e.preventDefault();
        currentPage = $(this).data('page');
        fetchData();
    });

    // --- Delete Logic ---
    $(document).on('click', '.btn-delete', function () {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: routes.destroy,
                    method: 'get', 
                    data: { id: id },
                    success: function() {
                        Swal.fire('Deleted!', 'The plan has been deleted.', 'success');
                        fetchData(); 
                    },
                    error: function() {
                        Swal.fire('Error!', 'Could not delete the plan.', 'error');
                    }
                });
            }
        });
    });

    fetchData(); // Initial data load
});
</script>
@endsection