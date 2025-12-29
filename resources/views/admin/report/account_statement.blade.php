@extends('admin.master.master')

@section('title', 'Account Statement')

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        <h4>Account Statement (Ledger)</h4>

        {{-- Filter Form --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label>Select Account</label>
                            <select name="account_id" class="form-select select2" required>
                                <option value="">Select Account</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ request('account_id') == $acc->id ? 'selected' : '' }}>{{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label>Start Date</label>
                            <input type="text" name="start_date" class="form-control datepicker" value="{{ request('start_date', date('Y-m-01')) }}">
                        </div>
                        <div class="col-md-3">
                            <label>End Date</label>
                            <input type="text" name="end_date" class="form-control datepicker" value="{{ request('end_date', date('Y-m-d')) }}">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Show</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if(request('account_id') && $account)
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between">
                <div>
                    <h5 class="mb-0">{{ $account->name }}</h5>
                    <small class="text-muted">{{ $account->bank_name }} - {{ $account->account_number }}</small>
                </div>
                <button onclick="window.print()" class="btn btn-sm btn-outline-secondary d-print-none"><i class="fas fa-print"></i> Print</button>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Date</th>
                            <th>Description / Note</th>
                            <th class="text-end text-success">Credit (In)</th>
                            <th class="text-end text-danger">Debit (Out)</th>
                            <th class="text-end">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Opening Balance Row --}}
                        <tr class="bg-light">
                            <td colspan="4" class="text-end fw-bold">Opening Balance (Before {{ request('start_date') }})</td>
                            <td class="text-end fw-bold">{{ number_format($opening_balance, 2) }}</td>
                        </tr>

                        @php $running_balance = $opening_balance; @endphp

                        @foreach($transactions as $trans)
                            @php
                                if($trans->type == 'Credit') {
                                    $running_balance += $trans->amount;
                                    $credit = $trans->amount;
                                    $debit = 0;
                                } else {
                                    $running_balance -= $trans->amount;
                                    $credit = 0;
                                    $debit = $trans->amount;
                                }
                            @endphp
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($trans->date)->format('d M, Y') }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $trans->reason }}</span> 
                                    {{ $trans->note }}
                                </td>
                                <td class="text-end">{{ $credit > 0 ? number_format($credit, 2) : '-' }}</td>
                                <td class="text-end">{{ $debit > 0 ? number_format($debit, 2) : '-' }}</td>
                                <td class="text-end fw-bold">{{ number_format($running_balance, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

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