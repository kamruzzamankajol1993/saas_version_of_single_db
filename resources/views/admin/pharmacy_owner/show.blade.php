@extends('admin.master.master')
@section('title', 'Pharmacy Details')
@section('css')
<style>
    .main-content { font-size: 0.9rem; }
    .card-header { font-weight: 600; background-color: #f8f9fa; }
    .list-group-item { border: none; padding: 0.75rem 0; border-bottom: 1px solid #f0f0f0; }
    .list-group-item:last-child { border-bottom: none; }
    .badge { font-size: 0.8rem; }
</style>
@endsection
@section('body')
<main class="main-content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            {{-- Direct access to pharmacy_name --}}
            <h2 class="mb-0">Pharmacy Details: {{ $tenant->pharmacy_name ?? 'N/A' }}</h2>
            <div>
                <a href="{{ route('pharmacy-owner.index') }}" class="btn btn-secondary me-2">Back to List</a>
                <a href="{{ route('pharmacy-owner.edit', $tenant->id) }}" class="btn btn-info text-white">Edit Pharmacy</a>
            </div>
        </div>

        <div class="row">
            {{-- Left Column: Basic Info --}}
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">General Information</div>
                    <div class="card-body">
                        <ul class="list-group">
                            <li class="list-group-item d-flex justify-content-between">
                                <strong>Pharmacy Name:</strong> 
                                <span>{{ $tenant->pharmacy_name ?? 'N/A' }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <strong>Unique ID (Path):</strong> <span class="text-primary">{{ $tenant->id }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <strong>Login URL:</strong> 
                                <a href="{{ url($tenant->id . '/login') }}" target="_blank">
                                    {{ url($tenant->id . '/login') }}
                                </a>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <strong>Joined Date:</strong> <span>{{ $tenant->created_at->format('d M Y, h:i A') }}</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">Owner Credentials</div>
                    <div class="card-body">
                        <ul class="list-group">
                            <li class="list-group-item d-flex justify-content-between">
                                <strong>Owner Name:</strong> <span>{{ $systemUser->name ?? 'N/A' }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <strong>Email:</strong> 
                                <span>{{ $tenant->owner_email ?? 'N/A' }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <strong>Phone:</strong> 
                                <span>{{ $tenant->owner_phone ?? 'N/A' }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Right Column: Subscription & Database --}}
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">Subscription Status</div>
                    <div class="card-body">
                        @if($tenant->subscription)
                            <div class="text-center mb-3">
                                <h4 class="mb-1 text-primary">{{ $tenant->subscription->plan->name }}</h4>
                                <span class="badge {{ $tenant->subscription->status == 'active' ? 'bg-success' : 'bg-warning text-dark' }}">
                                    {{ ucfirst($tenant->subscription->status == 'on_trial' ? 'On Trial' : $tenant->subscription->status) }}
                                </span>
                            </div>
                            <hr>
                            <ul class="list-group">
                                <li class="list-group-item d-flex justify-content-between">
                                    <strong>Started At:</strong> 
                                    <span>{{ $tenant->subscription->starts_at ? $tenant->subscription->starts_at->format('d M Y') : 'N/A' }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <strong>Expires At:</strong> 
                                    <span class="{{ $tenant->subscription->ends_at && $tenant->subscription->ends_at->isPast() ? 'text-danger fw-bold' : '' }}">
                                        {{ $tenant->subscription->ends_at ? $tenant->subscription->ends_at->format('d M Y') : 'Lifetime' }}
                                    </span>
                                </li>
                                @if($tenant->subscription->trial_ends_at && $tenant->subscription->status == 'on_trial')
                                <li class="list-group-item d-flex justify-content-between text-warning">
                                    <strong>Trial Ends:</strong> 
                                    <span>{{ $tenant->subscription->trial_ends_at->format('d M Y') }}</span>
                                </li>
                                @endif
                            </ul>
                        @else
                            <div class="alert alert-danger mb-0">No Active Subscription Found.</div>
                        @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">Technical Details</div>
                    <div class="card-body">
                        <ul class="list-group">
                            <li class="list-group-item d-flex justify-content-between">
                                <strong>Database Name:</strong> <code>{{ $tenant->tenancy_db_name }}</code>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <strong>Domain/Route:</strong> 
                                @foreach($tenant->domains as $domain)
                                    <span class="badge bg-secondary">{{ $domain->domain }}</span>
                                @endforeach
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        {{-- NEW: Payment History Section --}}
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Payment History</h5>
                        @if($tenant->subscription)
                        <span class="badge bg-secondary">Total Payments: {{ $tenant->subscription->payments->count() }}</span>
                        @endif
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Method (Gateway)</th>
                                        <th>Transaction ID</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if($tenant->subscription && $tenant->subscription->payments->count() > 0)
                                        @foreach($tenant->subscription->payments as $payment)
                                            <tr>
                                                <td>{{ $payment->payment_date ? $payment->payment_date->format('d M Y') : $payment->created_at->format('d M Y') }}</td>
                                                <td class="fw-bold">{{ number_format($payment->amount, 2) }} {{ $payment->currency }}</td>
                                                <td>{{ ucfirst($payment->gateway ?? 'N/A') }}</td>
                                                <td><small class="text-muted">{{ $payment->transaction_id ?? '-' }}</small></td>
                                                <td>
                                                    @if($payment->status == 'completed')
                                                        <span class="badge bg-success">Completed</span>
                                                    @elseif($payment->status == 'pending')
                                                        <span class="badge bg-warning text-dark">Pending</span>
                                                    @else
                                                        <span class="badge bg-danger">{{ ucfirst($payment->status) }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">No payment records found for this pharmacy.</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</main>
@endsection