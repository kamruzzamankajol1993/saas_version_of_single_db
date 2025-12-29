@extends('admin.master.master')
@section('title', 'Edit Report')
@section('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        <h4>Edit Report</h4>
        
        <div class="card shadow-sm">
            <div class="card-body">
                <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.damage-lost.update', [tenant('id'), $damageLost->id]) }}@else{{ route('damage-lost.update', $damageLost->id) }}@endif" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Product <span class="text-danger">*</span></label>
                            <select name="product_id" id="product_id" class="form-select" required>
                                {{-- Pre-select existing product --}}
                                <option value="{{ $damageLost->product_id }}" selected>
                                    {{ $damageLost->product->product_name }} ({{ $damageLost->product->product_code }})
                                </option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Quantity <span class="text-danger">*</span></label>
                            <input type="number" name="quantity" class="form-control" min="1" value="{{ $damageLost->quantity }}" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Type <span class="text-danger">*</span></label>
                            <div class="mt-2">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="type" id="damaged" value="damaged" {{ $damageLost->type == 'damaged' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="damaged">Damaged</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="type" id="lost" value="lost" {{ $damageLost->type == 'lost' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="lost">Lost</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Date <span class="text-danger">*</span></label>
                            <input type="text" name="date" class="form-control datepicker" value="{{ $damageLost->date->format('Y-m-d') }}" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Note</label>
                        <textarea name="note" class="form-control" rows="3">{{ $damageLost->note }}</textarea>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">Update Report</button>
                        <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.damage-lost.index', tenant('id')) }}@else{{ route('damage-lost.index') }}@endif" class="btn btn-secondary ms-2">Cancel</a>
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
    $(".datepicker").flatpickr({ dateFormat: "Y-m-d" });

    // AJAX Product Search
    let searchUrl = "@if(function_exists('tenant') && tenant('id')){{ route('tenant.ajax.damage-lost.search', tenant('id')) }}@else{{ route('ajax.damage-lost.search') }}@endif";

    $('#product_id').select2({
        placeholder: "Type to search for a product",
        allowClear: true,
        ajax: {
            url: searchUrl,
            dataType: 'json',
            delay: 250,
            data: function (params) { return { term: params.term }; },
            processResults: function (data) { return { results: data.results }; },
            cache: true
        }
    });
});
</script>
@endsection