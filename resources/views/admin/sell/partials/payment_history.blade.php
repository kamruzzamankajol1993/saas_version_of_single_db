<div class="table-responsive">
    <table class="table table-bordered table-striped align-middle text-center mb-0">
        <thead class="bg-light">
            <tr>
                <th width="25%">Date</th>
                <th width="20%">Payment Type</th>
                <th width="25%">Amount</th>
                <th width="30%">Note</th>
            </tr>
        </thead>
        <tbody>
            @forelse($payments as $payment)
            <tr>
                <td>{{ date('d M, Y', strtotime($payment->payment_date)) }}</td>
                <td>
                    <span class="badge bg-secondary">{{ $payment->payment_type }}</span>
                </td>
                <td class="fw-bold text-success">{{ number_format($payment->amount, 2) }}</td>
                <td class="text-start small">{{ $payment->note ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="text-center text-muted py-3">
                    <i class="fas fa-info-circle me-1"></i> No payment records found.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>