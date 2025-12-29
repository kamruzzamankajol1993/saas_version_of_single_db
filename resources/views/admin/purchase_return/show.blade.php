@extends('admin.master.master')
@section('title', 'Return Details')
@section('css')
    <style>
        .invoice-header { background: #fff0f0; padding: 20px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #ffcccc; }
        .invoice-title { font-size: 1.5rem; font-weight: 700; color: #dc3545; }
        .info-label { font-size: 0.85rem; font-weight: 600; text-transform: uppercase; color: #6c757d; }
        .total-card { background-color: #fff; border: 1px solid #e9ecef; border-radius: 8px; }
        .total-row { display: flex; justify-content: space-between; padding: 8px 15px; border-bottom: 1px solid #f8f9fa; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase_return.index', tenant('id')) }}@else{{ route('purchase_return.index') }}@endif" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Back to List
                </a>
            </div>
            <div>
                {{-- Payment Button (Only if Due > 0) --}}
                @if($return->due_amount > 0)
                <button type="button" class="btn btn-danger btn-sm ms-2" data-bs-toggle="modal" data-bs-target="#paymentModal">
                    <i class="fas fa-hand-holding-usd me-1"></i> Receive Refund
                </button>
                @endif

                <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase_return.print.a4', [tenant('id'), $return->id]) }}@else{{ route('purchase_return.print.a4', $return->id) }}@endif" target="_blank" class="btn btn-dark btn-sm ms-2">
                    <i class="fas fa-print me-1"></i> Print
                </a>
            </div>
        </div>

        {{-- Invoice Header --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="invoice-header">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h4 class="invoice-title mb-1">RETURN INVOICE</h4>
                            <p class="text-danger mb-0 small">#{{ $return->return_invoice_no }}</p>
                        </div>
                        <div class="col-md-6 text-md-end">
                            @if($return->due_amount > 0)
                                <span class="badge bg-warning text-dark fs-6 px-3 py-2">Credit / Due</span>
                            @else
                                <span class="badge bg-success fs-6 px-3 py-2">Fully Refunded</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <p class="info-label mb-1">Supplier (Return To)</p>
                        <h6 class="mb-1">{{ $return->supplier->name }}</h6>
                        <p class="text-muted small mb-0">{{ $return->supplier->company_name }}</p>
                        <p class="text-muted small mb-0">{{ $return->supplier->phone }}</p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <p class="info-label mb-1">Return Info</p>
                        <p class="mb-1">Date: <strong>{{ \Carbon\Carbon::parse($return->return_date)->format('d M, Y') }}</strong></p>
                        <p class="mb-0">Ref Purchase: <span class="text-primary">{{ $return->originalPurchase->invoice_no ?? 'N/A' }}</span></p>
                    </div>
                </div>

                {{-- Items Table --}}
                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>Product</th>
                                <th class="text-center">Return Qty</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($return->details as $item)
                            <tr>
                                <td>
                                    <span class="fw-bold">{{ $item->product->product_name }}</span>
                                    @if($item->return_reason)<br><small class="text-muted">({{ $item->return_reason }})</small>@endif
                                </td>
                                <td class="text-center fw-bold">{{ $item->quantity }}</td>
                                <td class="text-end">{{ number_format($item->unit_price, 2) }}</td>
                                <td class="text-end fw-bold">{{ number_format($item->return_subtotal, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Totals --}}
                <div class="row justify-content-end">
                    <div class="col-md-5">
                        <div class="total-card">
                            <div class="total-row">
                                <span class="fw-bold">Total Return Amount</span>
                                <span class="fw-bold text-danger">{{ number_format($return->total_return_amount, 2) }}</span>
                            </div>
                            <div class="total-row">
                                <span>Refunded Amount</span>
                                <span class="text-success fw-bold">{{ number_format($return->refunded_amount, 2) }}</span>
                            </div>
                            <div class="total-row bg-light">
                                <span class="fw-bold">Due Amount</span>
                                <span class="text-warning fw-bold">{{ number_format($return->due_amount, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Payment History --}}
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h6 class="mb-0 fw-bold"><i class="fas fa-history me-1"></i> Refund History</h6>
            </div>
            <div class="card-body p-0">
                <table class="table table-striped mb-0 align-middle">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Method</th>
                            <th>Note</th>
                            <th class="text-end pe-3">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($return->payments as $payment)
                        <tr>
                            <td class="ps-3">{{ \Carbon\Carbon::parse($payment->payment_date)->format('d M, Y') }}</td>
                            <td><span class="badge bg-secondary">{{ $payment->payment_type }}</span></td>
                            <td>{{ $payment->note ?? '-' }}</td>
                            <td class="text-end pe-3 fw-bold text-success">{{ number_format($payment->amount, 2) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-3">No refund history found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Payment Modal --}}
    <div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title text-white">Receive Refund</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="paymentForm">
                    <div class="modal-body">
                        @csrf
                        <input type="hidden" name="purchase_return_id" value="{{ $return->id }}">
                        
                        <div class="mb-3">
                            <label class="form-label">Due Amount</label>
                            <input type="text" class="form-control bg-light fw-bold text-danger" value="{{ number_format($return->due_amount, 2) }}" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Amount <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control" max="{{ $return->due_amount }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Method <span class="text-danger">*</span></label>
                            <select name="payment_type" class="form-select" required>
                                <option value="Cash">Cash</option>
                                <option value="Bank">Bank</option>
                                <option value="Adjustment">Adjustment</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Note</label>
                            <textarea name="note" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-danger">Confirm Receive</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    $('#paymentForm').on('submit', function(e) {
        e.preventDefault();
        let btn = $(this).find('button[type="submit"]');
        btn.prop('disabled', true).text('Processing...');

        let url = "@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase_return.payment.store', tenant('id')) }}@else{{ route('purchase_return.payment.store') }}@endif";

        $.ajax({
            url: url,
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                if(res.status) {
                    Swal.fire('Success', res.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Error', res.message, 'error');
                    btn.prop('disabled', false).text('Confirm Receive');
                }
            },
            error: function(err) {
                Swal.fire('Error', 'Something went wrong!', 'error');
                btn.prop('disabled', false).text('Confirm Receive');
            }
        });
    });
});
</script>
@endsection