<div class="row mb-3">
    <div class="col-6">
        <h5 class="fw-bold text-primary">{{ $exchange->invoice_no }}</h5>
        <small>Date: {{ \Carbon\Carbon::parse($exchange->exchange_date)->format('d M, Y') }}</small>
    </div>
    <div class="col-6 text-end">
        <h6 class="fw-bold">{{ $exchange->customer->name ?? 'Walk-in' }}</h6>
        <small>Ref: {{ $exchange->originalSell->invoice_no ?? '' }}</small>
    </div>
</div>

{{-- RETURNED ITEMS --}}
<div class="table-responsive mb-3">
    <h6 class="text-danger border-bottom pb-1">Returned Items</h6>
    <table class="table table-sm table-bordered">
        <thead class="bg-light">
            <tr><th>Product</th><th>Type</th><th>Qty</th><th class="text-end">Total</th></tr>
        </thead>
        <tbody>
            @foreach($exchange->details->where('type', 'return') as $item)
            <tr>
                <td>{{ $item->product->product_name }}</td>
                <td>{{ $item->sell_type }}</td>
                <td>{{ $item->quantity }}</td>
                <td class="text-end">{{ number_format($item->sub_total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- NEW ITEMS --}}
<div class="table-responsive mb-3">
    <h6 class="text-success border-bottom pb-1">New Purchased Items</h6>
    <table class="table table-sm table-bordered">
        <thead class="bg-light">
            <tr><th>Product</th><th>Type</th><th>Qty</th><th class="text-end">Total</th></tr>
        </thead>
        <tbody>
            @foreach($exchange->details->where('type', 'new') as $item)
            <tr>
                <td>{{ $item->product->product_name }}</td>
                <td>{{ $item->sell_type }}</td>
                <td>{{ $item->quantity }}</td>
                <td class="text-end">{{ number_format($item->sub_total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- SUMMARY --}}
<div class="row">
    <div class="col-md-6 offset-md-6">
        <table class="table table-sm">
            <tr><td>Total New Purchase:</td><td class="text-end text-success">{{ number_format($exchange->new_purchase_amount, 2) }}</td></tr>
            <tr><td>Less: Returned:</td><td class="text-end text-danger">- {{ number_format($exchange->returned_amount, 2) }}</td></tr>
            <tr class="fw-bold border-top">
                <td>Balance:</td>
                <td class="text-end">
                    @if($exchange->payable_amount > 0)
                        <span class="text-primary">+ {{ number_format($exchange->payable_amount, 2) }} (Paid)</span>
                    @elseif($exchange->refundable_amount > 0)
                        <span class="text-warning">- {{ number_format($exchange->refundable_amount, 2) }} (Refunded)</span>
                    @else
                        0.00
                    @endif
                </td>
            </tr>
        </table>
    </div>
</div>