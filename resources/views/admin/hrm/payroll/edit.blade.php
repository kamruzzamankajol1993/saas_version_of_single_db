@extends('admin.master.master')

@section('title', 'Edit Payroll')

@section('css')
    {{-- Select2 & Flatpickr CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <style>
        .form-label { font-weight: 600; color: #344767; }
        .calc { font-weight: 500; }
        /* Readonly inputs look slightly different */
        input[readonly], select[disabled] { background-color: #e9ecef; cursor: not-allowed; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        {{-- Header --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Edit Payroll</h4>
            
            {{-- Back Button --}}
            @if(function_exists('tenant') && tenant('id'))
                <a href="{{ route('tenant.payroll.index', tenant('id')) }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            @else
                <a href="{{ route('payroll.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            @endif
        </div>

        {{-- Form Card --}}
        <div class="card shadow-sm">
            <div class="card-body">
                
                <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.payroll.update', [tenant('id'), $payroll->id]) }}@else{{ route('payroll.update', $payroll->id) }}@endif" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row g-3">
                        
                        {{-- 1. Locked Info (Employee & Month) --}}
                        <div class="col-md-6">
                            <label class="form-label">Employee</label>
                            <input type="text" class="form-control" value="{{ $payroll->employee->name }} ({{ $payroll->employee->phone }})" readonly>
                            <small class="text-muted">Employee cannot be changed in edit mode.</small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Salary Month</label>
                            <input type="month" class="form-control" value="{{ $payroll->salary_month }}" readonly>
                        </div>

                        <hr>

                        {{-- 2. Calculation Section --}}
                        <div class="col-md-3">
                            <label class="form-label">Basic Salary <span class="text-danger">*</span></label>
                            <input type="number" name="basic_salary" id="basic_salary" class="form-control calc" 
                                   value="{{ old('basic_salary', $payroll->basic_salary) }}" step="0.01" required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label text-success">Bonus (+)</label>
                            <input type="number" name="bonus" id="bonus" class="form-control calc" 
                                   value="{{ old('bonus', $payroll->bonus) }}" step="0.01">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label text-success">Overtime (+)</label>
                            <input type="number" name="overtime_amount" id="overtime" class="form-control calc" 
                                   value="{{ old('overtime_amount', $payroll->overtime_amount) }}" step="0.01">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label text-danger">Advance (-)</label>
                            <input type="number" name="advance_deduction" id="advance" class="form-control calc" 
                                   value="{{ old('advance_deduction', $payroll->advance_deduction) }}" step="0.01">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label text-danger">Fine / Deduction (-)</label>
                            <input type="number" name="fine_deduction" id="fine" class="form-control calc" 
                                   value="{{ old('fine_deduction', $payroll->fine_deduction) }}" step="0.01">
                        </div>
                        
                        {{-- Net Payable Display --}}
                        <div class="col-md-9 text-end">
                            <label class="form-label d-block">&nbsp;</label>
                            <h4>Net Payable: <span id="netDisplay" class="text-primary">{{ number_format($payroll->net_salary, 2) }}</span></h4>
                            {{-- Hidden input to store the calculated value --}}
                            <input type="hidden" name="net_salary" id="net_salary" value="{{ $payroll->net_salary }}">
                        </div>

                        <hr>

                        {{-- 3. Payment Info --}}
                        <div class="col-md-4">
                            <label class="form-label">Payment Date</label>
                            <input type="date" name="payment_date" class="form-control" 
                                   value="{{ old('payment_date', $payroll->payment_date) }}">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Payment Method</label>
                            <select name="payment_method" class="form-select">
                                <option value="Cash" {{ $payroll->payment_method == 'Cash' ? 'selected' : '' }}>Cash</option>
                                <option value="Bank" {{ $payroll->payment_method == 'Bank' ? 'selected' : '' }}>Bank</option>
                                <option value="Mobile Banking" {{ $payroll->payment_method == 'Mobile Banking' ? 'selected' : '' }}>Mobile Banking</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="Paid" {{ $payroll->status == 'Paid' ? 'selected' : '' }}>Paid</option>
                                <option value="Due" {{ $payroll->status == 'Due' ? 'selected' : '' }}>Due</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Note</label>
                            <textarea name="note" class="form-control" rows="2" placeholder="Any additional note...">{{ old('note', $payroll->note) }}</textarea>
                        </div>

                        {{-- Submit Button --}}
                        <div class="col-12 mt-3">
                            <button type="submit" class="btn btn-primary px-5">
                                <i class="fas fa-sync-alt me-1"></i> Update Payroll
                            </button>
                        </div>

                    </div>
                </form>
            </div>
        </div>
    </div>
</main>
@endsection

@section('script')
<script>
    $(document).ready(function() {
        
        // Calculation Function
        function calculateNet() {
            let basic = parseFloat($('#basic_salary').val()) || 0;
            let bonus = parseFloat($('#bonus').val()) || 0;
            let overtime = parseFloat($('#overtime').val()) || 0;
            let advance = parseFloat($('#advance').val()) || 0;
            let fine = parseFloat($('#fine').val()) || 0;

            // Formula: (Basic + Bonus + Overtime) - (Advance + Fine)
            let net = (basic + bonus + overtime) - (advance + fine);
            
            // Update UI
            $('#netDisplay').text(net.toFixed(2));
            $('#net_salary').val(net.toFixed(2));
        }

        // Trigger calculation on any input change
        $('.calc').on('input', calculateNet);

        // Run once on load to ensure consistency
        calculateNet();
    });
</script>
@endsection