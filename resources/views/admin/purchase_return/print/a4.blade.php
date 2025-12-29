<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Return Invoice - {{ $return->return_invoice_no }}</title>
    <style>
        body { 
            font-family: 'nikosh', sans-serif; 
            font-size: 12px; 
            color: #333; 
        }
        .header { 
            width: 100%; 
            border-bottom: 2px solid #ddd; 
            padding-bottom: 10px; 
            margin-bottom: 20px; 
        }
        .col-left { 
            float: left; 
            width: 60%; 
        }
        .col-right { 
            float: right; 
            width: 40%; 
            text-align: right; 
        }
        .clear { clear: both; }
        
        .invoice-title { 
            font-size: 24px; 
            font-weight: bold; 
            color: #dc3545; /* Red color for Return */
            margin-bottom: 5px; 
            text-transform: uppercase;
        }
        .company-name { 
            font-size: 18px; 
            font-weight: bold; 
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 15px; 
        }
        th { 
            background-color: #f8f9fa; 
            border: 1px solid #ddd; 
            padding: 8px; 
            text-align: left; 
        }
        td { 
            border: 1px solid #ddd; 
            padding: 8px; 
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-danger { color: #dc3545; }
        
        .totals { 
            margin-top: 20px; 
            width: 40%; 
            float: right; 
        }
        .totals td { 
            border: none; 
            padding: 5px; 
        }
        .fw-bold { font-weight: bold; }
        
        .footer {
            position: absolute; 
            bottom: 0; 
            width: 100%; 
            text-align: center; 
            border-top: 1px solid #ddd; 
            padding-top: 10px;
            font-size: 10px;
            color: #777;
        }
    </style>
</head>
<body>

    <div class="header">
        <div class="col-left">
            {{-- Company Logo (Optional) --}}
            {{-- <img src="{{ public_path($company->logo) }}" style="height: 50px;"> --}}
            
            <div class="company-name">{{ $company->system_name ?? 'Company Name' }}</div>
            <div>{{ $company->address ?? 'Company Address' }}</div>
            <div>Phone: {{ $company->phone ?? '' }}</div>
            <div>Email: {{ $company->email ?? '' }}</div>
        </div>
        <div class="col-right">
            <div class="invoice-title">PURCHASE RETURN</div>
            <div># {{ $return->return_invoice_no }}</div>
            <div>Date: {{ \Carbon\Carbon::parse($return->return_date)->format('d M, Y') }}</div>
            <div style="margin-top: 5px;">
                Ref Purchase: <strong>{{ $return->originalPurchase->invoice_no ?? 'N/A' }}</strong>
            </div>
        </div>
        <div class="clear"></div>
    </div>

    <div style="margin-bottom: 20px;">
        <strong>Return To (Supplier):</strong><br>
        <span style="font-size: 14px; font-weight: bold;">{{ $return->supplier->name }}</span><br>
        {{ $return->supplier->company_name }}<br>
        {{ $return->supplier->phone }}<br>
        {{ $return->supplier->address }}
    </div>

    <table>
        <thead>
            <tr>
                <th width="5%">SL</th>
                <th width="40%">Product Details</th>
                <th width="15%" class="text-center">Return Qty</th>
                <th width="15%" class="text-right">Unit Price</th>
                <th width="25%" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($return->details as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>
                    <strong>{{ $item->product->product_name ?? 'Unknown' }}</strong>
                    @if($item->return_reason)
                        <br><small style="color: #666;">Reason: {{ $item->return_reason }}</small>
                    @endif
                </td>
                <td class="text-center">{{ $item->quantity }}</td>
                <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                <td class="text-right">{{ number_format($item->return_subtotal, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="text-right fw-bold">Total Return Amount:</td>
            <td class="text-right fw-bold text-danger">{{ number_format($return->total_return_amount, 2) }}</td>
        </tr>
        <tr>
            <td class="text-right">Refunded Amount:</td>
            <td class="text-right">{{ number_format($return->refunded_amount, 2) }}</td>
        </tr>
        <tr style="border-top: 2px solid #333;">
            <td class="text-right fw-bold" style="font-size: 13px;">Due / Credit Balance:</td>
            <td class="text-right fw-bold" style="font-size: 13px;">{{ number_format($return->due_amount, 2) }}</td>
        </tr>
        @if($return->payment_type)
        <tr>
            <td class="text-right">Payment Method:</td>
            <td class="text-right">{{ $return->payment_type }}</td>
        </tr>
        @endif
    </table>

    <div class="clear"></div>

    @if($return->note)
    <div style="margin-top: 20px; border: 1px dashed #ccc; padding: 10px;">
        <strong>Note:</strong> {{ $return->note }}
    </div>
    @endif
    
    <div class="footer">
        <p>This is a computer-generated document. No signature is required.</p>
        <p>Generated by {{ config('app.name') }}</p>
    </div>

</body>
</html>