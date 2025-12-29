@extends('admin.master.master')

@section('title', 'Add Advance Salary')

@section('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .select2-container { width: 100% !important; }
        .select2-selection__rendered { line-height: 38px !important; }
        .select2-container .select2-selection--single { height: 42px !important; border: 1px solid #ced4da; }
        .select2-selection__arrow { height: 40px !important; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        {{-- Header --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Add Advance Salary</h4>
            
            @if(function_exists('tenant') && tenant('id'))
                <a href="{{ route('tenant.advance-salary.index', tenant('id')) }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            @else
                <a href="{{ route('advance-salary.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            @endif
        </div>

        {{-- Form Card --}}
        <div class="card shadow-sm">
            <div class="card-body">
                
                <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.advance-salary.store', tenant('id')) }}@else{{ route('advance-salary.store') }}@endif" method="POST">
                    @csrf
                    
                    <div class="row g-3">
                        
                        {{-- 1. Employee --}}
                        <div class="col-md-6">
                            <label class="form-label">Employee <span class="text-danger">*</span></label>
                            <select name="employee_id" class="form-select select2" required>
                                <option value="">Select Employee</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}" {{ old('employee_id') == $emp->id ? 'selected' : '' }}>
                                        {{ $emp->name }} (Salary: {{ $emp->salary }})
                                    </option>
                                @endforeach
                            </select>
                            @error('employee_id') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        {{-- 2. Advance Month --}}
                        <div class="col-md-6">
                            <label class="form-label">Deduction Month <span class="text-danger">*</span></label>
                            <input type="month" name="advance_month" class="form-control" value="{{ old('advance_month', date('Y-m')) }}" required>
                            <small class="text-muted">Month from which this advance will be deducted.</small>
                            @error('advance_month') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        {{-- 3. Date Taken --}}
                        <div class="col-md-6">
                            <label class="form-label">Date Taken <span class="text-danger">*</span></label>
                            <input type="text" name="date" class="form-control datepicker" 
                                   value="{{ old('date', date('Y-m-d')) }}" required>
                            @error('date') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        {{-- 4. Amount --}}
                        <div class="col-md-6">
                            <label class="form-label">Amount <span class="text-danger">*</span></label>
                            <input type="number" name="amount" class="form-control" placeholder="Enter amount" 
                                   value="{{ old('amount') }}" min="1" step="0.01" required>
                            @error('amount') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        {{-- 5. Note --}}
                        <div class="col-12">
                            <label class="form-label">Note (Optional)</label>
                            <textarea name="note" class="form-control" rows="3" placeholder="Reason for advance...">{{ old('note') }}</textarea>
                        </div>

                        {{-- Submit --}}
                        <div class="col-12 mt-3">
                            <button type="submit" class="btn btn-primary px-5">
                                <i class="fas fa-save me-1"></i> Save Advance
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
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    $(document).ready(function() {
        $('.select2').select2({ placeholder: "Select an employee", allowClear: true });
        $(".datepicker").flatpickr({ dateFormat: "Y-m-d", defaultDate: "today" });
    });
</script>
@endsection