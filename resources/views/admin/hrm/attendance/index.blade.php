@extends('admin.master.master')

@section('title', 'Attendance List')

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .table th { background-color: #f8f9fa; font-size: 0.85rem; font-weight: 600; }
        .table td { vertical-align: middle; font-size: 0.9rem; }
        .status-badge { font-size: 0.75rem; padding: 4px 8px; border-radius: 4px; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        {{-- Header --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Daily Attendance</h4>
            
            @if(function_exists('tenant') && tenant('id'))
                <a href="{{ route('tenant.attendance.create', tenant('id')) }}" class="btn btn-primary">
                    <i class="fas fa-clock me-1"></i> Mark Attendance
                </a>
            @else
                <a href="{{ route('attendance.create') }}" class="btn btn-primary">
                    <i class="fas fa-clock me-1"></i> Mark Attendance
                </a>
            @endif
        </div>

        {{-- Filters --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Date Range</label>
                        <input type="text" id="dateFilter" class="form-control" placeholder="Select Date">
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
                            <option value="Present">Present</option>
                            <option value="Absent">Absent</option>
                            <option value="Late">Late</option>
                            <option value="Leave">Leave</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Search</label>
                        <input type="text" id="searchInput" class="form-control" placeholder="Search name...">
                    </div>
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive position-relative">
                    {{-- Loader --}}
                    <div id="loader" class="text-center position-absolute w-100 h-100 bg-white" style="display: none; z-index: 10; opacity: 0.8; top:0;">
                        <div class="spinner-border text-primary mt-5" role="status"></div>
                    </div>

                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>SL</th>
                                <th>Date</th>
                                <th>Employee</th>
                                <th>Status</th>
                                {{-- Updated Headers for Clarity --}}
                                <th>Clock In (BD Time)</th>
                                <th>Clock Out (BD Time)</th>
                                <th>Note</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="attendanceTableBody">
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
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {

    // --- Init ---
    let currentPage = 1;
    let debounceTimer;

    // Date Picker
    $("#dateFilter").flatpickr({
        mode: "range",
        dateFormat: "Y-m-d",
        onClose: function(selectedDates, dateStr, instance) {
            currentPage = 1;
            fetchAttendances();
        }
    });

    // Dynamic Routes
    const routes = {
        data: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.attendance.data', tenant('id')) }}@else{{ route('ajax.attendance.data') }}@endif",
        edit: (id) => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.attendance.edit', [tenant('id'), ':id']) }}@else{{ route('attendance.edit', ':id') }}@endif".replace(':id', id),
        delete: (id) => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.attendance.destroy', [tenant('id'), ':id']) }}@else{{ route('attendance.destroy', ':id') }}@endif".replace(':id', id),
    };

    // --- 1. Fetch Data ---
    function fetchAttendances() {
        $('#loader').show();
        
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
                $('#attendanceTableBody').html('<tr><td colspan="8" class="text-center text-danger py-4">Failed to load data.</td></tr>');
                $('#loader').hide();
            }
        });
    }

    // --- 2. Render Table ---
    function renderTable(data, page, perPage) {
        let html = '';
        if (data.length === 0) {
            html = '<tr><td colspan="8" class="text-center text-muted py-4">No attendance records found.</td></tr>';
        } else {
            let startSl = (page - 1) * perPage; 
            
            $.each(data, function(index, item) {
                let sl = startSl + index + 1;
                
                let badgeClass = 'bg-secondary';
                if(item.status === 'Present') badgeClass = 'bg-success';
                else if(item.status === 'Absent') badgeClass = 'bg-danger';
                else if(item.status === 'Late') badgeClass = 'bg-warning text-dark';
                else if(item.status === 'Leave') badgeClass = 'bg-info text-white';

                // Clock Times
                let clockIn = item.clock_in ? formatTime(item.clock_in) : '-';
                let clockOut = item.clock_out ? formatTime(item.clock_out) : '-';

                html += `
                    <tr>
                        <td>${sl}</td>
                        <td>${new Date(item.date).toLocaleDateString('en-GB')}</td>
                        <td class="fw-bold text-dark">${item.employee ? item.employee.name : 'Unknown'}</td>
                        <td><span class="badge ${badgeClass} status-badge">${item.status}</span></td>
                        <td class="text-primary fw-bold">${clockIn}</td>
                        <td class="text-primary fw-bold">${clockOut}</td>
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
        $('#attendanceTableBody').html(html);
    }

    // --- 3. Pagination & Helpers ---
    function renderPagination(response) {
        // ... (Pagination logic remains same) ...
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

    // Helper: 24h to 12h Format with AM/PM
    function formatTime(timeString) {
        if(!timeString) return '-';
        // Expecting "HH:MM:SS" or "HH:MM"
        let parts = timeString.split(':');
        let H = parseInt(parts[0]);
        let M = parts[1];
        
        let h = (H % 12) || 12;
        let ampm = H < 12 ? " AM" : " PM";
        return h + ":" + M + ampm;
    }

    // --- 4. Events ---
    $('#employeeFilter, #statusFilter').on('change', function() {
        currentPage = 1;
        fetchAttendances();
    });

    $('#searchInput').on('keyup', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            currentPage = 1;
            fetchAttendances();
        }, 500);
    });

    $(document).on('click', '.page-link', function(e) {
        e.preventDefault();
        let page = $(this).data('page');
        if (page && page !== currentPage) {
            currentPage = page;
            fetchAttendances();
        }
    });

    $(document).on('click', '.btn-delete', function() {
        let id = $(this).data('id');
        let url = routes.delete(id);

        Swal.fire({
            title: 'Are you sure?',
            text: "This record will be deleted permanently!",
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
                        fetchAttendances();
                    },
                    error: function(err) {
                        Swal.fire('Error', 'Something went wrong.', 'error');
                    }
                });
            }
        });
    });

    // Initial Load
    fetchAttendances();
});
</script>
@endsection