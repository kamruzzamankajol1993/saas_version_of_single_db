@extends('admin.master.master')
@section('title', 'Create Feature')
@section('css')
<style>
    .main-content { font-size: 0.9rem; }
    .form-label { font-weight: 500; color: #4a5568; }
    .card-body { padding: 1.5rem; }
</style>
@endsection
@section('body')
<main class="main-content">
    <div class="container-fluid">
        <div class="mb-4">
            <h2>Create New Feature</h2>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <form action="{{ route('feature.store') }}" method="POST">
                            @csrf
                            
                            {{-- Feature Name --}}
                            <div class="mb-3">
                                <label class="form-label">Feature Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" placeholder="e.g. Max Users" required value="{{ old('name') }}">
                                <small class="text-muted">The descriptive name shown to customers.</small>
                                @error('name')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Feature Code --}}
                            <div class="mb-3">
                                <label class="form-label">Feature Code (Unique) <span class="text-danger">*</span></label>
                                <input type="text" name="code" class="form-control" placeholder="e.g. max_users" required value="{{ old('code') }}">
                                <small class="text-muted">Used by developers in code. Use snake_case (e.g., <code>max_products</code>).</small>
                                @error('code')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Feature Type --}}
                            <div class="mb-4">
                                <label class="form-label">Value Type <span class="text-danger">*</span></label>
                                <select name="type" class="form-select" required>
                                    <option value="" disabled selected>Select Type</option>
                                    <option value="limit" {{ old('type') == 'limit' ? 'selected' : '' }}>Limit (Number) - e.g. 500 products</option>
                                    <option value="feature" {{ old('type') == 'feature' ? 'selected' : '' }}>Feature (Boolean) - e.g. Access to HR Module</option>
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
                                <button type="submit" class="btn btn-primary">Save Feature</button>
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