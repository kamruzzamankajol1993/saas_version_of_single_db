<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - {{ $sell->invoice_no }}</title>
    <style>
        body {
            font-family: 'nikosh', sans-serif;
            font-size: 11pt;
            color: #2c3e50;
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 100%;
            margin: 0 auto;
            padding: 20px;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #34495e;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .company-info {
            width: 60%;
            vertical-align: top;
        }
        .invoice-info {
            width: 40%;
            text-align: right;
            vertical-align: top;
        }
        .company-name {
            font-size: 22pt;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        .invoice-title {
            font-size: 24pt;
            font-weight: bold;
            color: #bdc3c7;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }
        
        .bill-to {
            margin-bottom: 20px;
            background-color: #f9f9f9;
            padding: 15px;
            border-left: 4px solid #34495e;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .items-table th {
            background-color: #34495e;
            color: #ffffff;
            padding: 10px;
            text-align: left;
            font-weight: bold;
            font-size: 10pt;
        }
        .items-table td {
            padding: 10px;
            border-bottom: 1px solid #ecf0f1;
        }
        
        /* Summary Layout Table - Ensures Right Alignment */
        .summary-layout-table {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
        }
        .summary-layout-table td {
            vertical-align: top;
            padding: 0;
        }
        
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-table td {
            padding: 8px;
            border-bottom: 1px solid #ecf0f1;
            text-align: right;
        }
        .summary-label {
            text-align: right;
            font-weight: bold;
            color: #555;
        }
        .total-row td {
            background-color: #34495e;
            color: white;
            font-weight: bold;
            border: none;
        }
        
        /* Footer & Notes */
        .footer-section {
            margin-top: 40px;
            border-top: 1px dashed #bdc3c7;
            padding-top: 20px;
        }
        .info-note strong {
            display: block;
            margin-bottom: 5px;
            text-decoration: underline;
        }
        .info-note ol {
            padding-left: 20px;
            margin: 0;
        }
        .info-note li {
            font-size: 10pt;
            margin-bottom: 3px;
            font-family: 'nikosh', sans-serif;
        }
        .developer-footer {
            margin-top: 30px;
            text-align: center;
            font-size: 9pt;
            color: #95a5a6;
        }
        
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <table class="header-table">
        <tr>
            <td class="company-info">
                <div class="company-name">{{$company['name'] ?? 'My Pharmacy'}}</div>
                <div>{{$company['address'] ?? ''}}</div>
                <div><strong>Phone:</strong> {{$company['phone'] ?? ''}}</div>
                <div><strong>Email:</strong> {{$company['email'] ?? ''}}</div>
            </td>
            <td class="invoice-info">
                <div class="invoice-title">INVOICE</div>
                <table style="width: 100%; text-align: right;">
                    <tr>
                        <td><strong>Invoice No:</strong></td>
                        <td>{{ $sell->invoice_no }}</td>
                    </tr>
                    <tr>
                        <td><strong>Date:</strong></td>
                        <td>{{ \Carbon\Carbon::parse($sell->sell_date)->format('d M, Y') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="bill-to">
        <div style="font-size: 10pt; color: #7f8c8d; margin-bottom: 5px;">BILL TO:</div>
        <div style="font-size: 14pt; font-weight: bold;">{{ $sell->customer->name ?? 'Walk-in Customer' }}</div>
        <div>{{ $sell->customer->address ?? '' }}</div>
        <div>{{ $sell->customer->phone ?? '' }}</div>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 45%;">Item Description</th>
                <th class="text-center" style="width: 15%;">Quantity</th>
                <th class="text-right" style="width: 15%;">Unit Price</th>
                <th class="text-right" style="width: 20%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sell->details as $index => $item)
                @php
                    $product = $item->product;
                    $sellType = $item->sell_type;
                    $qty = $item->quantity;
                    
                    // 1. Calculate Total Units
                    $totalUnits = $qty;
                    if ($sellType === 'stripe') {
                        $totalUnits = $qty * ($product->total_unit_per_stripe ?? 1);
                    } elseif ($sellType === 'box') {
                        $totalUnits = $qty * ($product->total_stripe_per_box ?? 1) * ($product->total_unit_per_stripe ?? 1);
                    }

                    // 2. Get Unit Price
                    $unitPrice = $product->per_unit_selling_price ?? 0;

                    // 3. Get Line Total (handle different column names)
                    $lineTotal = $item->total_price ?? $item->sub_total ?? 0;
                @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $product->product_name ?? 'Item' }}</strong>
                        @if($sellType !== 'unit')
                            <br><small style="color: #7f8c8d;">({{ $qty }} {{ ucfirst($sellType) }})</small>
                        @endif
                    </td>
                    <td class="text-center">{{ $totalUnits }}</td>
                    <td class="text-right">৳{{ number_format($unitPrice, 2) }}</td>
                    <td class="text-right">৳{{ number_format($lineTotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary-layout-table">
        <tr>
            <td style="width: 55%;"></td>
            <td style="width: 45%;">
                <table class="summary-table">
                    <tr>
                        <td class="summary-label">Subtotal</td>
                        <td class="text-right fw-bold">৳{{ number_format($sell->sub_total, 2) }}</td>
                    </tr>
                    @if($sell->discount > 0)
                    <tr>
                        <td class="summary-label">Discount</td>
                        <td class="text-right fw-bold">- ৳{{ number_format($sell->discount, 2) }}</td>
                    </tr>
                    @endif
                    <tr class="total-row">
                        <td class="summary-label" style="color: white;">Grand Total</td>
                        <td class="text-right">৳{{ number_format($sell->grand_total, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="summary-label">Paid Amount</td>
                        <td class="text-right">৳{{ number_format($sell->paid_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="summary-label" style="color: #c0392b;">Due Amount</td>
                        <td class="text-right" style="color: #c0392b; font-weight: bold;">৳{{ number_format($sell->due_amount, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="footer-section">
        <div class="info-note bn">
            <strong>শর্তাবলী:</strong>
            <ol>
                <li>ক্যাশ মেমো ছাড়া বিক্রিত ঔষধ ফেরৎ নেয়া হয় না।</li>
                <li>ওষুধের পরিবর্তে ক্যাশ টাকা ফেরত দেয়া হয় না।</li>
                <li>ফ্রিজিং আইটেম ফেরৎ বা পরিবর্তন করা হয় না।</li>
                <li>বিঃদ্রঃ পাতা কাটা ঔষধ, ইনসুলিন, ভ্যাক্সিন ও সুগার টেস্ট স্ট্রিপ ফেরৎ বা পরিবর্তন করা হয় না।</li>
            </ol>
        </div>

        <div class="developer-footer">
            DEVELOPED BY <br> <strong>RESNOVA TECH LIMITED</strong>
        </div>
    </div>
</div>

</body>
</html>