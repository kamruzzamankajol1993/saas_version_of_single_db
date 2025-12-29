@extends('admin.master.master')
@section('title', 'Create Payroll')
@section('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>.select2-container .select2-selection--single { height: 42px !important; border: 1px solid #ced4da; } .select2-selection__rendered { line-height: 38px !important; }</style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between mb-4">
            <h4>Create Payroll</h4>
            <a href="{{ function_exists('tenant') && tenant('id') ? route('tenant.payroll.index', tenant('id')) : route('payroll.index') }}" class="btn btn-secondary">Back</a>
        </div>
        <div class="card shadow-sm">
            <div class="card-body">
                <form action="{{ function_exists('tenant') && tenant('id') ? route('tenant.payroll.store', tenant('id')) : route('payroll.store') }}" method="POST">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Employee <span class="text-danger">*</span></label>
                            <select name="employee_id" id="employeeSelect" class="form-select select2" required>
                                <option value="">Select Employee</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}" data-salary="{{ $emp->salary }}">{{ $emp->name }} ({{ $emp->phone }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Salary Month <span class="text-danger">*</span></label>
                            <input type="month" name="salary_month" class="form-control" value="{{ date('Y-m') }}" required>
                        </div>
                        
                        {{-- Calculation Section --}}
                        <div class="col-md-3">
                            <label class="form-label">Basic Salary</label>
                            <input type="number" name="basic_salary" id="basic_salary" class="form-control calc" step="0.01" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-success">Bonus (+)</label>
                            <input type="number" name="bonus" id="bonus" class="form-control calc" value="0" step="0.01">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-success">Overtime (+)</label>
                            <input type="number" name="overtime_amount" id="overtime" class="form-control calc" value="0" step="0.01">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-danger">Advance (-)</label>
                            <input type="number" name="advance_deduction" id="advance" class="form-control calc" value="0" step="0.01">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-danger">Fine (-)</label>
                            <input type="number" name="fine_deduction" id="fine" class="form-control calc" value="0" step="0.01">
                        </div>
                        
                        <div class="col-md-9 text-end">
                            <label class="form-label d-block">&nbsp;</label>
                            <h4>Net Payable: <span id="netDisplay" class="text-primary">0.00</span></h4>
                            <input type="hidden" name="net_salary" id="net_salary">
                        </div>

                        <hr>
                        <div class="col-md-4">
                            <label class="form-label">Payment Date</label>
                            <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Method</label>
                            <select name="payment_method" class="form-select">
                                <option value="Cash">Cash</option>
                                <option value="Bank">Bank</option>
                                <option value="Mobile Banking">Mobile Banking</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="Paid">Paid</option>
                                <option value="Due">Due</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <textarea name="note" class="form-control" placeholder="Note..."></textarea>
                        </div>
                        <div class="col-12 mt-3">
                            <button type="submit" class="btn btn-primary px-5">Generate Payroll</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('.select2').select2();

    // 1. Auto Fill Basic Salary
    $('#employeeSelect').on('change', function() {
        let salary = $(this).find(':selected').data('salary') || 0;
        $('#basic_salary').val(salary);
        calculateNet();
    });

    // 2. Real-time Calculation
    $('.calc').on('input', calculateNet);

    function calculateNet() {
        let basic = parseFloat($('#basic_salary').val()) || 0;
        let bonus = parseFloat($('#bonus').val()) || 0;
        let overtime = parseFloat($('#overtime').val()) || 0;
        let advance = parseFloat($('#advance').val()) || 0;
        let fine = parseFloat($('#fine').val()) || 0;

        let net = (basic + bonus + overtime) - (advance + fine);
        
        $('#netDisplay').text(net.toFixed(2));
        $('#net_salary').val(net.toFixed(2));
    }
});
</script>
@endsection