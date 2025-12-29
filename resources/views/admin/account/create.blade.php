@extends('admin.master.master')

@section('title', 'Add Account')

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Add New Account</h4>
            @if(function_exists('tenant') && tenant('id'))
                <a href="{{ route('tenant.account.index', tenant('id')) }}" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
            @else
                <a href="{{ route('account.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
            @endif
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.account.store', tenant('id')) }}@else{{ route('account.store') }}@endif" method="POST">
                    @csrf
                    
                    <div class="row g-3">
                        {{-- Name --}}
                        <div class="col-md-6">
                            <label class="form-label">Account Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g., Office Cash, DBBL Main" required value="{{ old('name') }}">
                        </div>

                        {{-- Type --}}
                        <div class="col-md-6">
                            <label class="form-label">Account Type <span class="text-danger">*</span></label>
                            <select name="type" id="typeSelect" class="form-select" required>
                                <option value="Cash">Cash</option>
                                <option value="Bank">Bank Account</option>
                                <option value="Mobile Banking">Mobile Banking (Bkash/Nagad/Rocket)</option>
                            </select>
                        </div>

                        {{-- Bank Details (Hidden for Cash) --}}
                        <div class="col-md-6 bank-details" style="display: none;">
                            <label class="form-label">Bank/Provider Name</label>
                            <input type="text" name="bank_name" class="form-control" placeholder="e.g., Islami Bank, Bkash" value="{{ old('bank_name') }}">
                        </div>

                        <div class="col-md-6 bank-details" style="display: none;">
                            <label class="form-label">Account Number</label>
                            <input type="text" name="account_number" class="form-control" placeholder="Account or Mobile Number" value="{{ old('account_number') }}">
                        </div>

                        {{-- Opening Balance --}}
                        <div class="col-md-6">
                            <label class="form-label">Opening Balance</label>
                            <input type="number" name="opening_balance" class="form-control" step="0.01" value="{{ old('opening_balance', 0) }}">
                        </div>

                        {{-- Status --}}
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>

                        {{-- Note --}}
                        <div class="col-12">
                            <label class="form-label">Note</label>
                            <textarea name="note" class="form-control" rows="2">{{ old('note') }}</textarea>
                        </div>

                        <div class="col-12 mt-3">
                            <button type="submit" class="btn btn-primary px-5"><i class="fas fa-save me-1"></i> Create Account</button>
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
        
        // Run on load and change
        toggleBankDetails();
        $('#typeSelect').change(toggleBankDetails);
    });
</script>
@endsection