@extends('admin.master.master')

@section('title', 'Edit Expense')

@section('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>.select2-container .select2-selection--single { height: 42px; border: 1px solid #ced4da; } .select2-selection__rendered { line-height: 40px; }</style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Edit Expense</h4>
            <a href="{{ function_exists('tenant') && tenant('id') ? route('tenant.expense.index', tenant('id')) : route('expense.index') }}" class="btn btn-secondary">Back</a>
        </div>

        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle me-2"></i> 
            <strong>Warning:</strong> Updating this expense will reverse the previous transaction (refund the old account) and deduct the new amount from the selected account.
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.expense.update', [tenant('id'), $expense->id]) }}@else{{ route('expense.update', $expense->id) }}@endif" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Expense Date <span class="text-danger">*</span></label>
                            <input type="text" name="date" class="form-control datepicker" value="{{ $expense->date }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="expense_category_id" class="form-select select2" required>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ $expense->expense_category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Paid From Account <span class="text-danger">*</span></label>
                            <select name="account_id" class="form-select select2" required>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ $expense->account_id == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->name }} (Bal: {{ $acc->balance }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Amount <span class="text-danger">*</span></label>
                            <input type="number" name="amount" class="form-control" step="0.01" min="1" value="{{ $expense->amount }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Reference No</label>
                            <input type="text" name="reference_no" class="form-control" value="{{ $expense->reference_no }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Note</label>
                            <textarea name="note" class="form-control" rows="2">{{ $expense->note }}</textarea>
                        </div>
                        <div class="col-12 mt-3">
                            <button type="submit" class="btn btn-primary px-5">Update Expense</button>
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
        $('.select2').select2();
        $(".datepicker").flatpickr({ dateFormat: "Y-m-d" });
    });
</script>
@endsection