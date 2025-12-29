@extends('admin.master.master')

@section('title', 'Edit Attendance')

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
            <h4 class="mb-0">Edit Attendance</h4>
            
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
                
                <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.attendance.update', [tenant('id'), $attendance->id]) }}@else{{ route('attendance.update', $attendance->id) }}@endif" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        
                        {{-- 1. Employee Selection --}}
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Employee <span class="text-danger">*</span></label>
                            <select name="employee_id" class="form-select select2" required>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}" {{ $attendance->employee_id == $emp->id ? 'selected' : '' }}>
                                        {{ $emp->name }} ({{ $emp->phone }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- 2. Date Selection --}}
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="text" name="date" class="form-control datepicker" 
                                   value="{{ old('date', $attendance->date) }}" required>
                        </div>

                        {{-- 3. Status Selection --}}
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" id="statusSelect" required>
                                <option value="Present" {{ $attendance->status == 'Present' ? 'selected' : '' }}>Present</option>
                                <option value="Absent" {{ $attendance->status == 'Absent' ? 'selected' : '' }}>Absent</option>
                                <option value="Late" {{ $attendance->status == 'Late' ? 'selected' : '' }}>Late</option>
                                <option value="Leave" {{ $attendance->status == 'Leave' ? 'selected' : '' }}>Leave</option>
                            </select>
                        </div>

                        {{-- 4. Clock In Time --}}
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Clock In Time</label>
                            <input type="text" name="clock_in" class="form-control timepicker" 
                                   value="{{ old('clock_in', $attendance->clock_in ? \Carbon\Carbon::parse($attendance->clock_in)->format('H:i') : '') }}"
                                   placeholder="--:--">
                        </div>

                        {{-- 5. Clock Out Time --}}
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Clock Out Time</label>
                            <input type="text" name="clock_out" class="form-control timepicker" 
                                   value="{{ old('clock_out', $attendance->clock_out ? \Carbon\Carbon::parse($attendance->clock_out)->format('H:i') : '') }}"
                                   placeholder="--:--">
                        </div>

                        {{-- 6. Note / Reason --}}
                        <div class="col-12 mb-3">
                            <label class="form-label">Note / Late Reason</label>
                            <textarea name="note" class="form-control" rows="3">{{ old('note', $attendance->note) }}</textarea>
                        </div>

                        {{-- Submit Button --}}
                        <div class="col-12 mt-3">
                            <button type="submit" class="btn btn-primary px-5">
                                <i class="fas fa-sync-alt me-1"></i> Update Attendance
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
            dateFormat: "Y-m-d"
        });

        // Init Timepicker
        $(".timepicker").flatpickr({
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
            time_24hr: true
        });

        // Toggle Time Inputs based on Status
        function toggleTimes() {
            let val = $('#statusSelect').val();
            if(val === 'Absent' || val === 'Leave') {
                $('input[name="clock_in"], input[name="clock_out"]').prop('disabled', true);
            } else {
                $('input[name="clock_in"], input[name="clock_out"]').prop('disabled', false);
            }
        }

        // Run on load and on change
        toggleTimes();
        $('#statusSelect').on('change', toggleTimes);
    });
</script>
@endsection