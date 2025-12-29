@extends('admin.master.master')
@section('title', 'Edit Pharmacy')
@section('css')
<style>
    .main-content { font-size: 0.9rem; }
    .form-label { font-weight: 500; color: #4a5568; }
    .form-text { font-size: 0.75rem; color: #6c757d; }
    .input-group-text { cursor: pointer; }
</style>
@endsection
@section('body')
<main class="main-content">
    <div class="container-fluid">
        <div class="mb-4">
            <h2>Edit Pharmacy: {{ $tenant->pharmacy_name ?? 'N/A' }}</h2>
        </div>
        <form action="{{ route('pharmacy-owner.update', $tenant->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row">
                @include('flash_message')
                
                <div class="col-md-7">
                    <div class="card mb-4">
                        <div class="card-header bg-light"><h5 class="mb-0">Details</h5></div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Pharmacy Name</label>
                                <input type="text" name="pharmacy_name" class="form-control" value="{{ $tenant->pharmacy_name ?? '' }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">URL Path</label>
                                <input type="text" class="form-control" value="{{ $tenant->id }}" disabled>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Owner Email</label>
                                    <input type="text" class="form-control" value="{{ $tenant->owner_email ?? '' }}" disabled>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Owner Phone</label>
                                    <input type="text" name="phone" class="form-control" value="{{ $tenant->owner_phone ?? '' }}" maxlength="11">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header bg-light"><h5 class="mb-0">Reset Password</h5></div>
                        <div class="card-body">
                            <div class="alert alert-info py-2"><small>Leave blank to keep current password.</small></div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">New Password</label>
                                    <div class="input-group">
                                        <input type="password" name="password" id="password" class="form-control" minlength="8">
                                        <span class="input-group-text" onclick="togglePass('password')"><i class="fa fa-eye"></i></span>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Confirm New Password</label>
                                    <div class="input-group">
                                        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control">
                                        <span class="input-group-text" onclick="togglePass('password_confirmation')"><i class="fa fa-eye"></i></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-5">
                    <div class="card mb-4">
                        <div class="card-header bg-light"><h5 class="mb-0">Subscription & Payment</h5></div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Change Plan</label>
                                <select name="plan_id" class="form-select" required>
                                    @foreach($plans as $plan)
                                        <option value="{{ $plan->id }}" {{ $tenant->subscription && $tenant->subscription->plan_id == $plan->id ? 'selected' : '' }}>
                                            {{ $plan->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            {{-- Allow manual status change --}}
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="active" {{ $tenant->subscription && $tenant->subscription->status == 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="on_trial" {{ $tenant->subscription && $tenant->subscription->status == 'on_trial' ? 'selected' : '' }}>On Trial</option>
                                    <option value="expired" {{ $tenant->subscription && $tenant->subscription->status == 'expired' ? 'selected' : '' }}>Expired</option>
                                </select>
                            </div>

                            <hr>
                            <h6>Latest Payment Log</h6>
                            <div class="mb-3">
                                <label class="form-label">Amount</label>
                                <input type="number" name="payment_amount" class="form-control" step="0.01"
                                       value="{{ $latestPayment ? $latestPayment->amount : '' }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Date</label>
                                {{-- HTML5 Date Picker --}}
                                <input type="date" name="payment_date" class="form-control"
                                       value="{{ $latestPayment && $latestPayment->payment_date ? $latestPayment->payment_date->format('Y-m-d') : '' }}">
                            </div>
                             <div class="mb-3">
                                <label class="form-label">Transaction ID / Note</label>
                                <input type="text" name="transaction_id" value="{{ $latestPayment ? $latestPayment->transaction_id : '' }}" class="form-control" value="{{ old('transaction_id') }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Method</label>
                                <select name="gateway" class="form-select">
                                    <option value="">Select Method</option>
                                    @php $currentGateway = $latestPayment->gateway ?? ''; @endphp
                                    <option value="cash" {{ $currentGateway == 'cash' ? 'selected' : '' }}>Cash</option>
                                    <option value="bkash" {{ $currentGateway == 'bkash' ? 'selected' : '' }}>Bkash</option>
                                    <option value="nagad" {{ $currentGateway == 'nagad' ? 'selected' : '' }}>Nagad</option>
                                    <option value="bank_transfer" {{ $currentGateway == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                    <option value="other" {{ $currentGateway == 'other' ? 'selected' : '' }}>Other</option>
                                </select>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">Update Pharmacy</button>
                        </div>
                    </div>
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
</script>
@endsection