@extends('admin.master.master')

@section('title', 'Payroll List')

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Payroll Management</h4>
            @if(function_exists('tenant') && tenant('id'))
                <a href="{{ route('tenant.payroll.create', tenant('id')) }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Create Payroll</a>
            @else
                <a href="{{ route('payroll.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Create Payroll</a>
            @endif
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <input type="month" id="monthFilter" class="form-control" placeholder="Select Month">
                    </div>
                    <div class="col-md-3">
                        <select id="employeeFilter" class="form-select">
                            <option value="">All Employees</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="statusFilter" class="form-select">
                            <option value="">All Status</option>
                            <option value="Paid">Paid</option>
                            <option value="Due">Due</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="text" id="searchInput" class="form-control" placeholder="Search...">
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <div id="loader" class="text-center p-5" style="display: none;"><div class="spinner-border text-primary"></div></div>
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>SL</th>
                                <th>Month</th>
                                <th>Employee</th>
                                <th>Basic</th>
                                <th>Additions</th>
                                <th>Deductions</th>
                                <th>Net Salary</th>
                                <th>Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="payrollTableBody"></tbody>
                    </table>
                </div>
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    let currentPage = 1;
    const routes = {
        data: "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.payroll.data', tenant('id')) }}@else{{ route('ajax.payroll.data') }}@endif",
        edit: (id) => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.payroll.edit', [tenant('id'), ':id']) }}@else{{ route('payroll.edit', ':id') }}@endif".replace(':id', id),
        delete: (id) => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.payroll.destroy', [tenant('id'), ':id']) }}@else{{ route('payroll.destroy', ':id') }}@endif".replace(':id', id),
        print: (id) => "@if(function_exists('tenant') && tenant('id')){{ route('tenant.payroll.payslip', [tenant('id'), ':id']) }}@else{{ route('payroll.payslip', ':id') }}@endif".replace(':id', id),
    };

    function fetchPayroll() {
        $('#loader').show();
        $.ajax({
            url: routes.data,
            type: "GET",
            data: {
                page: currentPage,
                month: $('#monthFilter').val(),
                employee_id: $('#employeeFilter').val(),
                status: $('#statusFilter').val(),
                search: $('#searchInput').val()
            },
            success: function(response) {
                renderTable(response.data, response.current_page, response.per_page || 10);
                renderPagination(response);
                $('#loader').hide();
            }
        });
    }

    function renderTable(data, page, perPage) {
        let html = '';
        if (data.length === 0) {
            html = '<tr><td colspan="9" class="text-center py-4 text-muted">No records found.</td></tr>';
        } else {
            let startSl = (page - 1) * perPage;
            $.each(data, function(index, item) {
                let sl = startSl + index + 1;
                let additions = (parseFloat(item.bonus) + parseFloat(item.overtime_amount)).toFixed(2);
                let deductions = (parseFloat(item.advance_deduction) + parseFloat(item.fine_deduction)).toFixed(2);
                let badge = item.status == 'Paid' ? 'bg-success' : 'bg-warning text-dark';
                
                html += `<tr>
                    <td>${sl}</td>
                    <td>${item.salary_month}</td>
                    <td class="fw-bold">${item.employee ? item.employee.name : 'Unknown'}</td>
                    <td>${Number(item.basic_salary).toLocaleString()}</td>
                    <td class="text-success">+${Number(additions).toLocaleString()}</td>
                    <td class="text-danger">-${Number(deductions).toLocaleString()}</td>
                    <td class="fw-bold text-dark">${Number(item.net_salary).toLocaleString()}</td>
                    <td><span class="badge ${badge}">${item.status}</span></td>
                    <td class="text-center">
                        {{-- Print Button (New) --}}
            <a href="${routes.print(item.id)}" target="_blank" class="btn btn-secondary" title="Print Payslip">
                <i class="fas fa-print"></i>
            </a>
                        <a href="${routes.edit(item.id)}" class="btn btn-sm btn-outline-info"><i class="fas fa-edit"></i></a>
                        <button class="btn btn-sm btn-outline-danger btn-delete" data-id="${item.id}"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>`;
            });
        }
        $('#payrollTableBody').html(html);
    }

    // Pagination Logic (Same as before)
    function renderPagination(response) { /* ... Use same pagination logic as Attendance ... */ }

    // Events
    $('#monthFilter, #employeeFilter, #statusFilter').change(() => { currentPage = 1; fetchPayroll(); });
    $('#searchInput').keyup(() => { setTimeout(() => { currentPage = 1; fetchPayroll(); }, 500); });
    $(document).on('click', '.btn-delete', function() {
        let id = $(this).data('id');
        Swal.fire({
            title: 'Delete Payroll?', text: "Use with caution!", icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: routes.delete(id), type: 'DELETE', data: { _token: "{{ csrf_token() }}" },
                    success: function() { Swal.fire('Deleted!', '', 'success'); fetchPayroll(); }
                });
            }
        });
    });

    fetchPayroll();
});
</script>
@endsection