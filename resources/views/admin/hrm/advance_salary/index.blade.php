@extends('admin.master.master')

@section('title', 'Advance Salary List')

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        {{-- Header --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Advance Salary Management</h4>
            
            @if(function_exists('tenant') && tenant('id'))
                <a href="{{ route('tenant.advance-salary.create', tenant('id')) }}" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Add Advance
                </a>
            @else
                <a href="{{ route('advance-salary.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Add Advance
                </a>
            @endif
        </div>

        {{-- Filters --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Deduction Month</label>
                        <input type="month" id="monthFilter" class="form-control" placeholder="Select Month">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Employee</label>
                        <select id="employeeFilter" class="form-select">
                            <option value="">All Employees</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Status</label>
                        <select id="statusFilter" class="form-select">
                            <option value="">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="deducted">Deducted</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Search</label>
                        <input type="text" id="searchInput" class="form-control" placeholder="Search...">
                    </div>
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive position-relative">
                    <div id="loader" class="text-center position-absolute w-100 h-100 bg-white" style="display: none; z-index: 10; opacity: 0.8; top:0;">
                        <div class="spinner-border text-primary mt-5" role="status"></div>
                    </div>

                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>SL</th>
                                <th>Date Taken</th>
                                <th>Employee</th>
                                <th>Deduction Month</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Note</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            {{-- Data via AJAX --}}
                        </tbody>
                    </table>
                </div>
                
                {{-- Pagination --}}
                <div class="d-flex justify-content-between align-items-center p-3">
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

    let currentPage = 1;
    let debounceTimer;

    const routes = {
        data: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.advance_salary.data', tenant('id')) }}@else{{ route('ajax.advance_salary.data') }}@endif",
        edit: (id) => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.advance-salary.edit', [tenant('id'), ':id']) }}@else{{ route('advance-salary.edit', ':id') }}@endif".replace(':id', id),
        delete: (id) => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.advance-salary.destroy', [tenant('id'), ':id']) }}@else{{ route('advance-salary.destroy', ':id') }}@endif".replace(':id', id),
    };

    function fetchData() {
        $('#loader').show();
        $.ajax({
            url: routes.data,
            type: "GET",
            data: {
                page: currentPage,
                advance_month: $('#monthFilter').val(),
                employee_id: $('#employeeFilter').val(),
                status: $('#statusFilter').val(),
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

    function renderTable(data, page, perPage) {
        let html = '';
        if (data.length === 0) {
            html = '<tr><td colspan="8" class="text-center text-muted py-4">No records found.</td></tr>';
        } else {
            let startSl = (page - 1) * perPage; 
            
            $.each(data, function(index, item) {
                let sl = startSl + index + 1;
                let statusBadge = item.is_deducted == 1 
                    ? '<span class="badge bg-success">Deducted</span>' 
                    : '<span class="badge bg-warning text-dark">Pending</span>';

                // Format Month (YYYY-MM to Month YYYY)
                let dateObj = new Date(item.advance_month + '-01');
                let monthName = dateObj.toLocaleString('default', { month: 'long', year: 'numeric' });

                // Disable buttons if deducted
                let btnDisabled = item.is_deducted == 1 ? 'disabled' : '';
                let btnClass = item.is_deducted == 1 ? 'btn-secondary' : 'btn-outline-danger btn-delete';
                let editClass = item.is_deducted == 1 ? 'btn-secondary' : 'btn-outline-info';

                html += `
                    <tr>
                        <td>${sl}</td>
                        <td>${new Date(item.date).toLocaleDateString('en-GB')}</td>
                        <td class="fw-bold">${item.employee ? item.employee.name : 'Unknown'}</td>
                        <td>${monthName}</td>
                        <td class="fw-bold text-dark">${parseFloat(item.amount).toLocaleString()}</td>
                        <td>${statusBadge}</td>
                        <td><small class="text-muted">${item.note ? item.note : ''}</small></td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="${item.is_deducted == 1 ? '#' : routes.edit(item.id)}" class="btn ${editClass} ${btnDisabled}" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button class="btn ${btnClass}" ${btnDisabled} data-id="${item.id}" title="Delete">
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

    // Pagination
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
            html += `<li class="page-item ${response.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="1">&laquo;</a></li>`;
            
            let start = Math.max(1, response.current_page - 2);
            let end = Math.min(response.last_page, response.current_page + 2);

            for (let i = start; i <= end; i++) {
                let active = (i === response.current_page) ? 'active' : '';
                html += `<li class="page-item ${active}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
            }

            html += `<li class="page-item ${response.current_page === response.last_page ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${response.last_page}">&raquo;</a></li>`;
        }
        $('#paginationLinks').html(html);
    }

    // Events
    $('#employeeFilter, #statusFilter, #monthFilter').on('change', function() {
        currentPage = 1;
        fetchData();
    });

    $('#searchInput').on('keyup', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            currentPage = 1;
            fetchData();
        }, 500);
    });

    $(document).on('click', '.page-link', function(e) {
        e.preventDefault();
        let page = $(this).data('page');
        if (page && page !== currentPage) {
            currentPage = page;
            fetchData();
        }
    });

    $(document).on('click', '.btn-delete', function() {
        let id = $(this).data('id');
        let url = routes.delete(id);

        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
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
                    success: function(res) {
                        Swal.fire('Deleted!', 'Record has been deleted.', 'success');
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