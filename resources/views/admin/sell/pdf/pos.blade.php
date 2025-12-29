<!DOCTYPE html>
<html>
<head>
    <title>Invoice</title>
    <style>
        body { 
            font-family: 'nikosh', sans-serif; 
            font-size: 11pt;
            color: #000;
            margin: 0; padding: 0;
        }
        .container { 
            width: 100%; 
            padding-top: 5px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        
        h3 { margin: 0; font-size: 14pt; font-weight: bold; }
        p { margin: 2px 0; }
        
        hr { 
            border: 0; 
            border-top: 1px dashed #000; 
            margin: 5px 0; 
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 5px;
        }
        td, th { 
            padding: 3px 0; 
            vertical-align: top;
        }
        th {
            border-bottom: 1px solid #000;
            font-weight: bold;
            font-size: 10pt;
        }
        
        .info-note {
            margin-top: 10px;
            border-top: 1px dashed #000;
            padding-top: 5px;
        }
        .info-note ol { 
            padding-left: 15px; 
            margin: 0; 
        }
        .info-note li { 
            font-size: 9pt; 
            line-height: 1.2; 
            font-family: 'nikosh', sans-serif; 
            margin-bottom: 2px;
        }
        
        .footer { 
            font-size: 9pt; 
            margin-top: 15px; 
            text-align: center; 
            font-weight: bold;
        }
        .total-row td {
            font-weight: bold;
            border-top: 1px solid #000;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="text-center">
            <h3>{{$company['name'] ?? 'My Pharmacy'}}</h3>
            <p style="font-size: 9pt;">{{$company['address'] ?? ''}}</p>
            <p style="font-size: 9pt;">Phone: {{$company['phone'] ?? ''}}</p>
        </div>
        
        <hr>
        
        <p><strong>Inv: {{ $sell->invoice_no }}</strong></p>
        <p>Date: {{ \Carbon\Carbon::parse($sell->sell_date)->format('d/m/Y h:i A') }}</p>
        <p>Cust: {{ $sell->customer->name ?? 'Walk-in' }}</p>
        
        <table>
            <thead>
                <tr>
                    <th class="text-left" style="width: 45%;">Item</th>
                    <th class="text-center" style="width: 15%;">Qty</th>
                    <th class="text-right" style="width: 20%;">Price</th>
                    <th class="text-right" style="width: 20%;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sell->details as $item)
                    @php
                        $product = $item->product;
                        $sellType = $item->sell_type;
                        $qty = $item->quantity;
                        
                        $totalUnits = $qty;
                        if ($sellType === 'stripe') {
                            $totalUnits = $qty * ($product->total_unit_per_stripe ?? 1);
                        } elseif ($sellType === 'box') {
                            $totalUnits = $qty * ($product->total_stripe_per_box ?? 1) * ($product->total_unit_per_stripe ?? 1);
                        }

                        $unitPrice = $product->per_unit_selling_price ?? 0;
                        $lineTotal = $item->total_price ?? $item->sub_total ?? 0;
                    @endphp
                <tr>
                    <td>
                        {{ $product->product_name ?? 'Item' }}
                        @if($sellType !== 'unit')
                            <br><span style="font-size: 8pt; color: #555;">({{ $qty }} {{ ucfirst($sellType) }})</span>
                        @endif
                    </td>
                    <td class="text-center">{{ $totalUnits }}</td>
                    <td class="text-right">{{ number_format($unitPrice, 2) }}</td>
                    <td class="text-right">{{ number_format($lineTotal, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        
        <hr>
        
        <table>
            <tr>
                <td class="text-right" colspan="3">Subtotal:</td>
                <td class="text-right">{{ number_format($sell->sub_total, 2) }}</td>
            </tr>
            @if($sell->discount > 0)
            <tr>
                <td class="text-right" colspan="3">Discount:</td>
                <td class="text-right">-{{ number_format($sell->discount, 2) }}</td>
            </tr>
            @endif
            <tr class="total-row">
                <td class="text-right" colspan="3">Grand Total:</td>
                <td class="text-right">{{ number_format($sell->grand_total, 2) }}</td>
            </tr>
            <tr>
                <td class="text-right" colspan="3">Paid:</td>
                <td class="text-right">{{ number_format($sell->paid_amount, 2) }}</td>
            </tr>
            <tr>
                <td class="text-right" colspan="3">Due:</td>
                <td class="text-right">{{ number_format($sell->due_amount, 2) }}</td>
            </tr>
        </table>
        
        <p class="text-center" style="margin-top: 10px;">Thank you!</p>

        {{-- Footer Notes --}}
        <div class="info-note bn">
            <ol>
                <li>ক্যাশ মেমো ছাড়া বিক্রিত ঔষধ ফেরৎ নেয়া হয় না।</li>
                <li>ওষুধের পরিবর্তে ক্যাশ টাকা ফেরত দেয়া হয় না।</li>
                <li>ফ্রিজিং আইটেম ফেরৎ বা পরিবর্তন করা হয় না।</li>
                <li>বিঃদ্রঃ পাতা কাটা ঔষধ, ইনসুলিন, ভ্যাক্সিন ও সুগার টেস্ট স্ট্রিপ ফেরৎ বা পরিবর্তন করা হয় না।</li>
            </ol>
        </div>

        <div class="footer">
            DEVELOPED BY <br> RESNOVA TECH LIMITED
        </div>
    </div>
</body>
</html>