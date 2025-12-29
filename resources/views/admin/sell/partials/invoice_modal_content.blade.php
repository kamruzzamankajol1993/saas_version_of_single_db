<div class="row mb-4">
    <div class="col-sm-6">
        <h6 class="text-uppercase text-muted fw-bold small mb-2">Billed To:</h6>
        @if($sell->customer)
            <h5 class="fw-bold text-dark mb-0">{{ $sell->customer->name }}</h5>
            <p class="text-muted mb-0 small"><i class="fas fa-phone-alt me-1"></i> {{ $sell->customer->phone }}</p>
            @if($sell->customer->address)
                <p class="text-muted mb-0 small"><i class="fas fa-map-marker-alt me-1"></i> {{ $sell->customer->address }}</p>
            @endif
        @else
            <h5 class="fw-bold text-dark mb-0">Walk-in Customer</h5>
        @endif
    </div>
    
    <div class="col-sm-6 text-sm-end mt-3 mt-sm-0">
        <h5 class="text-primary fw-bold mb-1">{{ $sell->invoice_no }}</h5>
        <p class="mb-1 small">Date: <strong>{{ date('d M, Y', strtotime($sell->sell_date)) }}</strong></p>
        <div>
            @if($sell->due_amount > 0)
                <span class="badge bg-danger">Unpaid / Due</span>
            @else
                <span class="badge bg-success">Fully Paid</span>
            @endif
        </div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-sm align-middle mb-0">
        <thead class="bg-light">
            <tr>
                <th width="50%">Product</th>
                <th width="15%" class="text-center">Qty (Units)</th>
                <th width="15%" class="text-end">Unit Price</th>
                <th width="20%" class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sell->details as $item)
                @php
                    $product = $item->product;
                    $sellType = $item->sell_type;
                    $qty = $item->quantity;
                    
                    // 1. Calculate Total Units (POS Logic)
                    $totalUnits = $qty;
                    if ($sellType === 'stripe') {
                        $totalUnits = $qty * ($product->total_unit_per_stripe ?? 1);
                    } elseif ($sellType === 'box') {
                        $totalUnits = $qty * ($product->total_stripe_per_box ?? 1) * ($product->total_unit_per_stripe ?? 1);
                    }

                    // 2. Get Unit Price from Product Table
                    $unitPrice = $product->per_unit_selling_price ?? 0;

                    // 3. Get Line Total (Check both possible column names)
                    $lineTotal = $item->total_price ?? $item->sub_total ?? 0;
                @endphp
            <tr>
                <td>
                    <span class="fw-bold text-dark">{{ $product->product_name ?? 'Item' }}</span>
                    @if($sellType !== 'unit')
                        <br><small class="text-muted">({{ $qty }} {{ ucfirst($sellType) }})</small>
                    @endif
                </td>
                <td class="text-center">{{ $totalUnits }}</td>
                <td class="text-end">৳{{ number_format($unitPrice, 2) }}</td>
                <td class="text-end fw-bold">৳{{ number_format($lineTotal, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot class="border-top-2">
            <tr>
                <td colspan="3" class="text-end text-muted">Sub Total</td>
                <td class="text-end">{{ number_format($sell->sub_total, 2) }}</td>
            </tr>
            @if($sell->discount > 0)
            <tr>
                <td colspan="3" class="text-end text-muted">Discount ({{ ucfirst($sell->discount_type) }})</td>
                <td class="text-end text-danger">- {{ number_format($sell->discount, 2) }}</td>
            </tr>
            @endif
            <tr class="bg-light">
                <td colspan="3" class="text-end fw-bold text-dark">Grand Total</td>
                <td class="text-end fw-bold text-dark fs-6">{{ number_format($sell->grand_total, 2) }}</td>
            </tr>
            <tr>
                <td colspan="3" class="text-end text-success fw-bold">Paid</td>
                <td class="text-end text-success fw-bold">{{ number_format($sell->paid_amount, 2) }}</td>
            </tr>
            @if($sell->due_amount > 0)
            <tr>
                <td colspan="3" class="text-end text-danger fw-bold">Due</td>
                <td class="text-end text-danger fw-bold">{{ number_format($sell->due_amount, 2) }}</td>
            </tr>
            @endif
        </tfoot>
    </table>
</div>

@if($sell->payments->count() > 0)
<div class="mt-4">
    <h6 class="border-bottom pb-2 mb-2 fw-bold text-muted small text-uppercase">Payment History</h6>
    <table class="table table-sm table-striped text-center small mb-0">
        <thead>
            <tr>
                <th>Date</th>
                <th>Method</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sell->payments as $payment)
            <tr>
                <td>{{ date('d M, Y', strtotime($payment->payment_date)) }}</td>
                <td>{{ $payment->payment_type }}</td>
                <td class="fw-bold text-success">{{ number_format($payment->amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

{{-- Footer Notes --}}
<div class="info-note bn mt-3 pt-2 border-top">
    <ol style="padding-left: 18px; margin: 0; font-size: 8.5pt; line-height: 1.3; text-align: left;">
        <li>ক্যাশ মেমো ছাড়া বিক্রিত ঔষধ ফেরৎ নেয়া হয় না।</li>
        <li>ওষুধের পরিবর্তে ক্যাশ টাকা ফেরত দেয়া হয় না।</li>
        <li>ফ্রিজিং আইটেম ফেরৎ বা পরিবর্তন করা হয় না।</li>
        <li>বিঃদ্রঃ পাতা কাটা ঔষধ, ইনসুলিন, ভ্যাক্সিন ও সুগার টেস্ট স্ট্রিপ ফেরৎ বা পরিবর্তন করা হয় না।</li>
    </ol>
</div>
<div class="text-center mt-3 small text-muted">
    DEVELOPED BY RESNOVA TECH LIMITED
</div>