@extends('admin.master.master')

@section('title', 'Edit Account')

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Edit Account</h4>
            @if(function_exists('tenant') && tenant('id'))
                <a href="{{ route('tenant.account.index', tenant('id')) }}" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
            @else
                <a href="{{ route('account.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
            @endif
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.account.update', [tenant('id'), $account->id]) }}@else{{ route('account.update', $account->id) }}@endif" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Account Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $account->name) }}" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Account Type <span class="text-danger">*</span></label>
                            <select name="type" id="typeSelect" class="form-select" required>
                                <option value="Cash" {{ $account->type == 'Cash' ? 'selected' : '' }}>Cash</option>
                                <option value="Bank" {{ $account->type == 'Bank' ? 'selected' : '' }}>Bank Account</option>
                                <option value="Mobile Banking" {{ $account->type == 'Mobile Banking' ? 'selected' : '' }}>Mobile Banking</option>
                            </select>
                        </div>

                        <div class="col-md-6 bank-details">
                            <label class="form-label">Bank/Provider Name</label>
                            <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $account->bank_name) }}">
                        </div>

                        <div class="col-md-6 bank-details">
                            <label class="form-label">Account Number</label>
                            <input type="text" name="account_number" class="form-control" value="{{ old('account_number', $account->account_number) }}">
                        </div>

                        {{-- Opening Balance is Read-only in Edit mode for safety --}}
                        <div class="col-md-6">
                            <label class="form-label">Opening Balance (Locked)</label>
                            <input type="number" class="form-control bg-light" value="{{ $account->opening_balance }}" readonly>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Current Balance (Read Only)</label>
                            <input type="text" class="form-control bg-light fw-bold text-primary" value="{{ number_format($account->balance, 2) }}" readonly>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="1" {{ $account->status == 1 ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ $account->status == 0 ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Note</label>
                            <textarea name="note" class="form-control" rows="2">{{ old('note', $account->note) }}</textarea>
                        </div>

                        <div class="col-12 mt-3">
                            <button type="submit" class="btn btn-primary px-5"><i class="fas fa-sync-alt me-1"></i> Update Account</button>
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
        function toggleBankDetails() {
            let type = $('#typeSelect').val();
            if(type === 'Cash') {
                $('.bank-details').hide();
            } else {
                $('.bank-details').show();
            }
        }
        
        toggleBankDetails();
        $('#typeSelect').change(toggleBankDetails);
    });
</script>
@endsection