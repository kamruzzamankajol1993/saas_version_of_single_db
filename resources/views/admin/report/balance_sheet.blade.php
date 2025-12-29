@extends('admin.master.master')

@section('title', 'Balance Sheet')

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        <h4 class="mb-4">Financial Balance Sheet</h4>

        <div class="row g-4 mb-4">
            {{-- Summary Cards --}}
            <div class="col-md-3">
                <div class="card bg-primary text-white h-100">
                    <div class="card-body">
                        <h6 class="text-white-50">Grand Total Balance</h6>
                        <h3>{{ number_format($grand_total, 2) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white h-100">
                    <div class="card-body">
                        <h6 class="text-white-50">Cash in Hand</h6>
                        <h3>{{ number_format($total_cash, 2) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white h-100">
                    <div class="card-body">
                        <h6 class="text-white-50">Bank Balance</h6>
                        <h3>{{ number_format($total_bank, 2) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-dark h-100">
                    <div class="card-body">
                        <h6 class="text-dark-50">Mobile Banking</h6>
                        <h3>{{ number_format($total_mobile, 2) }}</h3>
                    </div>
                </div>
            </div>
        </div>

        {{-- Detailed Table --}}
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">Account Wise Breakdown</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Account Name</th>
                            <th>Type</th>
                            <th>Bank/Provider</th>
                            <th>Account No</th>
                            <th class="text-end">Current Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($accounts as $acc)
                        <tr>
                            <td class="fw-bold">{{ $acc->name }}</td>
                            <td><span class="badge bg-secondary">{{ $acc->type }}</span></td>
                            <td>{{ $acc->bank_name ?? '-' }}</td>
                            <td>{{ $acc->account_number ?? '-' }}</td>
                            <td class="text-end fw-bold text-dark">{{ number_format($acc->balance, 2) }}</td>
                        </tr>
                        @endforeach
                        <tr class="bg-light fw-bold">
                            <td colspan="4" class="text-end">Total</td>
                            <td class="text-end">{{ number_format($grand_total, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>
@endsection