<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice - {{ $sell->invoice_no }}</title>
    <style>
        body {
            font-family: 'nikosh', sans-serif;
            font-size: 10pt;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .container { width: 100%; margin: 0 auto; }
        .header-table {
            width: 100%;
            border-bottom: 1px solid #999;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .company-info { width: 60%; vertical-align: top; }
        .invoice-info { width: 40%; text-align: right; vertical-align: top; }
        .company-name { font-size: 16pt; font-weight: bold; margin-bottom: 5px; }
        
        .customer-box {
            background-color: #f9f9f9;
            padding: 10px;
            border-left: 3px solid #666;
            margin-bottom: 15px;
        }
        
        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.items-table th {
            background-color: #eee;
            border: 1px solid #ccc;
            padding: 5px;
            text-align: left;
            font-weight: bold;
        }
        table.items-table td {
            border: 1px solid #ccc;
            padding: 5px;
        }
        
        /* Summary Layout */
        .summary-layout-table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-layout-table td { vertical-align: top; padding: 0; }
        
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-table td {
            padding: 4px 8px;
            text-align: right;
            border-bottom: 1px solid #eee;
        }
        .total-row td {
            font-weight: bold;
            background-color: #eee;
            border-top: 1px solid #999;
        }
        
        .footer-note {
            margin-top: 20px;
            font-size: 8pt;
            border-top: 1px dashed #ccc;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <table class="header-table">
            <tr>
                <td class="company-info">
                    <div class="company-name">{{ $company['name'] ?? 'My Pharmacy' }}</div>
                    <div>{{ $company['address'] ?? '' }}</div>
                    <div>{{ $company['phone'] ?? '' }}</div>
                </td>
                <td class="invoice-info">
                    <h3 style="margin:0;">INVOICE</h3>
                    <div># {{ $sell->invoice_no }}</div>
                    <div>{{ \Carbon\Carbon::parse($sell->sell_date)->format('d M, Y') }}</div>
                </td>
            </tr>
        </table>

        <div class="customer-box">
            <strong>Customer:</strong> {{ $sell->customer->name ?? 'Walk-in' }} <br>
            {{ $sell->customer->phone ?? '' }}
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="50%">Product</th>
                    <th width="15%" style="text-align: center;">Qty</th>
                    <th width="15%" style="text-align: right;">Price</th>
                    <th width="15%" style="text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sell->details as $key => $item)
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
                    <td>{{ $key + 1 }}</td>
                    <td>
                        {{ $product->product_name ?? 'Item' }}
                        @if($sellType !== 'unit')
                            <br><small>({{ $qty }} {{ ucfirst($sellType) }})</small>
                        @endif
                    </td>
                    <td style="text-align: center;">{{ $totalUnits }}</td>
                    <td style="text-align: right;">{{ number_format($unitPrice, 2) }}</td>
                    <td style="text-align: right;">{{ number_format($lineTotal, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <table class="summary-layout-table">
            <tr>
                <td style="width: 50%;">
                    <div class="footer-note bn">
                        <ol style="padding-left: 15px; margin: 0; line-height: 1.3;">
                            <li>ক্যাশ মেমো ছাড়া বিক্রিত ঔষধ ফেরৎ নেয়া হয় না।</li>
                            <li>ওষুধের পরিবর্তে ক্যাশ টাকা ফেরত দেয়া হয় না।</li>
                            <li>ফ্রিজিং আইটেম ফেরৎ বা পরিবর্তন করা হয় না।</li>
                        </ol>
                    </div>
                </td>
                <td style="width: 50%;">
                    <table class="summary-table">
                        <tr>
                            <td>Subtotal:</td>
                            <td>{{ number_format($sell->sub_total, 2) }}</td>
                        </tr>
                        @if($sell->discount > 0)
                        <tr>
                            <td>Discount:</td>
                            <td>- {{ number_format($sell->discount, 2) }}</td>
                        </tr>
                        @endif
                        <tr class="total-row">
                            <td>Total:</td>
                            <td>{{ number_format($sell->grand_total, 2) }}</td>
                        </tr>
                        <tr>
                            <td>Paid:</td>
                            <td>{{ number_format($sell->paid_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td>Due:</td>
                            <td>{{ number_format($sell->due_amount, 2) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
        
        <div style="text-align: center; margin-top: 15px; font-size: 8pt; color: #777;">
            DEVELOPED BY RESNOVA TECH LIMITED
        </div>
    </div>
</body>
</html>