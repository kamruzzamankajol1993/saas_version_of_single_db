@extends('admin.master.master')

@section('title', 'Employee List')

@section('css')
    <style>
        .emp-img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #dee2e6;
        }
        .table th { background-color: #f8f9fa; font-size: 0.85rem; font-weight: 600; }
        .table td { vertical-align: middle; font-size: 0.9rem; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        {{-- Header Section --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Employee Management</h4>
            
            {{-- Add Button (Tenant Aware) --}}
            @if(function_exists('tenant') && tenant('id'))
                <a href="{{ route('tenant.employee.create', tenant('id')) }}" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Add Employee
                </a>
            @else
                <a href="{{ route('employee.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Add Employee
                </a>
            @endif
        </div>

        {{-- Filter & Table Section --}}
        <div class="card shadow-sm">
            <div class="card-body">
                
                {{-- Filters --}}
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <select id="designationFilter" class="form-select">
                            <option value="">All Designations</option>
                            @foreach($designations as $des)
                                <option value="{{ $des->id }}">{{ $des->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 ms-auto">
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-search"></i></span>
                            <input type="text" id="searchInput" class="form-control" placeholder="Search by name, phone...">
                        </div>
                    </div>
                </div>

                {{-- AJAX Table --}}
                <div class="table-responsive position-relative">
                    {{-- Loader --}}
                    <div id="loader" class="text-center position-absolute w-100 h-100 bg-white" style="display: none; z-index: 10; opacity: 0.8; top:0;">
                        <div class="spinner-border text-primary mt-5" role="status"></div>
                    </div>

                    <table class="table table-hover align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th>SL</th>
                                <th>Image</th>
                                <th>Name / ID</th>
                                <th>Designation</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Joining Date</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="employeeTableBody">
                            {{-- Data will be loaded here via AJAX --}}
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <div class="text-muted small" id="paginationInfo"></div>
                    <ul class="pagination mb-0" id="paginationLinks"></ul>
                </div>

            </div>
        </div>
    </div>
</main>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {

    // --- Configuration & Routes ---
    let currentPage = 1;
    let debounceTimer;
    
    // Dynamic Routes for AJAX
    const routes = {
        data: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.employee.data', tenant('id')) }}@else{{ route('ajax.employee.data') }}@endif",
        
        edit: (id) => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.employee.edit', [tenant('id'), ':id']) }}@else{{ route('employee.edit', ':id') }}@endif".replace(':id', id),
        
        delete: (id) => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.employee.destroy', [tenant('id'), ':id']) }}@else{{ route('employee.destroy', ':id') }}@endif".replace(':id', id),
    };

    // --- 1. Fetch Data Function ---
    function fetchEmployees() {
        $('#loader').show();
        
        let search = $('#searchInput').val();
        let designation = $('#designationFilter').val();

        $.ajax({
            url: routes.data,
            type: "GET",
            data: {
                page: currentPage,
                search: search,
                designation_id: designation
            },
            success: function(response) {
                renderTable(response.data, response.current_page, response.per_page || 10);
                renderPagination(response);
                $('#loader').hide();
            },
            error: function() {
                $('#employeeTableBody').html('<tr><td colspan="9" class="text-center text-danger">Failed to load data.</td></tr>');
                $('#loader').hide();
            }
        });
    }

    // --- 2. Render Table Rows ---
    function renderTable(data, page, perPage) {
        let html = '';
        
        if (data.length === 0) {
            html = '<tr><td colspan="9" class="text-center text-muted py-4">No employees found.</td></tr>';
        } else {
            // Calculate starting SL number
            let startSl = (page - 1) * perPage; 

            $.each(data, function(index, item) {
                let sl = startSl + index + 1;
                
                // Image Handling
                let imgSrc = item.image ? `{{ asset('') }}${item.image}` : `https://ui-avatars.com/api/?name=${item.name}&background=random`;
                
                // Status Badge
                let statusBadge = item.status == 1 
                    ? '<span class="badge bg-success">Active</span>' 
                    : '<span class="badge bg-danger">Inactive</span>';

                // Date Formatting
                let joinDate = item.joining_date ? new Date(item.joining_date).toLocaleDateString('en-GB') : '-';
                
                // Designation
                let designation = item.designation ? item.designation.name : '<span class="text-muted">N/A</span>';

                // Email
                let email = item.email ? item.email : '<span class="text-muted small">N/A</span>';

                html += `
                    <tr>
                        <td>${sl}</td>
                        <td>
                            <img src="${imgSrc}" class="emp-img" alt="img">
                        </td>
                        <td>
                            <span class="fw-bold text-dark">${item.name}</span>
                            ${item.nid ? `<br><small class="text-muted">NID: ${item.nid}</small>` : ''}
                        </td>
                        <td>${designation}</td>
                        <td>${item.phone}</td>
                        <td>${email}</td>
                        <td>${joinDate}</td>
                        <td class="text-center">${statusBadge}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="${routes.edit(item.id)}" class="btn btn-info text-white" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button class="btn btn-danger btn-delete" data-id="${item.id}" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });
        }
        $('#employeeTableBody').html(html);
    }

    // --- 3. Render Pagination ---
    function renderPagination(response) {
        let paginationHtml = '';
        
        // Info Text
        if(response.total > 0) {
            let from = (response.current_page - 1) * 10 + 1;
            let to = Math.min(response.current_page * 10, response.total);
            $('#paginationInfo').text(`Showing ${from} to ${to} of ${response.total} entries`);
        } else {
            $('#paginationInfo').text('');
        }

        if (response.last_page > 1) {
            // First & Prev
            paginationHtml += `<li class="page-item ${response.current_page === 1 ? 'disabled' : ''}">
                <a class="page-link" href="#" data-page="1">&laquo;</a>
            </li>`;
            
            // Page Numbers
            let start = Math.max(1, response.current_page - 2);
            let end = Math.min(response.last_page, response.current_page + 2);
            
            for (let i = start; i <= end; i++) {
                let active = (i === response.current_page) ? 'active' : '';
                paginationHtml += `<li class="page-item ${active}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
            }

            // Next & Last
            paginationHtml += `<li class="page-item ${response.current_page === response.last_page ? 'disabled' : ''}">
                <a class="page-link" href="#" data-page="${response.last_page}">&raquo;</a>
            </li>`;
        }
        $('#paginationLinks').html(paginationHtml);
    }

    // --- 4. Event Listeners ---
    
    // Search with Debounce
    $('#searchInput').on('keyup', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            currentPage = 1;
            fetchEmployees();
        }, 500);
    });

    // Filter Change
    $('#designationFilter').on('change', function() {
        currentPage = 1;
        fetchEmployees();
    });

    // Pagination Click
    $(document).on('click', '.page-link', function(e) {
        e.preventDefault();
        let page = $(this).data('page');
        if (page && page !== currentPage) {
            currentPage = page;
            fetchEmployees();
        }
    });

    // Delete Action
    $(document).on('click', '.btn-delete', function() {
        let id = $(this).data('id');
        let url = routes.delete(id);

        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    type: 'DELETE',
                    data: { _token: "{{ csrf_token() }}" },
                    success: function(res) {
                        Swal.fire('Deleted!', 'Employee has been deleted.', 'success');
                        fetchEmployees();
                    },
                    error: function(err) {
                        Swal.fire('Error!', 'Something went wrong.', 'error');
                    }
                });
            }
        });
    });

    // Initial Fetch
    fetchEmployees();

});
</script>
@endsection