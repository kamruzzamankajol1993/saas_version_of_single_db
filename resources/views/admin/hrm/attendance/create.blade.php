@extends('admin.master.master')

@section('title', 'Mark Attendance')

@section('css')
    {{-- Select2 & Flatpickr CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <style>
        .form-label { font-weight: 600; color: #344767; }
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
            <h4 class="mb-0">Mark Attendance</h4>
            
            {{-- Back Button --}}
            @if(function_exists('tenant') && tenant('id'))
                <a href="{{ route('tenant.attendance.index', tenant('id')) }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            @else
                <a href="{{ route('attendance.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            @endif
        </div>

        {{-- Form Card --}}
        <div class="card shadow-sm">
            <div class="card-body">
                
                <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.attendance.store', tenant('id')) }}@else{{ route('attendance.store') }}@endif" method="POST">
                    @csrf
                    
                    <div class="row">
                        
                        {{-- 1. Employee Selection --}}
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Select Employee <span class="text-danger">*</span></label>
                            <select name="employee_id" class="form-select select2" required>
                                <option value="">Select Employee</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}" {{ old('employee_id') == $emp->id ? 'selected' : '' }}>
                                        {{ $emp->name }} ({{ $emp->phone }})
                                    </option>
                                @endforeach
                            </select>
                            @error('employee_id') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        {{-- 2. Date Selection (BD Time) --}}
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="text" name="date" class="form-control datepicker" 
                                   value="{{ old('date', \Carbon\Carbon::now('Asia/Dhaka')->format('Y-m-d')) }}" required>
                            @error('date') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        {{-- 3. Status --}}
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" id="statusSelect" required>
                                <option value="Present" selected>Present</option>
                                <option value="Absent">Absent</option>
                                <option value="Late">Late</option>
                                <option value="Leave">Leave</option>
                            </select>
                            @error('status') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        {{-- 4. Clock In Time (BD Time Default) --}}
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Clock In Time</label>
                            {{-- Default to Current BD Time --}}
                            <input type="text" name="clock_in" class="form-control timepicker" 
                                   value="{{ old('clock_in', \Carbon\Carbon::now('Asia/Dhaka')->format('H:i')) }}">
                        </div>

                        {{-- 5. Clock Out Time --}}
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Clock Out Time</label>
                            <input type="text" name="clock_out" class="form-control timepicker" 
                                   value="{{ old('clock_out') }}" placeholder="--:--">
                        </div>

                        {{-- 6. Note / Reason --}}
                        <div class="col-12 mb-3">
                            <label class="form-label">Note / Late Reason</label>
                            <textarea name="note" class="form-control" rows="3" placeholder="Any additional note...">{{ old('note') }}</textarea>
                        </div>

                        {{-- Submit --}}
                        <div class="col-12 mt-3">
                            <button type="submit" class="btn btn-primary px-5">
                                <i class="fas fa-save me-1"></i> Save Attendance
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
        // Init Select2
        $('.select2').select2({ placeholder: "Select an employee", allowClear: true });
        
        // Init Datepicker
        $(".datepicker").flatpickr({ 
            dateFormat: "Y-m-d",
            defaultDate: "{{ \Carbon\Carbon::now('Asia/Dhaka')->format('Y-m-d') }}"
        });

        // Init Timepicker
        $(".timepicker").flatpickr({
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
            time_24hr: true
        });

        // Optional: Disable Clock In/Out if Absent/Leave is selected
        $('#statusSelect').on('change', function() {
            let val = $(this).val();
            if(val === 'Absent' || val === 'Leave') {
                $('input[name="clock_in"], input[name="clock_out"]').prop('disabled', true).val('');
            } else {
                $('input[name="clock_in"], input[name="clock_out"]').prop('disabled', false);
            }
        });
    });
</script>
@endsection