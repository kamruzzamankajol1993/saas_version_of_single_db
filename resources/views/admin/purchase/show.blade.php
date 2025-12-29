@extends('admin.master.master')
@section('title', 'Purchase Details')
@section('css')
    <style>
        .invoice-header { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .invoice-title { font-size: 1.5rem; font-weight: 700; color: #344767; }
        .info-label { font-size: 0.85rem; font-weight: 600; text-transform: uppercase; color: #6c757d; letter-spacing: 0.5px; }
        .info-value { font-size: 1rem; font-weight: 500; color: #344767; }
        .table thead th { background-color: #f8f9fa; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; }
        .box-badge { font-size: 0.7rem; background: #e9ecef; color: #495057; padding: 2px 6px; border-radius: 4px; }
        .total-card { background-color: #fff; border: 1px solid #e9ecef; border-radius: 8px; }
        .total-row { display: flex; justify-content: space-between; padding: 8px 15px; border-bottom: 1px solid #f8f9fa; }
        .total-row:last-child { border-bottom: none; }
        .total-label { font-weight: 600; color: #6c757d; font-size: 0.9rem; }
        .total-value { font-weight: 700; color: #344767; font-size: 0.95rem; }
        .grand-total { background-color: #f8f9fa; border-top: 2px solid #e9ecef; }
        .grand-total .total-value { font-size: 1.1rem; color: #344767; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        {{-- 1. Action Buttons --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase.index', tenant('id')) }}@else{{ route('purchase.index') }}@endif" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Back to List
                </a>
            </div>
            <div>
                {{-- Payment Button (Only if Due > 0) --}}
                @if($purchase->due_amount > 0)
                <button type="button" class="btn btn-success btn-sm ms-2" data-bs-toggle="modal" data-bs-target="#paymentModal">
                    <i class="fas fa-money-bill-wave me-1"></i> Make Payment
                </button>
                @endif

                <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase.edit', [tenant('id'), $purchase->id]) }}@else{{ route('purchase.edit', $purchase->id) }}@endif" class="btn btn-info btn-sm text-white ms-2">
                    <i class="fas fa-edit me-1"></i> Edit
                </a>
                <button onclick="window.print()" class="btn btn-secondary btn-sm ms-2">
                    <i class="fas fa-print me-1"></i> Print
                </button>
            </div>
        </div>

        {{-- 2. Invoice Details Card --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                
                {{-- Header Section --}}
                <div class="invoice-header">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h4 class="invoice-title mb-1">PURCHASE INVOICE</h4>
                            <p class="text-muted mb-0 small">#{{ $purchase->invoice_no }}</p>
                        </div>
                        <div class="col-md-6 text-md-end mt-3 mt-md-0">
                            @if($purchase->due_amount > 0)
                                <span class="badge bg-danger fs-6 px-3 py-2">Unpaid / Due</span>
                            @else
                                <span class="badge bg-success fs-6 px-3 py-2">Fully Paid</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Info Section --}}
                <div class="row mb-4">
                    <div class="col-md-4 mb-3 mb-md-0">
                        <p class="info-label mb-1">Supplier Details</p>
                        <h6 class="info-value mb-1">{{ $purchase->supplier->name ?? 'Unknown' }}</h6>
                        <p class="text-muted small mb-0">{{ $purchase->supplier->company_name ?? '' }}</p>
                        <p class="text-muted small mb-0">{{ $purchase->supplier->phone ?? '' }}</p>
                        <p class="text-muted small mb-0">{{ $purchase->supplier->address ?? '' }}</p>
                    </div>
                    <div class="col-md-4 mb-3 mb-md-0">
                        <p class="info-label mb-1">Purchase Info</p>
                        <p class="mb-1"><span class="text-muted small">Date:</span> <span class="fw-bold text-dark">{{ \Carbon\Carbon::parse($purchase->purchase_date)->format('d M, Y') }}</span></p>
                        <p class="mb-1"><span class="text-muted small">Type:</span> <span class="badge bg-light text-dark border">{{ $purchase->is_online_purchase ? 'Online' : 'Offline' }}</span></p>
                        <p class="mb-0"><span class="text-muted small">Created By:</span> <span class="fw-bold text-dark">Admin</span></p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        @if($purchase->invoice_image)
                        <div class="border rounded p-1 d-inline-block bg-light">
                            <img src="{{ asset($purchase->invoice_image) }}" alt="Invoice Image" style="height: 80px; width: auto; object-fit: contain;">
                            <div class="mt-1">
                                <a href="{{ asset($purchase->invoice_image) }}" target="_blank" class="small text-primary text-decoration-none">View Original</a>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Product Table --}}
                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle mb-0">
                        <thead>
                            <tr>
                                <th width="5%" class="text-center">SL</th>
                                <th width="40%">Product Description</th>
                                <th width="15%" class="text-center">Quantity</th>
                                <th width="15%" class="text-end">Unit Cost</th>
                                <th width="15%" class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($purchase->details as $index => $item)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>
                                    <span class="fw-bold text-dark">{{ $item->product->product_name ?? 'Unknown' }}</span>
                                    <div class="small text-muted">{{ $item->product->medicineGroup->name ?? '' }}</div>
                                    @if($item->expiry_date)
                                        <span class="badge bg-warning text-dark mt-1">Exp: {{ date('d M, Y', strtotime($item->expiry_date)) }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="fw-bold text-dark">{{ $item->quantity }}</span>
                                    {{-- Optional: Show box info if calculated back --}}
                                </td>
                                <td class="text-end">{{ number_format($item->unit_price, 2) }}</td>
                                <td class="text-end fw-bold">{{ number_format($item->sub_total, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Footer / Totals --}}
                <div class="row justify-content-end">
                    <div class="col-md-5 col-lg-4">
                        <div class="total-card">
                            <div class="total-row">
                                <span class="total-label">Sub Total</span>
                                <span class="total-value">{{ number_format($purchase->sub_total, 2) }}</span>
                            </div>
                            @if($purchase->discount > 0)
                            <div class="total-row">
                                <span class="total-label text-success">Discount</span>
                                <span class="total-value text-success">- {{ number_format($purchase->discount, 2) }}</span>
                            </div>
                            @endif
                            @if($purchase->shipping_cost > 0)
                            <div class="total-row">
                                <span class="total-label">Shipping Cost</span>
                                <span class="total-value">+ {{ number_format($purchase->shipping_cost, 2) }}</span>
                            </div>
                            @endif
                            
                            <div class="total-row grand-total">
                                <span class="total-label text-dark">Grand Total</span>
                                <span class="total-value text-primary">{{ number_format($purchase->grand_total, 2) }}</span>
                            </div>
                            
                            <div class="total-row">
                                <span class="total-label">Paid Amount</span>
                                <span class="total-value text-success">{{ number_format($purchase->paid_amount, 2) }}</span>
                            </div>
                            
                            <div class="total-row">
                                <span class="total-label">Due Amount</span>
                                <span class="total-value text-danger">{{ number_format($purchase->due_amount, 2) }}</span>
                            </div>
                            
                            <div class="total-row">
                                <span class="total-label">Payment Method</span>
                                <span class="total-value badge bg-secondary">{{ $purchase->payment_type }}</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- 3. Payment History Section (New) --}}
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h6 class="mb-0 fw-bold"><i class="fas fa-history me-1"></i> Payment History</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0 align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-3">Date</th>
                                <th>Payment Type</th>
                                <th>Note</th>
                                <th class="text-end pe-3">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($purchase->payments as $payment)
                            <tr>
                                <td class="ps-3">{{ \Carbon\Carbon::parse($payment->payment_date)->format('d M, Y') }}</td>
                                <td><span class="badge bg-secondary">{{ $payment->payment_type }}</span></td>
                                <td>{{ $payment->note ?? '-' }}</td>
                                <td class="text-end pe-3 fw-bold text-success">{{ number_format($payment->amount, 2) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">No payment records found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    {{-- 4. Payment Modal (New) --}}
    <div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title text-white">Make Payment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="paymentForm">
                    <div class="modal-body">
                        @csrf
                        <input type="hidden" name="purchase_id" value="{{ $purchase->id }}">
                        
                        <div class="mb-3">
                            <label class="form-label">Total Due Amount</label>
                            <input type="text" class="form-control bg-light fw-bold text-danger" value="{{ number_format($purchase->due_amount, 2) }}" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Payment Date <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Amount to Pay <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control" max="{{ $purchase->due_amount }}" placeholder="Enter amount" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_type" class="form-select" required>
                                <option value="Cash">Cash</option>
                                <option value="Bank">Bank</option>
                                <option value="Mobile Banking">Mobile Banking</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Note</label>
                            <textarea name="note" class="form-control" rows="2" placeholder="Optional note..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-success">Confirm Payment</button>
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
        let originalText = btn.text();
        btn.prop('disabled', true).text('Processing...');

        let url = "@if(function_exists('tenant') && tenant('id')){{ route('tenant.purchase.payment.store', tenant('id')) }}@else{{ route('purchase.payment.store') }}@endif";

        $.ajax({
            url: url,
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                if(res.status) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Payment Successful',
                        text: res.message,
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error', res.message, 'error');
                    btn.prop('disabled', false).text(originalText);
                }
            },
            error: function(err) {
                let msg = 'Something went wrong!';
                if(err.responseJSON && err.responseJSON.message) msg = err.responseJSON.message;
                Swal.fire('Error', msg, 'error');
                btn.prop('disabled', false).text(originalText);
            }
        });
    });
});
</script>
@endsection