@extends('admin.master.master')

@section('title')
Invoice Details | {{ $ins_name ?? '' }}
@endsection

@section('css')
<style>
    .invoice-header { background: #f8f9fa; border-bottom: 1px solid #dee2e6; padding: 15px 20px; }
    .table-details th { background-color: #e9ecef; color: #495057; }
    .badge-status { font-size: 12px; padding: 5px 10px; }
    .btn-print { min-width: 90px; }
</style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        
        {{-- Header / Navigation --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Invoice Details</h4>
            
            {{-- Back Button with Tenant Check --}}
            <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.sell.index', tenant('id')) }}@else{{ route('sell.index') }}@endif" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to List
            </a>
        </div>

        <div class="row">
            {{-- LEFT COLUMN: INVOICE DETAILS --}}
            <div class="col-lg-8">
                <div class="card shadow-sm mb-4">
                    
                    {{-- Card Header with Print Options --}}
                    <div class="invoice-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="mb-0 text-primary fw-bold">
                            <i class="fas fa-file-invoice me-2"></i>{{ $sell->invoice_no }}
                        </h5>
                        
                        {{-- Print Buttons --}}
                        <div class="btn-group">
                            {{-- Route Helper for Tenant --}}
                            @php
                                $pdfRoute = function($format) use ($sell) {
                                    $params = ['id' => $sell->id, 'format' => $format];
                                    if(function_exists('tenant') && tenant('id')) {
                                        return route('tenant.sell.pdf', array_merge(['tenant' => tenant('id')], $params));
                                    }
                                    return route('sell.pdf', $params);
                                };
                            @endphp

                            <a href="{{ $pdfRoute('a4') }}" target="_blank" class="btn btn-outline-dark btn-sm btn-print">
                                <i class="fas fa-print me-1"></i> A4 Print
                            </a>
                            <a href="{{ $pdfRoute('a5') }}" target="_blank" class="btn btn-outline-dark btn-sm btn-print">
                                <i class="fas fa-print me-1"></i> A5 Print
                            </a>
                            <a href="{{ $pdfRoute('pos') }}" target="_blank" class="btn btn-outline-dark btn-sm btn-print">
                                <i class="fas fa-receipt me-1"></i> POS Print
                            </a>
                        </div>
                    </div>

                    <div class="card-body">
                        {{-- Customer & Date Info --}}
                        <div class="row mb-4">
                            <div class="col-sm-6">
                                <h6 class="text-uppercase text-muted fw-bold small">Bill To:</h6>
                                @if($sell->customer)
                                    <h5 class="fw-bold mb-1 text-dark">{{ $sell->customer->name }}</h5>
                                    <p class="text-muted mb-0"><i class="fas fa-phone-alt me-1"></i> {{ $sell->customer->phone }}</p>
                                    <p class="text-muted mb-0"><i class="fas fa-map-marker-alt me-1"></i> {{ $sell->customer->address ?? 'N/A' }}</p>
                                @else
                                    <h5 class="fw-bold mb-1 text-dark">Walk-in Customer</h5>
                                @endif
                            </div>
                            <div class="col-sm-6 text-md-end mt-3 mt-md-0">
                                <h6 class="text-uppercase text-muted fw-bold small">Details:</h6>
                                <p class="mb-1"><strong>Date:</strong> {{ date('d M, Y', strtotime($sell->sell_date)) }}</p>
                                <p class="mb-0">
                                    <strong>Status:</strong> 
                                    @if($sell->due_amount > 0)
                                        <span class="badge bg-danger badge-status">Unpaid / Due</span>
                                    @else
                                        <span class="badge bg-success badge-status">Fully Paid</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        {{-- Product Table --}}
                        <div class="table-responsive">
                            <table class="table table-bordered table-details align-middle">
                                <thead>
                                    <tr>
                                        <th width="5%">#</th>
                                        <th width="40%">Product Name</th>
                                        <th width="15%">Type</th>
                                        <th width="15%" class="text-end">Unit Price</th>
                                        <th width="10%" class="text-center">Qty</th>
                                        <th width="15%" class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($sell->details as $key => $item)
                                    <tr>
                                        <td>{{ $key + 1 }}</td>
                                        <td>
                                            <span class="fw-bold text-dark">{{ $item->product->product_name ?? 'Unknown' }}</span>
                                            <br><small class="text-muted">{{ $item->product->medicineGroup->name ?? '' }}</small>
                                        </td>
                                        <td>
                                            @if($item->sell_type == 'unit') <span class="badge bg-light text-dark border">Per Unit</span>
                                            @elseif($item->sell_type == 'stripe') <span class="badge bg-info text-dark">Full Stripe</span>
                                            @elseif($item->sell_type == 'box') <span class="badge bg-primary">Full Box</span>
                                            @endif
                                        </td>
                                        <td class="text-end">{{ number_format($item->price_type, 2) }}</td>
                                        <td class="text-center">{{ $item->quantity }}</td>
                                        <td class="text-end fw-bold">{{ number_format($item->sub_total, 2) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="5" class="text-end text-muted">Sub Total</td>
                                        <td class="text-end">{{ number_format($sell->sub_total, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td colspan="5" class="text-end text-muted">Discount ({{ ucfirst($sell->discount_type) }})</td>
                                        <td class="text-end text-danger">- {{ number_format($sell->discount, 2) }}</td>
                                    </tr>
                                    <tr class="bg-light">
                                        <td colspan="5" class="text-end fw-bold">Grand Total</td>
                                        <td class="text-end fw-bold fs-5">{{ number_format($sell->grand_total, 2) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- RIGHT COLUMN: PAYMENT & HISTORY --}}
            <div class="col-lg-4">
                
                {{-- Payment Summary Card --}}
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-wallet me-2 text-success"></i> Payment Summary</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                            <span class="text-muted">Total Payable</span>
                            <span class="fw-bold">{{ number_format($sell->grand_total, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                            <span class="text-muted">Paid Amount</span>
                            <span class="fw-bold text-success">{{ number_format($sell->paid_amount, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="text-muted">Due Amount</span>
                            <span class="fw-bold text-danger fs-5">{{ number_format($sell->due_amount, 2) }}</span>
                        </div>

                        {{-- Payment Form --}}
                        @if($sell->due_amount > 0)
                            <form id="paymentForm">
                                @csrf
                                <input type="hidden" name="sell_id" value="{{ $sell->id }}">
                                
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Payment Date</label>
                                    <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Amount</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" name="amount" class="form-control" placeholder="0.00" step="0.01" max="{{ $sell->due_amount }}" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Payment Method</label>
                                    <select name="payment_type" class="form-select">
                                        <option value="Cash">Cash</option>
                                        <option value="Bkash">Bkash</option>
                                        <option value="Card">Card</option>
                                        <option value="Bank">Bank Transfer</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <textarea name="note" class="form-control" rows="2" placeholder="Optional Note"></textarea>
                                </div>

                                <button type="submit" class="btn btn-success w-100 fw-bold">
                                    <i class="fas fa-check-circle me-1"></i> Submit Payment
                                </button>
                            </form>
                        @else
                            <div class="alert alert-success text-center mb-0">
                                <i class="fas fa-check-circle fa-2x mb-2"></i><br>
                                This invoice is fully paid.
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Payment History Card --}}
                <div class="card shadow-sm">
                    <div class="card-header bg-white border-bottom">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-history me-2 text-info"></i> Payment History</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-sm mb-0 text-center" style="font-size: 0.85rem;">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Method</th>
                                        <th>Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($sell->payments as $pay)
                                    <tr>
                                        <td>{{ date('d M, Y', strtotime($pay->payment_date)) }}</td>
                                        <td>{{ $pay->payment_type }}</td>
                                        <td class="fw-bold text-success">{{ number_format($pay->amount, 2) }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="3" class="text-muted py-3">No payments recorded yet.</td>
                                    </tr>
                                    @endforelse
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

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    
    // Determine the route for payment store based on tenancy
    const paymentUrl = "@if(function_exists('tenant') && tenant('id')){{ route('tenant.sell.payment.store', tenant('id')) }}@else{{ route('sell.payment.store') }}@endif";

    $('#paymentForm').on('submit', function(e) {
        e.preventDefault();
        
        let formData = $(this).serialize();
        let submitBtn = $(this).find('button[type="submit"]');
        
        // Disable button to prevent double submit
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');

        $.ajax({
            url: paymentUrl,
            type: 'POST',
            data: formData,
            success: function(response) {
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: response.success,
                    showConfirmButton: false,
                    timer: 1500
                }).then(() => {
                    location.reload();
                });
            },
            error: function(xhr) {
                submitBtn.prop('disabled', false).html('<i class="fas fa-check-circle me-1"></i> Submit Payment');
                let errorMsg = 'Something went wrong.';
                if(xhr.responseJSON && xhr.responseJSON.error) {
                    errorMsg = xhr.responseJSON.error;
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: errorMsg
                });
            }
        });
    });
});
</script>
@endsection