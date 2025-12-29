@extends('admin.master.master')
@section('title', 'Edit Feature')
@section('css')
<style>
    /* --- Font & Layout Adjustments (Matching Product Module) --- */
    .main-content {
        font-size: 0.9rem; 
    }
    .main-content h2 { font-size: 1.6rem; }
    .main-content h5 { font-size: 1.1rem; }
    .main-content h6 { font-size: 0.95rem; }
    
    .form-control, .form-select, .btn {
        font-size: 0.875rem; /* Consistent font size */
    }
    .card-body, .card-header, .card-footer { padding: 1rem; }

    /* --- Beautiful Label Style --- */
    .form-label {
        font-weight: 500;
        color: #4a5568;
        margin-bottom: 0.35rem;
        font-size: 0.85rem;
        text-transform: capitalize;
    }
</style>
@endsection
@section('body')
<main class="main-content">
    <div class="container-fluid">
        <div class="mb-4">
            <h2>Edit Feature: {{ $feature->name }}</h2>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <form action="{{ route('feature.update', $feature->id) }}" method="POST">
                            @csrf
                            @method('PUT')
                            
                            {{-- Feature Name --}}
                            <div class="mb-3">
                                <label class="form-label">Feature Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" value="{{ old('name', $feature->name) }}" required>
                                <small class="text-muted" style="font-size: 0.75rem;">The descriptive name shown to customers.</small>
                                @error('name')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Feature Code --}}
                            <div class="mb-3">
                                <label class="form-label">Feature Code (Unique) <span class="text-danger">*</span></label>
                                <input type="text" name="code" class="form-control" value="{{ old('code', $feature->code) }}" required>
                                <small class="text-muted text-warning" style="font-size: 0.75rem;"><i class="fa fa-exclamation-triangle"></i> Warning: Changing this might break application logic if developers rely on the old code.</small>
                                @error('code')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Feature Type --}}
                            <div class="mb-4">
                                <label class="form-label">Value Type <span class="text-danger">*</span></label>
                                <select name="type" class="form-select" required>
                                    <option value="limit" {{ old('type', $feature->type) == 'limit' ? 'selected' : '' }}>Limit (Number) - e.g. 500 products</option>
                                    <option value="feature" {{ old('type', $feature->type) == 'feature' ? 'selected' : '' }}>Feature (Boolean) - e.g. Access to HR Module</option>
                                </select>
                                <small class="text-muted mt-2 d-block bg-light p-2 rounded border">
                                    <i data-feather="info" style="width: 14px; height: 14px; vertical-align: text-top;"></i> 
                                    <strong>Tip:</strong> Select <strong>Limit</strong> for quantitative items (Users, Products). 
                                    When creating a Plan, you can enter <strong>-1</strong> to represent <strong>"Unlimited"</strong>.
                                </small>
                                @error('type')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">Update Feature</button>
                                <a href="{{ route('feature.index') }}" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection