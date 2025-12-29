@extends('admin.master.master')
@section('title', 'Edit Product')
@section('css')
    {{-- Select2 CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">
    
    <style>
        /* --- Form Styling --- */
        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
            font-weight: 600;
            color: #344767;
        }
        .form-label {
            font-weight: 500;
            font-size: 0.85rem;
            color: #344767;
            margin-bottom: 0.5rem;
        }
        .form-control, .form-select {
            font-size: 0.9rem;
            padding: 0.6rem 0.75rem;
            border-color: #d2d6da;
        }
        .text-danger {
            color: #fd5c70 !important;
        }
        
        /* --- Radio Button Styling --- */
        .sell-type-radio-group {
            display: flex;
            gap: 15px;
            align-items: center;
            height: 42px; /* Match input height */
        }
        .custom-radio-item {
            display: flex;
            align-items: center;
            cursor: pointer;
            margin-bottom: 0;
        }
        .custom-radio-item input[type="radio"] {
            margin-right: 6px;
            transform: scale(1.2);
            accent-color: #5e72e4;
            cursor: pointer;
        }

        /* --- Readonly Input Style --- */
        .bg-readonly {
            background-color: #e9ecef !important;
            cursor: not-allowed;
            color: #6c757d;
            font-weight: 600;
        }

        /* --- Select2 Customization --- */
        .select2-container .select2-selection--single {
            height: 42px;
            border: 1px solid #d2d6da;
            border-radius: 0.5rem;
            padding: 6px 12px;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px;
            right: 10px;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 28px;
            color: #495057;
            padding-left: 0;
        }
        .select2-container {
            width: 100% !important;
        }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        <div class="row mb-4">
            <div class="col-12">
                <h4 class="mb-0">Edit Product: {{ $product->product_name }}</h4>
            </div>
        </div>

       <form action="@if(function_exists('tenant') && tenant('id')){{ route('tenant.product.update', [tenant('id'), $product->id]) }}@else{{ route('product.update', $product->id) }}@endif" method="POST" enctype="multipart/form-data" id="productForm">
            @csrf
            @method('PUT')
            
            <div class="card mb-4 shadow-sm">
                <div class="card-header">
                    <i class="fas fa-info-circle me-2"></i> Basic Information
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Product Name <span class="text-danger">*</span></label>
                            <input type="text" name="product_name" class="form-control" value="{{ old('product_name', $product->product_name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Sell Type <span class="text-danger">*</span></label>
                            <div class="sell-type-radio-group p-2 border rounded bg-white">
                                @foreach($sellTypes as $index => $type)
                                <label class="custom-radio-item">
                                    <input type="radio" 
                                           name="sell_type_id" 
                                           value="{{ $type->id }}" 
                                           data-name="{{ strtolower($type->name) }}"
                                           {{ $product->sell_type_id == $type->id ? 'checked' : '' }}
                                           required>
                                    <span>{{ $type->name }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Product Code <span class="text-danger">*</span></label>
                            {{-- Readonly, value comes from DB --}}
                            <input type="text" name="product_code" class="form-control bg-readonly" value="{{ old('product_code', $product->product_code) }}" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Product Image</label>
                            <input type="file" accept="image/*" name="product_image" class="form-control" id="imageInput">
                            <small class="text-muted">Allowed types: jpeg, png, jpg, webp. Max size: 2MB.</small>
                            
                            <div id="image-preview" class="mt-2">
                                @if($product->product_image)
                                    <img src="{{ asset($product->product_image) }}" style="height: 80px; border-radius: 5px; border: 1px solid #ddd;">
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Short Description</label>
                        <textarea name="short_description" id="summernote" class="form-control">{{ old('short_description', $product->short_description) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="card mb-4 shadow-sm">
                <div class="card-header">
                    <i class="fas fa-sitemap me-2"></i> Classification & Logistics
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Product Type <span class="text-danger">*</span></label>
                            <select name="product_type_id" class="form-select select2" required>
                                <option value="">Select Type</option>
                                @foreach($productTypes as $type)
                                    <option value="{{ $type->id }}" {{ $product->product_type_id == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Medicine Group <span class="text-danger">*</span></label>
                            <select name="group_id" class="form-select select2" required>
                                <option value="">Select Group</option>
                                @foreach($medicineGroups as $group)
                                    <option value="{{ $group->id }}" {{ $product->group_id == $group->id ? 'selected' : '' }}>{{ $group->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Brand Name <span class="text-danger">*</span></label>
                            <select name="brand_id" class="form-select select2" required>
                                <option value="">Select Brand</option>
                                @foreach($brands as $brand)
                                    <option value="{{ $brand->id }}" {{ $product->brand_id == $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Supplier </label>
                            <select name="supplier_id" class="form-select select2" >
                                <option value="">Select Supplier</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" {{ $product->supplier_id == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Rack Location</label>
                            <select name="rack_id" class="form-select select2" >
                                <option value="">Select Rack</option>
                                @foreach($racks as $rack)
                                    <option value="{{ $rack->id }}" {{ $product->rack_id == $rack->id ? 'selected' : '' }}>{{ $rack->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Category</label>
                            <select name="category_id" id="category_id" class="form-select select2">
                                <option value="">Select Category</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ $product->category_id == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Sub Category</label>
                            <select name="child_category_id" id="child_category_id" class="form-select select2">
                                <option value="">Select Sub Category</option>
                                {{-- Loop to show existing subcategories if any --}}
                                @if(isset($child_categories))
                                    @foreach($child_categories as $child)
                                        <option value="{{ $child->id }}" {{ $product->child_category_id == $child->id ? 'selected' : '' }}>{{ $child->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-tags me-2"></i> Pricing & Unit Configuration
                </div>
                <div class="card-body">
                    
                    <div class="row align-items-center mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Min Discount (%) <span class="text-danger">*</span></label>
                            <input type="number" name="min_discount" class="form-control" value="{{ old('min_discount', $product->min_discount) }}" step="0.01" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Max Discount (%) <span class="text-danger">*</span></label>
                            <input type="number" name="max_discount" class="form-control" value="{{ old('max_discount', $product->max_discount) }}" step="0.01" required>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div id="box_config_section">
                        <h6 class="text-muted text-uppercase font-weight-bold mb-3" style="font-size: 0.75rem; letter-spacing: 1px;">Packaging Configuration</h6>
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <label class="form-label">Unit per Stripe <span class="text-danger">*</span></label>
                                <input type="number" name="total_unit_per_stripe" id="total_unit_per_stripe" class="form-control calc-trigger" value="{{ $product->total_unit_per_stripe }}" min="1" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Stripe per Box <span class="text-danger">*</span></label>
                                <input type="number" name="total_stripe_per_box" id="total_stripe_per_box" class="form-control calc-trigger" value="{{ $product->total_stripe_per_box }}" min="1" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Total Medicine Qty <span class="text-danger">*</span></label>
                                <input type="number" name="total_medicine_quantity_per_box" id="total_medicine_qty" class="form-control bg-readonly" readonly value="{{ $product->total_medicine_quantity_per_box }}" required>
                                <small class="text-muted">Auto-calculated (Units × Stripes)</small>
                            </div>
                        </div>
                        <hr class="my-4">
                    </div>

                    <h6 class="text-muted text-uppercase font-weight-bold mb-3" style="font-size: 0.75rem; letter-spacing: 1px;">Buying Prices</h6>
                    <div class="row mb-4">
                        {{-- Buying Price Box --}}
                        <div class="col-md-6" id="box_buying_price_container">
                            <div class="form-group">
                                <label class="form-label">Buying Price (Per Box) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" name="buying_price_per_box" id="buying_price_per_box" class="form-control calc-trigger" value="{{ $product->buying_price_per_box }}" placeholder="0.00">
                                </div>
                            </div>
                        </div>

                        {{-- Buying Price Unit --}}
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Buying Price (Per Unit) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" name="per_unit_buying_price" id="per_unit_buying_price" class="form-control" value="{{ $product->per_unit_buying_price }}" placeholder="0.00" required>
                                </div>
                                <small class="text-muted text-end d-block" id="buy_unit_note">Auto-calculated</small>
                            </div>
                        </div>
                    </div>

                    <h6 class="text-muted text-uppercase font-weight-bold mb-3" style="font-size: 0.75rem; letter-spacing: 1px;">Selling Prices</h6>
                    <div class="row">
                        {{-- Selling Price Box --}}
                        <div class="col-md-6" id="box_selling_price_container">
                            <div class="form-group">
                                <label class="form-label">Selling Price (Per Box) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" name="selling_price_per_box" id="selling_price_per_box" class="form-control calc-trigger" value="{{ $product->selling_price_per_box }}" placeholder="0.00">
                                </div>
                            </div>
                        </div>

                        {{-- Selling Price Unit --}}
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Selling Price (Per Unit) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" name="per_unit_selling_price" id="per_unit_selling_price" class="form-control" value="{{ $product->per_unit_selling_price }}" placeholder="0.00" required>
                                </div>
                                <small class="text-muted text-end d-block" id="sell_unit_note">Auto-calculated</small>
                            </div>
                        </div>
                    </div>

                    <hr class="mt-4">

                    <div class="form-check form-switch ps-0">
                        <label class="form-check-label text-body ms-3 text-truncate w-80 mb-0" for="available_status">Active Status</label>
                        <input class="form-check-input ms-auto" type="checkbox" name="available_status" id="available_status" value="1" {{ $product->available_status ? 'checked' : '' }}>
                    </div>

                </div>
            </div>

            <div class="row">
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-lg btn-primary px-5">
                        <i class="fas fa-save me-1"></i> Update Product
                    </button>
                </div>
            </div>
        </form>
    </div>
</main>
@endsection

@section('script')
{{-- Select2 JS --}}
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // --- Initialize Select2 ---
    $('.select2').select2({
        width: '100%',
        theme: 'default' 
    });

    // --- Elements ---
    const sellTypeRadios = document.querySelectorAll('input[name="sell_type_id"]');
    const boxConfigSection = document.getElementById('box_config_section');
    
    // Containers
    const boxBuyingPriceContainer = document.getElementById('box_buying_price_container');
    const boxSellingPriceContainer = document.getElementById('box_selling_price_container');
    
    // Notes
    const buyUnitNote = document.getElementById('buy_unit_note');
    const sellUnitNote = document.getElementById('sell_unit_note');
    
    // Inputs
    const unitPerStripeInput = document.getElementById('total_unit_per_stripe');
    const stripePerBoxInput = document.getElementById('total_stripe_per_box');
    const totalQtyInput = document.getElementById('total_medicine_qty');
    
    const buyingPriceBoxInput = document.getElementById('buying_price_per_box');
    const buyingPriceUnitInput = document.getElementById('per_unit_buying_price');
    
    const sellingPriceBoxInput = document.getElementById('selling_price_per_box');
    const sellingPriceUnitInput = document.getElementById('per_unit_selling_price');

    // --- 1. Toggle Logic based on Sell Type Radio ---
    function handleSellTypeChange() {
        let selectedRadio = document.querySelector('input[name="sell_type_id"]:checked');
        if (!selectedRadio) return;

        let typeName = selectedRadio.getAttribute('data-name');
        let isSingle = typeName.includes('single'); 

        if (isSingle) {
            // --- Mode: Single Unit ---
            boxConfigSection.style.display = 'none';
            boxBuyingPriceContainer.style.display = 'none';
            boxSellingPriceContainer.style.display = 'none';

            buyingPriceBoxInput.disabled = true;
            sellingPriceBoxInput.disabled = true;

            // Enable Unit Inputs (Editable)
            buyingPriceUnitInput.readOnly = false;
            buyingPriceUnitInput.classList.remove('bg-readonly');
            buyUnitNote.style.display = 'none';
            
            sellingPriceUnitInput.readOnly = false;
            sellingPriceUnitInput.classList.remove('bg-readonly');
            sellUnitNote.style.display = 'none';

        } else {
            // --- Mode: Box / Stripe (Default) ---
            boxConfigSection.style.display = 'block';
            boxBuyingPriceContainer.style.display = 'block';
            boxSellingPriceContainer.style.display = 'block';

            buyingPriceBoxInput.disabled = false;
            sellingPriceBoxInput.disabled = false;

            // Make Unit Inputs Readonly (Calculated)
            buyingPriceUnitInput.readOnly = true;
            buyingPriceUnitInput.classList.add('bg-readonly');
            buyUnitNote.style.display = 'block';
            
            sellingPriceUnitInput.readOnly = true;
            sellingPriceUnitInput.classList.add('bg-readonly');
            sellUnitNote.style.display = 'block';
        }
    }

    sellTypeRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            handleSellTypeChange();
            // Optional: Recalculate if switching back to Box mode to ensure data consistency
            if (!this.getAttribute('data-name').includes('single')) {
                calculateTotals();
            }
        });
    });

    // --- 2. Calculation Logic ---
    function calculateTotals() {
        let selectedRadio = document.querySelector('input[name="sell_type_id"]:checked');
        // Do not calc if single mode
        if(selectedRadio && selectedRadio.getAttribute('data-name').includes('single')) return;

        let units = parseFloat(unitPerStripeInput.value) || 0;
        let stripes = parseFloat(stripePerBoxInput.value) || 0;
        let total = units * stripes;
        totalQtyInput.value = total;

        let boxBuyPrice = parseFloat(buyingPriceBoxInput.value) || 0;
        if (total > 0) {
            buyingPriceUnitInput.value = (boxBuyPrice / total).toFixed(2);
        } else {
            buyingPriceUnitInput.value = 0;
        }

        let boxSellPrice = parseFloat(sellingPriceBoxInput.value) || 0;
        if (total > 0) {
            sellingPriceUnitInput.value = (boxSellPrice / total).toFixed(2);
        } else {
            sellingPriceUnitInput.value = 0;
        }
    }

    const calcTriggers = document.querySelectorAll('.calc-trigger');
    calcTriggers.forEach(input => {
        input.addEventListener('input', calculateTotals);
    });

    // --- 3. AJAX for Subcategory ---
    // --- 4. AJAX for Subcategory ---
    $('#category_id').on('change', function() {
        let categoryId = $(this).val();
        let $subCatSelect = $('#child_category_id');
        $subCatSelect.empty().append('<option value="">Select Sub Category</option>');
        
        if (categoryId) {
            // Define the route with a placeholder ':id'
            let url = "@if(function_exists('tenant') && tenant('id')){{ route('tenant.product.get-subcategories', [tenant('id'), ':id']) }}@else{{ route('product.get-subcategories', ':id') }}@endif";
            // Replace placeholder with actual ID
            url = url.replace(':id', categoryId);

            $.get(url, function(data) {
                $.each(data, function(key, value) {
                    $subCatSelect.append('<option value="' + value.id + '">' + value.name + '</option>');
                });
            });
        }
    });

    // --- 4. Image Preview ---
    $('#imageInput').on('change', function(event) {
        const file = event.target.files[0];
        const previewContainer = document.getElementById('image-preview');
        previewContainer.innerHTML = '';
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.style.height = '80px';
                img.style.borderRadius = '5px';
                img.style.border = '1px solid #ddd';
                previewContainer.appendChild(img);
            }
            reader.readAsDataURL(file);
        }
    });

    $('#productForm').on('submit', function(e) {
        let isValid = true;
        let errorMessages = [];

        // A. Validate Discounts
        const minDiscount = parseFloat($('input[name="min_discount"]').val()) || 0;
        const maxDiscount = parseFloat($('input[name="max_discount"]').val()) || 0;

        if (minDiscount > maxDiscount) {
            isValid = false;
            errorMessages.push("<b>Min Discount</b> cannot be greater than Max Discount.");
        }

        // B. Validate Sell Type Logic (If Box Mode is active)
        const selectedRadio = document.querySelector('input[name="sell_type_id"]:checked');
        const isSingle = selectedRadio && selectedRadio.getAttribute('data-name').includes('single');

        if (!isSingle) {
            // Box Mode Validation
            const units = parseFloat($('#total_unit_per_stripe').val()) || 0;
            const stripes = parseFloat($('#total_stripe_per_box').val()) || 0;
            
            if (units <= 0) {
                isValid = false;
                errorMessages.push("<b>Unit per Stripe</b> must be greater than 0.");
            }
            if (stripes <= 0) {
                isValid = false;
                errorMessages.push("<b>Stripe per Box</b> must be greater than 0.");
            }

            // Check if Buying Price is greater than Selling Price (Warning/Error)
            const buyPrice = parseFloat($('#buying_price_per_box').val()) || 0;
            const sellPrice = parseFloat($('#selling_price_per_box').val()) || 0;
            
            if (buyPrice > sellPrice) {
                // This is often a business logic error, checking strictly here:
                // isValid = false; 
                // errorMessages.push("Buying Price cannot be greater than Selling Price.");
            }
        }

        // C. Validate Image (Size & Type)
        const fileInput = document.getElementById('imageInput');
        if (fileInput.files.length > 0) {
            const file = fileInput.files[0];
            const fileSizeMB = file.size / 1024 / 1024;
            const validTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];

            if (!validTypes.includes(file.type)) {
                isValid = false;
                errorMessages.push("<b>Invalid Image Type.</b> Allowed: jpeg, jpg, png, webp.");
            }
            if (fileSizeMB > 2) {
                isValid = false;
                errorMessages.push("<b>Image too large.</b> Max size is 2MB.");
            }
        }

        // D. Final Check
        if (!isValid) {
            e.preventDefault(); // Stop form submission
            
            // Show errors using SweetAlert (or standard alert)
            Swal.fire({
                icon: 'error',
                title: 'Validation Error',
                html: errorMessages.join('<br>'),
                confirmButtonColor: '#d33'
            });
        }
    });

    // --- Initialize ---
    $('#summernote').summernote({ height: 150 });
    
    // Set initial state based on database values loaded on page
    handleSellTypeChange();
});
</script>
@endsection