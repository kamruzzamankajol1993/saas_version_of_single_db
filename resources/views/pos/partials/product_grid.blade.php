@forelse($products as $product)
<div class="col">
    <div class="card product-card h-100" role="button" data-product-id="{{ $product->id }}">
        @if(!empty($product->product_image))
            <img src="{{ asset($product->product_image) }}" class="card-img-top" alt="{{ $product->product_name }}" style="height: 120px; object-fit: contain;">
        @else
            <div class="img-placeholder d-flex align-items-center justify-content-center bg-light" style="height: 120px;">
                <i class="fa-solid fa-camera fa-2x text-muted"></i>
            </div>
        @endif
        <div class="card-body p-2 text-center">
            {{-- 1. Product Name (Product Type) --}}
            <h6 class="card-title mb-1 small fw-bold">
                {{ $product->product_name }} 
                <span class="text-muted">({{ $product->productType->name ?? 'N/A' }})</span>
            </h6>

            {{-- 2. Group Name --}}
            <p class="mb-1 text-muted" style="font-size: 0.75rem;">
                {{ $product->medicineGroup->name ?? 'No Group' }}
            </p>

            {{-- 3. Price / Sell Type (Logic Updated) --}}
            <div class="product-price fw-bold text-primary small">
                @php
                    $sellTypeName = $product->sellType->name ?? 'Single Unit';
                    $displayPrice = 0;

                    // Logic to determine price based on Sell Type
                    if ($sellTypeName === 'Full Box') {
                        $displayPrice = $product->selling_price_per_box;
                    } elseif ($sellTypeName === 'Full Stripe') {
                        $displayPrice = $product->selling_price_per_stripe;
                    } else {
                        // Default for Single Unit or Per Unit
                        $displayPrice = $product->per_unit_selling_price;
                    }
                @endphp
                
                ৳{{ number_format($displayPrice, 2) }} / {{ $sellTypeName }}
            </div>
        </div>
    </div>
</div>
@empty
<div class="col-12 text-center py-5">
    <p class="text-muted">No products found.</p>
</div>
@endforelse