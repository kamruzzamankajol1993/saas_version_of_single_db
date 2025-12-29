@extends('admin.master.master')

@section('title', 'New Transaction')

@section('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .select2-container { width: 100% !important; }
        .select2-selection__rendered { line-height: 38px !important; }
        .select2-container .select2-selection--single { height: 42px !important; border: 1px solid #ced4da; }
        .select2-selection__arrow { height: 40px !important; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">New Transaction</h4>
            @if(function_exists('tenant') && tenant('id'))
                <a href="{{ route('tenant.transaction.index', tenant('id')) }}" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
            @else
                <a href="{{ route('transaction.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
            @endif
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.transaction.store', tenant('id')) }}@else{{ route('transaction.store') }}@endif" method="POST">
                    @csrf
                    
                    <div class="row g-3">
                        
                        {{-- 1. Date --}}
                        <div class="col-md-6">
                            <label class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="text" name="date" class="form-control datepicker" value="{{ date('Y-m-d') }}" required>
                        </div>

                        {{-- 2. Transaction Reason --}}
                        <div class="col-md-6">
                            <label class="form-label">Transaction Type <span class="text-danger">*</span></label>
                            <select name="reason" id="reasonSelect" class="form-select" required>
                                <option value="Deposit">Deposit (Add Money)</option>
                                <option value="Withdraw">Withdraw (Expense/Out)</option>
                                <option value="Transfer">Transfer (To another account)</option>
                            </select>
                        </div>

                        {{-- 3. Account (Source) --}}
                        <div class="col-md-6">
                            <label class="form-label" id="accountLabel">Account <span class="text-danger">*</span></label>
                            <select name="account_id" id="fromAccount" class="form-select select2" required>
                                <option value="">Select Account</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">
                                        {{ $acc->name }} (Bal: {{ $acc->balance }})
                                    </option>
                                @endforeach
                            </select>
                            @error('account_id') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        {{-- 4. Transfer To (Hidden initially) --}}
                        <div class="col-md-6" id="transferSection" style="display: none;">
                            <label class="form-label text-primary">Transfer To Account <span class="text-danger">*</span></label>
                            <select name="to_account_id" class="form-select select2">
                                <option value="">Select Destination Account</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">
                                        {{ $acc->name }} ({{ $acc->type }})
                                    </option>
                                @endforeach
                            </select>
                            @error('to_account_id') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        {{-- 5. Amount --}}
                        <div class="col-md-6">
                            <label class="form-label">Amount <span class="text-danger">*</span></label>
                            <input type="number" name="amount" class="form-control" placeholder="0.00" min="1" step="0.01" required>
                            @error('amount') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        {{-- 6. Note --}}
                        <div class="col-12">
                            <label class="form-label">Note / Description</label>
                            <textarea name="note" class="form-control" rows="2" placeholder="e.g., Sales Deposit, Electricity Bill..."></textarea>
                        </div>

                        <div class="col-12 mt-3">
                            <button type="submit" class="btn btn-primary px-5"><i class="fas fa-check-circle me-1"></i> Submit Transaction</button>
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
        $('.select2').select2({ placeholder: "Select Account", allowClear: true });
        $(".datepicker").flatpickr({ dateFormat: "Y-m-d", defaultDate: "today" });

        // Logic to show/hide Transfer Destination
        function toggleTransfer() {
            let reason = $('#reasonSelect').val();
            if(reason === 'Transfer') {
                $('#transferSection').fadeIn();
                $('#accountLabel').text('From Account');
            } else {
                $('#transferSection').hide();
                $('#accountLabel').text('Account');
                // Clear the 'To Account' selection to avoid validation issues if hidden
                $('select[name="to_account_id"]').val(null).trigger('change');
            }
        }

        // Run on load and change
        toggleTransfer();
        $('#reasonSelect').change(toggleTransfer);
    });
</script>
@endsection