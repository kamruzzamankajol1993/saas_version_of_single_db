<div class="invoice-box">
    <h4 class="text-center">{{$front_ins_name ?? 'My Pharmacy'}}</h4>
    <p class="text-center small">{{$front_ins_add ?? ''}}<br>
        Phone: {{$front_ins_phone ?? ''}}<br>
        Email: {{$front_ins_email ?? ''}}
    </p>

    <hr>
    <p><strong>Invoice #:</strong> {{ $order->invoice_no }}<br>
       <strong>Date:</strong> {{ \Carbon\Carbon::parse($order->sell_date)->format('d/m/Y') }}<br>
       <strong>Customer:</strong> {{ $order->customer->name ?? 'Walk-in Customer' }}</p>
    <hr>
    <table class="table table-sm">
        <thead>
            <tr>
                <th>Item</th>
                <th class="text-center">Qty (Unit)</th>
                <th class="text-end">Unit Price</th>
                <th class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->details as $detail)
                @php
                    $product = $detail->product;
                    $sellType = $detail->sell_type; // unit, stripe, box
                    $qty = $detail->quantity;
                    
                    // Calculate Total Units
                    $totalUnits = $qty;
                    if ($sellType === 'stripe') {
                        $totalUnits = $qty * ($product->total_unit_per_stripe ?? 1);
                    } elseif ($sellType === 'box') {
                        $totalUnits = $qty * ($product->total_stripe_per_box ?? 1) * ($product->total_unit_per_stripe ?? 1);
                    }

                    // Get Unit Price directly from Product Table
                    $unitPrice = $product->per_unit_selling_price ?? 0;
                @endphp
                <tr>
                    <td>
                        {{ $product->product_name ?? 'Product' }}
                        @if($sellType !== 'unit')
                            <small class="d-block text-muted">({{ $qty }} {{ ucfirst($sellType) }})</small>
                        @endif
                    </td>
                    <td class="text-center">{{ $totalUnits }}</td>
                    <td class="text-end">৳{{ number_format($unitPrice, 2) }}</td>
                    <td class="text-end">৳{{ number_format($detail->sub_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <hr>
    <div class="d-flex justify-content-between"><span>Subtotal:</span> <span>৳{{ number_format($order->sub_total, 2) }}</span></div>
    <div class="d-flex justify-content-between"><span>Discount:</span> <span>- ৳{{ number_format($order->discount, 2) }}</span></div>
    
    <div class="d-flex justify-content-between"><strong>Grand Total:</strong> <strong>৳{{ number_format($order->grand_total, 2) }}</strong></div>
    <div class="d-flex justify-content-between"><span>Paid:</span> <span>৳{{ number_format($order->paid_amount, 2) }}</span></div>
    <div class="d-flex justify-content-between"><span>Due:</span> <span>৳{{ number_format($order->due_amount, 2) }}</span></div>
    
    <hr>
    <p class="text-center small">Thank you for your purchase!</p>

    {{-- Added Info Note & Footer --}}
    <div class="info-note bn" style="margin-top: 15px; border-top: 1px dashed #ddd; padding-top: 10px;">
        <ol style="padding-left: 18px; margin: 0; font-size: 8.5pt; line-height: 1.3; text-align: left;">
            <li>ক্যাশ মেমো ছাড়া বিক্রিত ঔষধ ফেরৎ নেয়া হয় না।</li>
            <li>ওষুধের পরিবর্তে ক্যাশ টাকা ফেরত দেয়া হয় না।</li>
            <li>ফ্রিজিং আইটেম ফেরৎ বা পরিবর্তন করা হয় না।</li>
            <li>বিঃদ্রঃ পাতা কাটা ঔষধ, ইনসুলিন, ভ্যাক্সিন ও সুগার টেস্ট স্ট্রিপ ফেরৎ বা পরিবর্তন করা হয় না।</li>
        </ol>
    </div>

    <div class="footer" style="margin-top: 20px; text-align: center; font-size: 10px; font-weight: bold; color: #555;">
        DEVELOPED BY <br> RESNOVA TECH LIMITED
    </div>
</div>