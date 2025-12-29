<div class="table-responsive">
    <table class="table table-sm table-bordered text-center">
        <thead class="bg-light">
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Quantity (Units)</th>
                <th>Adjusted By</th>
                <th>Note</th>
            </tr>
        </thead>
        <tbody>
            @forelse($adjustments as $adj)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($adj->date)->format('d M, Y') }}</td>
                    <td>
                        @if($adj->adjustment_type == 'addition')
                            <span class="badge bg-success">Added (+)</span>
                        @else
                            <span class="badge bg-danger">Subtracted (-)</span>
                        @endif
                    </td>
                    <td class="fw-bold">{{ $adj->quantity }}</td>
                    <td>{{ $adj->user->name ?? 'N/A' }}</td>
                    <td class="text-start">{{ $adj->note ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted py-3">No history found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>