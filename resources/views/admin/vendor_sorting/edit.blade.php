@extends('admin.master.master')

@section('title', 'Edit Sorting Item')

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-edit me-2 text-primary"></i> Editing: {{ $item->product_name }}</h5>
                </div>
                <div class="card-body">
                    {{-- Dynamic Route for Update --}}
                    <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.vendor_sorting.update', [tenant('id'), $item->id]) }}@else{{ route('vendor_sorting.update', $item->id) }}@endif" method="POST">
                        @csrf
                        @method('PUT')

                        {{-- Hidden Price Info for JS Calculation --}}
                        <input type="hidden" id="sell_type" value="{{ $product->sellType->name ?? '' }}">
                        <input type="hidden" id="buying_price_box" value="{{ $product->buying_price_per_box ?? 0 }}">
                        <input type="hidden" id="unit_buying_price_piece" value="{{ $product->buying_price ?? 0 }}">

                        <div class="mb-3">
                            <label class="form-label fw-bold">Quantity</label>
                            <input type="number" class="form-control" name="quantity" value="{{ old('quantity', $item->quantity) }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Buying Price</label>
                            <input type="text" class="form-control bg-light" id="buying_price" name="buying_price" value="{{ old('buying_price', $item->buying_price) }}" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold d-block">Purchase Type</label>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input purchase-type-radio" type="radio" name="purchase_type" id="type_piece" value="piece" {{ $item->purchase_type == 'piece' ? 'checked' : '' }}>
                                <label class="form-check-label" for="type_piece">Piece</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input purchase-type-radio" type="radio" name="purchase_type" id="type_box" value="box" {{ $item->purchase_type == 'box' ? 'checked' : '' }}>
                                <label class="form-check-label" for="type_box">Box</label>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold d-block">Status</label>
                            @php $statuses = ['normal', 'emergency', 'sort', 'customer_need']; @endphp
                            @foreach($statuses as $status)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="status" id="status_{{ $status }}" value="{{ $status }}" {{ $item->status == $status ? 'checked' : '' }}>
                                <label class="form-check-label" for="status_{{ $status }}">
                                    @if($status == 'emergency') <span class="text-danger">Emergency</span>
                                    @elseif($status == 'sort') <span class="text-warning">Short</span>
                                    @elseif($status == 'customer_need') <span class="text-info">Customer Need</span>
                                    @else Normal @endif
                                </label>
                            </div>
                            @endforeach
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="javascript:history.back()" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Update Item</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</main>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Price Calculation Logic based on Purchase Type
    const calculatePrice = () => {
        // Safe check for sell type string (case insensitive)
        const sellType = (document.getElementById('sell_type').value || '').toLowerCase();
        const boxPrice = parseFloat(document.getElementById('buying_price_box').value) || 0;
        const piecePrice = parseFloat(document.getElementById('unit_buying_price_piece').value) || 0;
        
        const selectedRadio = document.querySelector('.purchase-type-radio:checked');
        if(!selectedRadio) return;
        const selectedType = selectedRadio.value;
        
        const priceInput = document.getElementById('buying_price');
        let newPrice = 0;

        // Logic: If product is 'Single Unit', price is always box/unit price (same).
        // If it's strip/box based, price changes based on selection.
        if (sellType.includes('single')) {
            newPrice = piecePrice; 
        } else {
            newPrice = (selectedType === 'piece') ? piecePrice : boxPrice;
        }
        
        priceInput.value = newPrice.toFixed(2);
    };

    document.querySelectorAll('.purchase-type-radio').forEach(radio => {
        radio.addEventListener('change', calculatePrice);
    });
});
</script>
@endsection