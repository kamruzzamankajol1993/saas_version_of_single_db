@extends('admin.master.master')
@section('title', 'Create Plan')
@section('css')
<style>
    .main-content { font-size: 0.9rem; }
    .form-label { font-weight: 500; color: #4a5568; }
    .feature-item { padding: 10px; border: 1px solid #dee2e6; border-radius: 5px; margin-bottom: 10px; background: #fff; }
</style>
@endsection
@section('body')
<main class="main-content">
    <div class="container-fluid">
        <div class="mb-4">
            <h2>Create New Plan</h2>
        </div>
        <form action="{{ route('plan.store') }}" method="POST">
            @csrf
            <div class="row">
                <div class="col-md-7">
                    {{-- Basic Info --}}
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title mb-4">Plan Details</h5>
                            <div class="mb-3">
                                <label class="form-label">Plan Name</label>
                                <input type="text" name="name" class="form-control" placeholder="e.g. Gold Plan" required value="{{ old('name') }}">
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Price</label>
                                    <input type="number" name="price" class="form-control" step="0.01" required value="{{ old('price') }}">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Duration (Days)</label>
                                    <input type="number" name="duration_days" class="form-control" value="30" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
                            </div>
                        </div>
                    </div>

                    {{-- Features --}}
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Plan Features & Limits</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted small">Enter limits for each feature. Leave empty if not applicable.</p>
                            
                            @foreach($features as $feature)
                            <div class="feature-item d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="fw-bold">{{ $feature->name }}</span>
                                    <br>
                                    <small class="text-muted">Code: {{ $feature->code }}</small>
                                </div>
                                <div style="width: 200px;">
                                    @if($feature->type == 'limit')
                                        <input type="number" name="features[{{ $feature->id }}]" class="form-control form-control-sm" placeholder="e.g. 500">
                                    @else
                                        <select name="features[{{ $feature->id }}]" class="form-select form-select-sm">
                                            <option value="">Select</option>
                                            <option value="true">Yes (Enabled)</option>
                                            <option value="false">No (Disabled)</option>
                                        </select>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                            
                            @if($features->isEmpty())
                                <div class="alert alert-warning">No features found. Please run seeders or create features first.</div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-5">
                    {{-- Settings --}}
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title mb-4">Settings</h5>
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" checked>
                                <label class="form-check-label" for="is_active">Active Status</label>
                            </div>
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="is_popular" value="1" id="is_popular">
                                <label class="form-check-label" for="is_popular">Mark as Popular</label>
                            </div>
                            <hr>
                            <button type="submit" style="background-color: var(--primary-color); white-space: nowrap;" class="btn btn-primary w-100">Save Plan</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</main>
@endsection