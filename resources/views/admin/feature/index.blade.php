@extends('admin.master.master')
@section('title', 'Feature List')
@section('css')
<style>
    /* --- Font & Layout Adjustments --- */
    .main-content { font-size: 0.9rem; }
    .main-content h2 { font-size: 1.6rem; }
    
    /* Forms */
    .form-control, .btn { font-size: 0.875rem; }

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
            <h2 class="mb-0">Features List</h2>
            @if(Auth::user()->can('planAdd')) 
            <a href="{{ route('feature.create') }}" class="btn text-white" style="background-color: var(--primary-color);">
                <i data-feather="plus" class="me-1" style="width:18px; height:18px;"></i> Add New Feature
            </a>
            @endif
        </div>

        <div class="card">
            <div class="card-body">
                @include('flash_message')

                {{-- Search Input Area --}}
                <div class="d-flex justify-content-end mb-3">
                    <div class="input-group" style="width: 250px;">
                        <input type="text" class="form-control" id="searchInput" placeholder="Search by name...">
                        <span class="input-group-text bg-light"><i class="fa fa-search"></i></span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>SL</th>
                                <th class="sortable" data-column="name" style="cursor: pointer;">Name <i class="fa fa-sort float-end"></i></th>
                                <th class="sortable" data-column="code" style="cursor: pointer;">Code <i class="fa fa-sort float-end"></i></th>
                                <th class="sortable" data-column="type" style="cursor: pointer;">Type <i class="fa fa-sort float-end"></i></th>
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
        searchTerm = '', // Added for search
        sortColumn = 'id',
        sortDirection = 'desc';

    var routes = {
        fetch: "{{ route('ajax.feature.data') }}",
        destroy: "{{ route('ajax.feature.delete') }}",
    };

    // --- Debounce Function ---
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
                <td colspan="5" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 mb-0">Fetching features...</p>
                </td>
            </tr>`;
        $('#tableBody').html(loaderHtml);

        $.get(routes.fetch, {
            page: currentPage,
            sort: sortColumn,
            direction: sortDirection,
            name: searchTerm // Send search term to controller
        }, function (res) {
            let rows = '';
            if (res.data.length === 0) {
                rows = '<tr><td colspan="5" class="text-center">No features found.</td></tr>';
            } else {
                res.data.forEach((feature, i) => {
                    // Badge logic for Type
                    let typeBadge = '';
                    if (feature.type === 'limit') {
                        typeBadge = '<span class="badge bg-primary">Limit (Number)</span>';
                    } else {
                        typeBadge = '<span class="badge bg-info">Feature (Switch)</span>';
                    }
                    
                    const editUrl = `{{ url('feature') }}/${feature.id}/edit`;
                    
                    rows += `<tr>
                        <td>${(res.current_page - 1) * 10 + i + 1}</td>
                        <td><span class="fw-bold">${feature.name}</span></td>
                        <td><code>${feature.code}</code></td>
                        <td>${typeBadge}</td>
                        <td>
                            <a href="${editUrl}" class="btn btn-sm btn-info"><i class="fa fa-edit"></i></a>
                            <button class="btn btn-sm btn-danger btn-delete" data-id="${feature.id}"><i class="fa fa-trash"></i></button>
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

    // --- Search Event Listener ---
    $('#searchInput').on('keyup', debounce(function() {
        searchTerm = $(this).val();
        currentPage = 1; // Reset to first page when searching
        fetchData();
    }, 400));

    // --- Sorting ---
    $(document).on('click', '.sortable', function () {
        let col = $(this).data('column');
        sortDirection = sortColumn === col ? (sortDirection === 'asc' ? 'desc' : 'asc') : 'asc';
        sortColumn = col;
        fetchData();
    });

    // --- Pagination ---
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
            text: "This feature might be used in active plans!",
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
                        Swal.fire('Deleted!', 'Feature has been deleted.', 'success');
                        fetchData(); 
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON ? xhr.responseJSON.message : 'Could not delete.';
                        Swal.fire('Error!', msg, 'error');
                    }
                });
            }
        });
    });

    fetchData(); // Initial load
});
</script>
@endsection