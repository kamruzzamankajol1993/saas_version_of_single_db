@extends('admin.master.master')
@section('title', 'Add Pharmacy')
@section('css')
<style>
    .main-content { font-size: 0.9rem; }
    .form-label { font-weight: 500; color: #4a5568; }
    .form-text { font-size: 0.75rem; color: #6c757d; }
    .input-group-text { cursor: pointer; }
    .plan-type-selector {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        border: 1px solid #dee2e6;
        margin-bottom: 20px;
    }
</style>
@endsection
@section('body')
<main class="main-content">
    <div class="container-fluid">
        <div class="mb-4">
            <h2>Add New Pharmacy Owner</h2>
        </div>
        
        {{-- ADDED ID "createPharmacyForm" HERE --}}
        <form action="{{ route('pharmacy-owner.store') }}" method="POST" id="createPharmacyForm">
            @csrf
            <div class="row">
                @include('flash_message')
                
                {{-- Left Column --}}
                <div class="col-md-7">
                    <div class="card mb-4">
                        <div class="card-header bg-light"><h5 class="mb-0">Pharmacy Details</h5></div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Pharmacy Name <span class="text-danger">*</span></label>
                                <input type="text" name="pharmacy_name" class="form-control" required value="{{ old('pharmacy_name') }}">
                                <div class="form-text">The official business name of the pharmacy.</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">URL Path ID <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">{{ url('/') }}/</span>
                                    <input type="text" name="url_id" class="form-control" required placeholder="pharmacy1" value="{{ old('url_id') }}">
                                </div>
                                <div class="form-text">Unique identifier for the login URL. No spaces.</div>
                                @error('url_id') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header bg-light"><h5 class="mb-0">Owner & Security</h5></div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Owner Name <span class="text-danger">*</span></label>
                                    <input type="text" name="owner_name" class="form-control" required value="{{ old('owner_name') }}">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone <span class="text-danger">*</span></label>
                                    <input type="text" name="phone" class="form-control" required value="{{ old('phone') }}" maxlength="11">
                                    <div class="form-text">11 digit mobile number.</div>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control" required value="{{ old('email') }}">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" name="password" id="password" class="form-control" required minlength="8">
                                        <span class="input-group-text" onclick="togglePass('password')"><i class="fa fa-eye"></i></span>
                                    </div>
                                    <div class="form-text">Min 8 characters.</div>
                                    @error('password') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required>
                                        <span class="input-group-text" onclick="togglePass('password_confirmation')"><i class="fa fa-eye"></i></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right Column --}}
                <div class="col-md-5">
                    <div class="card mb-4">
                        <div class="card-header bg-light"><h5 class="mb-0">Subscription Plan</h5></div>
                        <div class="card-body">
                            <label class="form-label">Select Plan <span class="text-danger">*</span></label>
                            <select name="plan_id" class="form-select mb-3" required>
                                <option value="">Select a Plan</option>
                                @foreach($plans as $plan)
                                    <option value="{{ $plan->id }}">{{ $plan->name }} ({{ number_format($plan->price) }} BDT)</option>
                                @endforeach
                            </select>

                            <div class="plan-type-selector">
                                <label class="form-label d-block mb-2">Subscription Type <span class="text-danger">*</span></label>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="subscription_type" id="type_trial" value="trial" checked>
                                    <label class="form-check-label" for="type_trial">Free Trial (15 Days)</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="subscription_type" id="type_paid" value="paid">
                                    <label class="form-check-label" for="type_paid">Direct Purchase</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4" id="paymentCard" style="display: none;">
                        <div class="card-header bg-light"><h5 class="mb-0">Initial Payment Log</h5></div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Payment Amount <span class="text-danger">*</span></label>
                                <input type="number" name="payment_amount" id="payment_amount" class="form-control" value="{{ old('payment_amount') }}" step="0.01">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" id="payment_date" class="form-control" value="{{ old('payment_date', date('Y-m-d')) }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                                <select name="gateway" id="gateway" class="form-select">
                                    <option value="cash">Cash</option>
                                    <option value="bkash">Bkash</option>
                                    <option value="nagad">Nagad</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Transaction ID / Note</label>
                                <input type="text" name="transaction_id" class="form-control" value="{{ old('transaction_id') }}">
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100"><i class="fa fa-check-circle"></i> Create Pharmacy</button>
                </div>
            </div>
        </form>
    </div>
</main>
@endsection

@section('script')
<script>
    function togglePass(id) {
        var input = document.getElementById(id);
        input.type = (input.type === "password") ? "text" : "password";
    }

    $(document).ready(function() {
        // Toggle Payment Fields
        function togglePaymentFields() {
            if ($('#type_paid').is(':checked')) {
                $('#paymentCard').slideDown();
                $('#payment_amount, #payment_date, #gateway').prop('required', true);
            } else {
                $('#paymentCard').slideUp();
                $('#payment_amount, #payment_date, #gateway').prop('required', false);
            }
        }
        $('input[name="subscription_type"]').change(togglePaymentFields);
        togglePaymentFields(); 

        // --- NEW: Intercept Form Submit to show SweetAlert ---
        $('#createPharmacyForm').on('submit', function(e) {
            e.preventDefault(); // Stop immediate submission
            
            var form = this;

            // Check HTML5 Validation (Required fields, types, etc.)
            if (form.checkValidity() === false) {
                e.stopPropagation();
                form.classList.add('was-validated'); // Bootstrap styling
                return; // Stop if invalid
            }

            // Show Loading Alert
            Swal.fire({
                title: 'Processing...',
                text: 'Please wait, the entire process will take 5-10 minutes to complete. Once the submit is complete you will be redirected to the list page.',
                icon: 'info',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false, // Hide button
                didOpen: () => {
                    Swal.showLoading(); // Show Spinner
                }
            });

            // Submit the form normally after showing alert
            // We use standard DOM submit to bypass the jQuery event handler loop
            form.submit();
        });
    });
</script>
@endsection