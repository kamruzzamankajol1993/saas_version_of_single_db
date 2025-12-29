@extends('admin.master.master')

@section('title', 'Edit Employee')

@section('css')
    {{-- Select2 & Flatpickr CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <style>
        .form-label { font-weight: 600; color: #344767; }
        .image-preview {
            width: 150px;
            height: 150px;
            border: 2px dashed #ddd;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 10px;
            overflow: hidden;
            border-radius: 8px;
        }
        .image-preview img { width: 100%; height: 100%; object-fit: cover; }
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
            <h4 class="mb-0">Edit Employee: {{ $employee->name }}</h4>
            
            @if(function_exists('tenant') && tenant('id'))
                <a href="{{ route('tenant.employee.index', tenant('id')) }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            @else
                <a href="{{ route('employee.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            @endif
        </div>

        {{-- Form Card --}}
        <div class="card shadow-sm">
            <div class="card-body">
                
                <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.employee.update', [tenant('id'), $employee->id]) }}@else{{ route('employee.update', $employee->id) }}@endif" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        {{-- 1. Basic Info --}}
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $employee->name) }}" required>
                            @error('name') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $employee->phone) }}" required>
                            @error('phone') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $employee->email) }}">
                        </div>

                        {{-- 2. Job Info --}}
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Designation</label>
                            <select name="designation_id" class="form-select select2">
                                <option value="">Select Designation</option>
                                @foreach($designations as $des)
                                    <option value="{{ $des->id }}" {{ old('designation_id', $employee->designation_id) == $des->id ? 'selected' : '' }}>{{ $des->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Basic Salary</label>
                            <input type="number" name="salary" class="form-control" value="{{ old('salary', $employee->salary) }}" min="0" step="0.01">
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Joining Date</label>
                            <input type="text" name="joining_date" class="form-control datepicker" value="{{ old('joining_date', $employee->joining_date) }}">
                        </div>

                        {{-- 3. Additional Info --}}
                        <div class="col-md-4 mb-3">
                            <label class="form-label">NID / Passport No</label>
                            <input type="text" name="nid" class="form-control" value="{{ old('nid', $employee->nid) }}">
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Link System User</label>
                            <select name="user_id" class="form-select select2">
                                <option value="">No Linked User</option>
                                @foreach($users as $user)
                                    {{-- Show the user if it's assigned to THIS employee OR if it's not assigned to ANY employee --}}
                                    <option value="{{ $user->id }}" {{ old('user_id', $employee->user_id) == $user->id ? 'selected' : '' }}>{{ $user->name }} ({{ $user->email }})</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Currently linked: {{ $employee->user ? $employee->user->name : 'None' }}</small>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="1" {{ $employee->status == 1 ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ $employee->status == 0 ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>

                        {{-- 4. Address & Image --}}
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="4">{{ old('address', $employee->address) }}</textarea>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Profile Image</label>
                            <input type="file" name="image" class="form-control" onchange="previewImage(this)">
                            
                            <div class="d-flex mt-2">
                                {{-- Existing Image --}}
                                <div class="me-3 text-center">
                                    <small class="d-block mb-1">Current</small>
                                    @if($employee->image)
                                        <img src="{{ asset($employee->image) }}" class="rounded" width="80" height="80" style="object-fit: cover; border: 1px solid #ddd;">
                                    @else
                                        <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width: 80px; height: 80px; border: 1px solid #ddd;">
                                            <i class="fas fa-user text-muted"></i>
                                        </div>
                                    @endif
                                </div>

                                {{-- New Preview --}}
                                <div class="text-center">
                                    <small class="d-block mb-1">New Preview</small>
                                    <div class="image-preview" id="imgPreviewBox" style="width: 80px; height: 80px; margin-top: 0;">
                                        <span class="text-muted small" style="font-size: 0.6rem;">None</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mt-3">
                            <button type="submit" class="btn btn-primary px-5"><i class="fas fa-sync-alt me-1"></i> Update Employee</button>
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
        $('.select2').select2({ placeholder: "Select an option", allowClear: true });
        $(".datepicker").flatpickr({ dateFormat: "Y-m-d" });
    });

    function previewImage(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#imgPreviewBox').html('<img src="' + e.target.result + '" />');
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>
@endsection