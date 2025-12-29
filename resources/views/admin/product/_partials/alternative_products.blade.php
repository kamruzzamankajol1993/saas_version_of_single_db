{{-- resources/views/admin/product/_partials/alternative_products.blade.php --}}

<div class="row mb-3">
    <div class="col-md-12">
        <div class="card bg-light border-0">
            <div class="card-body p-2">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    
                    {{-- Left Side: Filters --}}
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <div class="fw-bold text-success me-2">
                            <i class="fas fa-filter"></i> Filter By:
                        </div>

                        {{-- Company (Brand) Filter --}}
                        <div style="width: 160px;">
                            <select class="form-select form-select-sm" id="altFilterBrand">
                                <option value="all">All Companies</option>
                                @foreach($brands as $brand)
                                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Strength Filter --}}
                        <div style="width: 140px;">
                            <select class="form-select form-select-sm" id="altFilterStrength">
                                <option value="all">All Strengths</option>
                                @foreach($strengths as $strength)
                                    <option value="{{ $strength }}">{{ $strength }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Dosage (Type) Filter --}}
                        <div style="width: 150px;">
                            <select class="form-select form-select-sm" id="altFilterType">
                                <option value="all">All Dosages</option>
                                @foreach($productTypes as $type)
                                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Clear Button --}}
                        <button type="button" class="btn btn-sm btn-danger" id="altFilterClear">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    {{-- Right Side: Sorting --}}
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-bold text-success">Sort By:</span>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-info btn-sort" data-sort="name">Name</button>
                            <button type="button" class="btn btn-outline-info btn-sort" data-sort="price">Price</button>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

{{-- Alternatives Table --}}
<div class="table-responsive">
    <table class="table table-bordered table-hover align-middle mb-0" id="alternativeTable">
        <thead class="table-light">
            <tr>
                <th width="10%">Image</th>
                <th width="35%">Product Details</th>
                <th width="20%">Price</th>
                <th width="20%">Company/Type</th>
                <th width="15%">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($alternatives as $alt)
                @php
                    // Prepare data attributes for filtering/sorting
                    $strengthGuess = '';
                    $parts = explode(' ', $alt->product_name, 2);
                    if(isset($parts[1])) $strengthGuess = trim($parts[1]);
                    
                    // Determine Price for sorting
                    $price = $alt->sellType && stripos($alt->sellType->name, 'single') !== false 
                        ? $alt->per_unit_selling_price 
                        : $alt->selling_price_per_box;
                @endphp

                <tr class="alt-row" 
                    data-brand-id="{{ $alt->brand_id }}" 
                    data-type-id="{{ $alt->product_type_id }}" 
                    data-strength="{{ $strengthGuess }}"
                    data-name="{{ strtolower($alt->product_name) }}"
                    data-price="{{ $price }}">
                    
                    <td>
                        <img src="{{ $alt->product_image ? asset($alt->product_image) : 'https://placehold.co/50x50' }}" 
                             class="img-thumbnail" style="height: 50px; width: 50px; object-fit: cover;">
                    </td>
                    <td>
                        <div class="fw-bold text-primary">{{ $alt->product_name }}</div>
                        <small class="text-muted">Code: {{ $alt->product_code }}</small>
                    </td>
                    <td>
                        <span class="fw-bold text-dark">{{ number_format($price, 2) }}</span>
                        <small class="text-muted d-block" style="font-size: 0.75em;">
                            {{ $alt->sellType ? $alt->sellType->name : '' }}
                        </small>
                    </td>
                    <td>
                        <div class="small">{{ $alt->brand->name ?? 'N/A' }}</div>
                        <div class="badge bg-secondary text-light">{{ $alt->productType->name ?? '' }}</div>
                    </td>
                    <td>
                        <a href="{{ route('product.show', $alt->id) }}" class="btn btn-sm btn-primary" target="_blank">
                            <i class="fas fa-eye"></i> View
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted">
                        <i class="fas fa-box-open fa-2x mb-2"></i><br>
                        No alternative medicines found in Group: <strong>{{ $product->medicineGroup->name ?? 'N/A' }}</strong>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Client Side Filtering Script --}}
<script>
    $(document).ready(function() {
        
        function filterRows() {
            const brandVal = $('#altFilterBrand').val();
            const typeVal = $('#altFilterType').val();
            const strengthVal = $('#altFilterStrength').val();

            $('#alternativeTable tbody tr.alt-row').each(function() {
                const row = $(this);
                const rBrand = row.data('brand-id');
                const rType = row.data('type-id');
                const rStrength = row.data('strength');

                let show = true;
                if (brandVal !== 'all' && rBrand != brandVal) show = false;
                if (typeVal !== 'all' && rType != typeVal) show = false;
                if (strengthVal !== 'all' && rStrength != strengthVal) show = false;

                show ? row.show() : row.hide();
            });
        }

        // Event Listeners for Filters
        $('#altFilterBrand, #altFilterType, #altFilterStrength').on('change', filterRows);

        $('#altFilterClear').on('click', function() {
            $('#altFilterBrand').val('all');
            $('#altFilterType').val('all');
            $('#altFilterStrength').val('all');
            filterRows();
        });

        // Event Listeners for Sorting
        $('.btn-sort').on('click', function() {
            const sortType = $(this).data('sort'); // 'name' or 'price'
            const rows = $('#alternativeTable tbody tr.alt-row').get();

            rows.sort(function(a, b) {
                let A, B;
                if (sortType === 'name') {
                    A = $(a).data('name');
                    B = $(b).data('name');
                    return A.localeCompare(B);
                } else {
                    A = parseFloat($(a).data('price'));
                    B = parseFloat($(b).data('price'));
                    return A - B; // Low to High
                }
            });

            $.each(rows, function(index, row) {
                $('#alternativeTable tbody').append(row);
            });
            
            // Toggle active state
            $('.btn-sort').removeClass('active');
            $(this).addClass('active');
        });
    });
</script>