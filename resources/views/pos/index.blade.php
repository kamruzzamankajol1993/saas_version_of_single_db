@extends('pos.master.master')

@section('title', 'POS - Sales')
@section('styles')
  <style>
        /* Visually indicates that the left panel is locked */
        .left-panel.locked {
            opacity: 0.8;
            background-color: #f8f9fa;
        }
        /* Style for the price info box in modal */
        #modal-price-info-box {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 10px;
            font-size: 0.85rem;
            margin-top: 10px;
        }
    </style>
@endsection

@section('body')
   <div class="row g-2">
        <div class="col-lg-5">
            <div class="card left-panel p-2">
                    <div class="cart-top-inputs">
                    <div class="position-relative">
                        <div class="input-group mb-2">
                            {{-- Walk-in Customer will be set here by default via JS --}}
                            <input type="text" id="customer-search" class="form-control" placeholder="Search and select customer...">
                            <input type="hidden" id="selected-customer-id">
                            <button class="btn btn-light border" data-bs-toggle="modal" data-bs-target="#addCustomerModal" type="button"><i class="fa-solid fa-plus text-success"></i></button>
                        </div>
                        <div id="customer-results" class="list-group position-absolute w-100" style="top: 100%; z-index: 1050; display: none; max-height: 200px; overflow-y: auto;"></div>
                    </div>
                    <div class="input-group mb-2">
                        <input type="text" class="form-control" placeholder="Scan barcode or type the number then hit enter">
                        <button class="btn btn-light border" type="button"><i class="fa-solid fa-check text-primary"></i></button>
                    </div>
                </div>

                <div class="cart-table-wrapper">
                        <div class="cart-table-header d-flex justify-content-between align-items-center">
                        <button id="clear-cart-btn" class="btn btn-sm btn-link text-danger"><i class="fa-solid fa-eraser me-1"></i> Clear Cart</button>
                        <button id="delete-selected-btn" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash-can me-1"></i> Delete Selected</button>
                    </div>
                        <div class="cart-table-scroll">
                            <table class="table table-hover cart-table">
                                <thead>
                                    <tr>
                                        <th scope="col" class="text-center" style="width: 1%;"><input class="form-check-input" id="select-all-cart-items" type="checkbox"></th>
                                        <th scope="col">#</th>
                                        <th scope="col">Item</th>
                                        <th scope="col" class="text-center">Qty</th>
                                        <th scope="col" class="text-end">Price</th>
                                        <th scope="col"></th>
                                    </tr>
                                </thead>
                            <tbody id="cart-table-body">
                {{-- Cart items will appear here --}}
            </tbody>
                            </table>
                        </div>
                </div>
                
                    <div class="cart-summary">
                        <div class="d-flex justify-content-between">
                            <p class="mb-1">Subtotal</p>
                            <p id="cart-subtotal" class="mb-1 fw-bold">৳0.00</p>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <p class="mb-1">Discount Type</p>
                            <div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="discountType" id="fixed" value="fixed" checked>
                                    <label class="form-check-label" for="fixed">Fixed</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="discountType" id="percentage" value="percentage">
                                    <label class="form-check-label" for="percentage">%</label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <p class="mb-1">Discount Amount</p>
                            <input type="text" id="cart-discount-input" class="form-control form-control-sm" style="max-width: 120px;" value="0.00">
                        </div>

                        {{-- Shipping Cost Removed --}}
                        
                        <hr class="my-1">
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold">Total Payable</h6>
                            <h6 id="cart-total-payable" class="mb-0 fw-bold grand-total">৳0.00</h6>
                        </div>
                        
                        <hr class="my-1">
                        
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <p class="mb-1">Payment Type</p>
                            <select id="payment-type-select" class="form-select form-select-sm" style="max-width: 140px;">
                                <option value="Cash" selected>Cash</option>
                                <option value="Card">Card</option>
                                <option value="Mobile Banking">Mobile Banking</option>
                            </select>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <p class="mb-1">Total Pay</p>
                            <input type="text" id="cart-total-pay-input" class="form-control form-control-sm" style="max-width: 140px;" value="0.00">
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <p class="mb-1">Due</p>
                            <p id="cart-due" class="mb-1 fw-bold text-danger">৳0.00</p>
                        </div>

                        {{-- COD Amount Removed --}}

                        <div class="mb-2">
                            <label for="order-notes" class="form-label mb-1 small">Order Notes (Optional)</label>
                            <textarea id="order-notes" class="form-control form-control-sm" rows="2"></textarea>
                        </div>
                        
                        <div class="d-flex gap-2 mt-2">
                            <button id="lock-order-btn" class="btn btn-lock w-100"><i class="fa-solid fa-lock"></i></button>
                            <button id="cancel-order-btn" class="btn btn-cancel w-100">Cancel</button>
                            <button id="process-order-btn" class="btn btn-pay w-100">Pay</button>
                        </div>
                    </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card right-panel p-2 main-container">
                {{-- SEARCH AND FILTER BAR --}}
                <div class="row g-2 mb-2">
                    <div class="col-sm-8">
                        <input type="search" id="product-search-input" class="form-control" placeholder="Search product by name or sku...">
                    </div>
                    <div class="col-sm-4">
                        <select class="form-select" id="product-category-select">
                            <option value="" selected>All Categories</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-12 text-end">
                        <button id="reset-filter-btn" class="btn btn-sm btn-danger" style="display: none;">
                            <i class="fa-solid fa-xmark me-1"></i> Reset
                        </button>
                    </div>
                </div>
                
                {{-- Bundle & Animation Buttons Removed --}}

                {{-- DYNAMIC PRODUCT GRID --}}
                <div class="product-grid" id="product-grid-wrapper">
                    <div class="row row-cols-2 row-cols-md-4 row-cols-lg-6 g-2" id="product-grid-container">
                        {{-- Products will be loaded here by AJAX --}}
                    </div>
                    <div id="loading-spinner" class="text-center p-4" style="display: none;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
   </div>

<div class="modal fade" id="productDetailModal" tabindex="-1" aria-labelledby="productDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="productDetailModalLabel">Product Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-5 text-center">
                        <img id="modal-product-image" src="" class="img-fluid rounded mb-3" style="max-height: 250px;" alt="Product Image">
                        
                        {{-- Price Breakdown Info Box (Initially Hidden) --}}
                        <div id="modal-price-info-box" style="display: none;">
                            <p class="mb-1 text-start"><strong>Per Unit Price:</strong> <span id="info-unit-price"></span></p>
                            <p class="mb-1 text-start"><strong>Per Stripe Price:</strong> <span id="info-stripe-price"></span></p>
                            <p class="mb-0 text-start"><strong>Per Box Price:</strong> <span id="info-box-price"></span></p>
                        </div>
                    </div>
                    
                    <div class="col-md-7">
                        {{-- Product Name (Product Type) --}}
                        <h4 id="modal-product-name-type" class="fw-bold"></h4>
                        
                        {{-- Group Name --}}
                        <p class="text-muted mb-2" id="modal-group-name"></p>
                        
                        {{-- Discount Info --}}
                        <p class="text-success fw-bold mb-3" id="modal-discount-info"></p>
                        
                        <hr>

                        {{-- Sell Type Selection Wrapper --}}
                        <div class="mb-3" id="modal-sell-type-wrapper">
                            <label for="modal-sell-type" class="form-label fw-bold">Select Sell Type:</label>
                            <select class="form-select" id="modal-sell-type">
                                {{-- Options generated dynamically --}}
                            </select>
                        </div>

                        {{-- Current Price Display --}}
                        <div class="mb-3">
                            <label class="form-label text-muted small">Price:</label>
                            <h4 class="text-primary fw-bold" id="modal-current-price">৳0.00</h4>
                        </div>

                        {{-- Quantity & Total --}}
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div>
                                <label for="modal-quantity" class="form-label fw-bold">Quantity:</label>
                                <div class="input-group" style="max-width: 150px;">
                                    <button class="btn btn-outline-secondary" type="button" id="modal-quantity-minus">-</button>
                                    <input type="number" id="modal-quantity" class="form-control text-center" value="1" min="1">
                                    <button class="btn btn-outline-secondary" type="button" id="modal-quantity-plus">+</button>
                                </div>
                            </div>
                            
                            <div class="ms-auto text-end">
                                <label class="form-label text-muted small">Total Amount:</label>
                                <h3 class="text-dark fw-bold" id="modal-total-amount">৳0.00</h3>
                            </div>
                        </div>

                        {{-- Add to Cart Button --}}
                        <div class="d-grid">
                            <button class="btn btn-primary btn-lg" id="modal-add-to-cart-btn">
                                <i class="fa-solid fa-cart-plus me-2"></i> Add to Cart
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="invoiceModal" tabindex="-1" aria-labelledby="invoiceModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="invoiceModalLabel">Order Invoice</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="invoice-content">
                {{-- Invoice HTML will be loaded here --}}
            </div>
            <div class="modal-footer">
                <a href="#" id="pos-print-btn" target="_blank" class="btn btn-secondary"><i class="fa-solid fa-receipt me-1"></i> POS Print</a>
                <a href="#" id="a4-print-btn" target="_blank" class="btn btn-primary"><i class="fa-solid fa-print me-1"></i> A4 Print</a>
            </div>
        </div>
    </div>
</div>

@include('pos.include.calculatorModal')

@include('pos.include.expiredProductModal')

@endsection

@section('script')
<script>
$(document).ready(function() {
    let currentPage = 1;
    let nextPageUrl = '';
    let isLoading = false;
    let currentRequest = null;
    let isCartLocked = false;
    const productGridContainer = $('#product-grid-container');
    const loadingSpinner = $('#loading-spinner');
    const productGridWrapper = $('#product-grid-wrapper');
    const invoiceModal = new bootstrap.Modal(document.getElementById('invoiceModal'));
    let cart = [];

    // --- Variables for Modal Logic ---
    let selectedProductData = null;
    let currentUnitPrice = 0; 

    // --- 0. SET DEFAULT WALK-IN CUSTOMER ---
    function setDefaultCustomer() {
        $('#customer-search').val('Walk-in Customer');
        $('#selected-customer-id').val('walk-in-customer');
    }

    // Call on load
    setDefaultCustomer();


    // --- Cancel Order Logic ---
    $('#cancel-order-btn').on('click', function() {
        Swal.fire({
            title: 'Are you sure?',
            text: "This will cancel the current transaction and clear everything.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, cancel it!'
        }).then((result) => {
            if (result.isConfirmed) {
                cart = [];
                renderCart(); 

                $('#cart-discount-input, #cart-total-pay-input').val('0.00');
                $('#order-notes').val('');
                $('input[name="discountType"][value="fixed"]').prop('checked', true);
                   calculateSummary();
                
                // Reset to default walk-in customer
                setDefaultCustomer();

                if (isCartLocked) {
                    $('#lock-order-btn').click(); 
                }

                Swal.fire('Cancelled!', 'The transaction has been cancelled.', 'success');
            }
        });
    });

    // --- Lock Logic ---
    $('#lock-order-btn').on('click', function() {
        isCartLocked = !isCartLocked; 
        const lockIcon = $(this).find('i');
        const leftPanel = $('.left-panel');
        const elementsToToggle = leftPanel.find('input, select, textarea, button').not(this);

        if (isCartLocked) {
            elementsToToggle.prop('disabled', true);
            leftPanel.addClass('locked');
            lockIcon.removeClass('fa-lock').addClass('fa-lock-open');
            $(this).removeClass('btn-lock').addClass('btn-success');
            Swal.fire({ icon: 'info', title: 'Cart Locked', toast: true, position: 'top-end', showConfirmButton: false, timer: 1500 });
        } else {
            elementsToToggle.prop('disabled', false);
            leftPanel.removeClass('locked');
            lockIcon.removeClass('fa-lock-open').addClass('fa-lock');
            $(this).removeClass('btn-success').addClass('btn-lock'); 
            Swal.fire({ icon: 'success', title: 'Cart Unlocked', toast: true, position: 'top-end', showConfirmButton: false, timer: 1500 });
        }
    });

    // --- 1. RENDER CART FUNCTION ---
    function renderCart() {
        const cartBody = $('#cart-table-body');
        cartBody.empty();
        $('#select-all-cart-items').prop('checked', false);

        if (cart.length === 0) {
            cartBody.html('<tr><td colspan="6" class="text-center text-muted p-4">Cart is empty</td></tr>');
            calculateSummary();
            return;
        }

        cart.forEach((item, index) => {
            let itemHtml = '';
            const subtotal = (item.price * item.quantity).toLocaleString();
            
            // Description format: Name \n Group \n Sell Type \n Price
            let itemDescriptionHtml = `
                <strong>${item.productName}</strong><br>
                <small class="text-muted">${item.colorName || ''}</small><br>
                <small class="text-primary">${item.sizeName || ''}</small>
                <br><small class="fw-bold text-dark">Price: ৳${item.price.toLocaleString()}</small>
            `;
            
            if (item.type === 'product') {
                itemHtml = `
                    <tr data-cart-id="${item.id}">
                        <td class="text-center"><input class="form-check-input cart-item-checkbox" type="checkbox" value="${item.id}"></td>
                        <td>${index + 1}</td>
                        <td>${itemDescriptionHtml}</td>
                        <td><div class="input-group input-group-sm qty-control"><button class="btn btn-light border qty-minus" type="button">-</button><input type="text" class="form-control text-center cart-quantity-input" value="${item.quantity}" min="1"><button class="btn btn-light border qty-plus" type="button">+</button></div></td>
                        <td class="text-end">৳${subtotal}</td>
                        <td class="text-center"><button class="btn btn-sm btn-link text-danger remove-item-btn"><i class="fa-solid fa-xmark"></i></button></td>
                    </tr>
                `;
            }
            cartBody.append(itemHtml);
        });
        calculateSummary();
    }

    // --- 2. CALCULATE SUMMARY FUNCTION (Updated: No Shipping/COD) ---
    function calculateSummary() {
        let discountableSubtotal = 0;
        let nonDiscountableSubtotal = 0;

        cart.forEach(item => {
            const itemSubtotal = item.price * item.quantity;
            discountableSubtotal += itemSubtotal;
        });

        const totalSubtotal = discountableSubtotal + nonDiscountableSubtotal;
        const discountType = $('input[name="discountType"]:checked').val();
        const discountValue = parseFloat($('#cart-discount-input').val()) || 0;
        let calculatedDiscount = 0;

        if (discountType === 'percentage') {
            calculatedDiscount = (discountableSubtotal * discountValue) / 100;
        } else {
            calculatedDiscount = discountValue > discountableSubtotal ? discountableSubtotal : discountValue;
        }
        
        const totalPayable = (discountableSubtotal - calculatedDiscount) + nonDiscountableSubtotal; // No Shipping Cost
        const totalPaid = parseFloat($('#cart-total-pay-input').val()) || 0;
        const due = totalPayable - totalPaid;
        
        $('#cart-subtotal').text(`৳${totalSubtotal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`);
        $('#cart-total-payable').text(`৳${totalPayable.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`);
        $('#cart-due').text(`৳${due.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`);
        // No COD input update needed
    }
    
    $('input[name="discountType"]').on('change', calculateSummary);

    function addToCart(item) {
        const existingItem = cart.find(cartItem => cartItem.id === item.id);
        if (existingItem && item.type === 'product') {
            existingItem.quantity += item.quantity;
        } else {
            cart.push(item);
        }
        renderCart();
    }

    // --- 3. FETCH PRODUCTS ---
   function fetchProducts(page = 1, replace = false) {
        if (isLoading) return;
        isLoading = true;
        loadingSpinner.show();

        const data = {
            page: page,
            search: $('#product-search-input').val(),
            category_id: $('#product-category-select').val()
        };

        if(currentRequest) {
            currentRequest.abort();
        }

        // Updated Tenant Condition for Route
        let fetchUrl = @if(function_exists('tenant') && tenant('id')) 
            "{{ route('tenant.pos.products.get', tenant('id')) }}" 
        @else 
            "{{ route('pos.products.get') }}" 
        @endif;

        currentRequest = $.ajax({
            url: fetchUrl,
            type: 'GET',
            data: data,
            success: function(response) {
                if (replace) {
                    productGridContainer.html(response.html);
                } else {
                    productGridContainer.append(response.html);
                }
                nextPageUrl = response.next_page_url;
                currentPage = page;
                checkAndLoadMore();
            },
            error: function(jqXHR, textStatus, errorThrown) {
                if (textStatus !== 'abort') {
                    console.error('Failed to fetch products:', errorThrown);
                    Swal.fire('Error!', 'Could not fetch products.', 'error');
                }
            },
            complete: function() {
                loadingSpinner.hide();
                isLoading = false;
                currentRequest = null;
            }
        });
    }

    fetchProducts(1, true);

    function checkAndLoadMore() {
        if (!isLoading && nextPageUrl && productGridWrapper.prop('scrollHeight') <= productGridWrapper.prop('clientHeight')) {
            const nextPage = new URL(nextPageUrl).searchParams.get('page');
            fetchProducts(nextPage);
        }
    }

    function debounce(func, delay) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), delay);
        };
    }

    $('#product-search-input').on('keyup', debounce(function() {
        $('#reset-filter-btn').hide();
        fetchProducts(1, true);
    }, 500));

    $('#product-category-select').on('change', function() {
        $('#reset-filter-btn').hide();
        fetchProducts(1, true);
    });

    $('#reset-filter-btn').on('click', function() {
        fetchProducts(1, true);
        $(this).hide();
    });

    productGridWrapper.on('scroll', function() {
        if (!isLoading && nextPageUrl) {
            const scrollHeight = $(this).prop('scrollHeight');
            const scrollTop = $(this).scrollTop();
            const clientHeight = $(this).prop('clientHeight');
            if (scrollTop + clientHeight >= scrollHeight - 300) {
                const nextPage = new URL(nextPageUrl).searchParams.get('page');
                fetchProducts(nextPage);
            }
        }
    });

    // --- 5. MODAL LOGIC FOR PHARMACY ---
    
    // Click Handler for Product Card
    productGridContainer.on('click', '.product-card', function() {
        const productId = $(this).data('product-id');
        
        // Updated Tenant Condition for Route
        let urlTemplate = @if(function_exists('tenant') && tenant('id')) 
            "{{ route('tenant.pos.products.details', ['tenant' => tenant('id'), 'product' => ':id']) }}"
        @else 
            "{{ route('pos.products.details', ['product' => ':id']) }}"
        @endif;

        let productUrl = urlTemplate.replace(':id', productId);
        
        $.ajax({
            url: productUrl,
            type: 'GET',
            success: function(product) {
                selectedProductData = product;
                populatePharmacyModal(product);
                $('#productDetailModal').modal('show');
            },
            error: function() {
                Swal.fire('Error!', 'Could not fetch product details.', 'error');
            }
        });
    });

    // Function to populate modal data
    function populatePharmacyModal(product) {
        // Basic Info
        const productType = product.product_type ? product.product_type.name : '';
        $('#modal-product-name-type').text(`${product.product_name} (${productType})`);
        $('#modal-group-name').text(product.medicine_group ? product.medicine_group.name : 'No Group');
        
        // Discount Info
        let minDis = parseFloat(product.min_discount) || 0;
        let maxDis = parseFloat(product.max_discount) || 0;
        $('#modal-discount-info').text(`Discount Available: (${minDis}% - ${maxDis}%)`);

        // Image
        const imageUrl = product.product_image ? `{{ asset('') }}${product.product_image}` : 'https://via.placeholder.com/400';
        $('#modal-product-image').attr('src', imageUrl);

        // Sell Type Dropdown Logic
        const sellTypeSelect = $('#modal-sell-type');
        const sellTypeWrapper = $('#modal-sell-type-wrapper');
        sellTypeSelect.empty();
        
        const baseSellType = product.sell_type ? product.sell_type.name : ''; 
        const infoBox = $('#modal-price-info-box');

        // Logic based on Sell Type from DB
        if (baseSellType === 'Single Unit') {
            // Option: Single Unit (Hidden Select)
            sellTypeSelect.append(`<option value="unit" selected>Single Unit</option>`);
            sellTypeWrapper.hide(); 
            infoBox.hide();
        } 
        else if (baseSellType === 'Full Box') {
            // Option: Full Box (Selected & Hidden Wrapper)
            sellTypeSelect.append(`<option value="box" selected>Full Box</option>`);
            sellTypeWrapper.hide(); // Hide the dropdown
            infoBox.hide();
        }
        else if (baseSellType === 'Per Unit') {
            // Options: Per Unit, Full Stripe, Full Box
            sellTypeSelect.append(`<option value="unit">Per Unit</option>`);
            sellTypeSelect.append(`<option value="stripe">Full Stripe</option>`);
            sellTypeSelect.append(`<option value="box">Full Box</option>`);
            sellTypeWrapper.show();

            // Show Detailed Price Info
            $('#info-unit-price').text(`৳${product.per_unit_selling_price}`);
            $('#info-stripe-price').text(`৳${product.selling_price_per_stripe} (${product.total_unit_per_stripe} units/stripe)`);
            $('#info-box-price').text(`৳${product.selling_price_per_box} (${product.total_stripe_per_box} stripes/box)`);
            infoBox.show();
        } 
        else if (baseSellType === 'Full Stripe') {
            // Options: Full Stripe, Full Box
            sellTypeSelect.append(`<option value="stripe">Full Stripe</option>`);
            sellTypeSelect.append(`<option value="box">Full Box</option>`);
            sellTypeWrapper.show();
            
            // Hide detail box for Full Stripe
            infoBox.hide(); 
        }
        else {
            // Fallback
            sellTypeSelect.append(`<option value="unit">Unit</option>`);
            sellTypeWrapper.show();
            infoBox.hide();
        }

        // Reset Quantity
        $('#modal-quantity').val(1);
        
        // Trigger calculation for the first option
        updateModalPricing();
    }

    // Function to calculate and update pricing in modal
    function updateModalPricing() {
        if (!selectedProductData) return;

        const selectedType = $('#modal-sell-type').val(); // unit, stripe, or box
        let price = 0;
        let displayType = '';

        // Get price based on selection
        if (selectedType === 'unit') {
            price = parseFloat(selectedProductData.per_unit_selling_price) || 0;
            displayType = 'Per Unit';
        } else if (selectedType === 'stripe') {
            price = parseFloat(selectedProductData.selling_price_per_stripe) || 0;
            displayType = 'Per Stripe';
        } else if (selectedType === 'box') {
            price = parseFloat(selectedProductData.selling_price_per_box) || 0;
            displayType = 'Per Box';
        }

        currentUnitPrice = price;

        // Update Price Display text
        $('#modal-current-price').text(`৳${price.toFixed(2)} / ${displayType}`);

        // Calculate Total
        const qty = parseInt($('#modal-quantity').val()) || 1;
        const total = price * qty;
        $('#modal-total-amount').text(`৳${total.toFixed(2)}`);
    }

    // Events for modal interaction
    $('#modal-sell-type').on('change', function() {
        updateModalPricing();
    });

    $('#modal-quantity').on('input change', function() {
        updateModalPricing();
    });

    $('#modal-quantity-plus').on('click', function() {
        let val = parseInt($('#modal-quantity').val()) || 0;
        $('#modal-quantity').val(val + 1);
        updateModalPricing();
    });

    $('#modal-quantity-minus').on('click', function() {
        let val = parseInt($('#modal-quantity').val()) || 0;
        if (val > 1) {
            $('#modal-quantity').val(val - 1);
            updateModalPricing();
        }
    });

    // Add to Cart Button Logic
    $('#modal-add-to-cart-btn').on('click', function() {
        const qty = parseInt($('#modal-quantity').val()) || 1;
        const sellTypeKey = $('#modal-sell-type').val(); // unit, stripe, box
        const sellTypeText = $('#modal-sell-type option:selected').text();
        
        // Construct Cart Object
        const cartItem = {
            id: `prod-${selectedProductData.id}-${sellTypeKey}`, // Unique ID
            type: 'product',
            productId: selectedProductData.id,
            productName: selectedProductData.product_name,
            
            // Mapping for display
            sellType: sellTypeKey,      
            sizeName: sellTypeText, // Displayed as Sell Type
            colorName: selectedProductData.medicine_group ? selectedProductData.medicine_group.name : '', // Displayed as Group
            
            quantity: qty,
            price: currentUnitPrice,
            basePrice: currentUnitPrice,
            isDiscounted: false, // Implement discount logic if needed
            maxQty: 9999
        };

        addToCart(cartItem);
        
        $('#productDetailModal').modal('hide');
        Swal.fire({ icon: 'success', title: 'Added to Cart!', toast: true, position: 'top-end', showConfirmButton: false, timer: 1500 });
    });


    // --- 6. EXISTING CART & ORDER LOGIC ---

    $('#cart-table-body').on('click', function(e) {
        const target = $(e.target);
        const cartRow = target.closest('tr');
        const cartId = cartRow.data('cart-id');
        const itemIndex = cart.findIndex(item => item.id === cartId);
        if (itemIndex === -1) return;
        
        const item = cart[itemIndex]; 

        if (target.closest('.remove-item-btn').length) {
            cart.splice(itemIndex, 1);
            renderCart();
        }

        if (target.closest('.qty-plus').length) {
            if (item.quantity < item.maxQty) {
                item.quantity++;
                renderCart();
            } else {
                Swal.fire({ icon: 'warning', title: 'Stock Limit Reached!', toast: true, position: 'top-end', showConfirmButton: false, timer: 2000 });
            }
        }

        if (target.closest('.qty-minus').length) {
            if (item.quantity > 1) {
                item.quantity--;
                renderCart();
            }
        }
    });

    $('#cart-table-body').on('change', '.cart-quantity-input', function() {
        const cartId = $(this).closest('tr').data('cart-id');
        const itemIndex = cart.findIndex(item => item.id === cartId);
        let newQty = parseInt($(this).val());
        if (itemIndex > -1 && newQty > 0) {
            cart[itemIndex].quantity = newQty;
        }
        renderCart();
    });

    $('#cart-discount-input, #cart-total-pay-input').on('keyup', calculateSummary);

    $('#select-all-cart-items').on('change', function() {
        $('.cart-item-checkbox').prop('checked', $(this).is(':checked'));
    });

    $('#delete-selected-btn').on('click', function() {
        const idsToDelete = [];
        $('.cart-item-checkbox:checked').each(function() {
            idsToDelete.push($(this).val());
        });
        if (idsToDelete.length === 0) {
            Swal.fire('No items selected', 'Please select items to delete using the checkboxes.', 'info');
            return;
        }
        Swal.fire({
            title: 'Are you sure?',
            text: `You are about to delete ${idsToDelete.length} item(s).`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, delete them!'
        }).then((result) => {
            if (result.isConfirmed) {
                 cart = cart.filter(item => !idsToDelete.includes(item.id));
                if (cart.length === 0) {
                    $('#cart-discount-input, #cart-total-pay-input').val('0.00');
                    $('input[name="discountType"][value="fixed"]').prop('checked', true);
                }
                renderCart();
                Swal.fire('Deleted!', 'The selected items have been removed.', 'success');
            }
        });
    });

    $('#clear-cart-btn').on('click', function() {
        if (cart.length === 0) {
            Swal.fire('Cart is already empty', '', 'info');
            return;
        }
        Swal.fire({
            title: 'Are you sure?',
            text: "This will clear all items from your cart.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, clear it!'
        }).then((result) => {
            if (result.isConfirmed) {
                cart = [];
                $('#cart-discount-input, #cart-total-pay-input').val('0.00');
                $('input[name="discountType"][value="fixed"]').prop('checked', true);
                renderCart();
                Swal.fire('Cleared!', 'Your cart has been emptied.', 'success');
            }
        });
    });

       $('#process-order-btn').on('click', function() {
        if (cart.length === 0) { Swal.fire('Cart is empty', 'Please add products to the cart.', 'warning'); return; }
        const btn = $(this);
        const orderData = { 
            customer_id: $('#selected-customer-id').val(),
             cart: cart, 
             notes: $('#order-notes').val(),
             subtotal: parseFloat($('#cart-subtotal').text().replace(/[^0-9.-]+/g,"")), 
             discount: parseFloat($('#cart-discount-input').val()) || 0, 
             total_payable: parseFloat($('#cart-total-payable').text().replace(/[^0-9.-]+/g,"")), 
             total_pay: parseFloat($('#cart-total-pay-input').val()) || 0, 
             // Removed shipping/cod
             due: parseFloat($('#cart-due').text().replace(/[^0-9.-]+/g,"")), 
             payment_method: $('#payment-type-select').val(), 
             _token: "{{ csrf_token() }}" };
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Processing...');
        
        // Updated Tenant Condition for Store Route
        let storeUrl = @if(function_exists('tenant') && tenant('id')) 
            "{{ route('tenant.pos.orders.store', tenant('id')) }}"
        @else 
            "{{ route('pos.orders.store') }}"
        @endif;

        $.ajax({
            url: storeUrl,
            type: 'POST',
            data: JSON.stringify(orderData),
            contentType: 'application/json',
            success: (response) => {
                Swal.fire({ icon: 'success', title: 'Order Placed!', text: response.message });
                
                if(response.order_id) {
                    const orderId = response.order_id;
                    
                    // Updated Tenant Condition for Invoice Routes
                    let invoiceUrlTemplate = @if(function_exists('tenant') && tenant('id')) 
                        "{{ route('tenant.pos.orders.invoice', ['tenant' => tenant('id'), 'order' => ':id']) }}"
                    @else 
                        "{{ route('pos.orders.invoice', ['order' => ':id']) }}"
                    @endif;
                    
                    let posPrintUrlTemplate = @if(function_exists('tenant') && tenant('id')) 
                        "{{ route('tenant.pos.print.pos', ['tenant' => tenant('id'), 'id' => ':id']) }}"
                    @else 
                        "{{ route('pos.print.pos', ['id' => ':id']) }}"
                    @endif;

                    let a4PrintUrlTemplate = @if(function_exists('tenant') && tenant('id')) 
                        "{{ route('tenant.pos.print.a4', ['tenant' => tenant('id'), 'id' => ':id']) }}"
                    @else 
                        "{{ route('pos.print.a4', ['id' => ':id']) }}"
                    @endif;

                    let finalInvoiceUrl = invoiceUrlTemplate.replace(':id', orderId);
                    let finalPosPrintUrl = posPrintUrlTemplate.replace(':id', orderId);
                    let finalA4PrintUrl = a4PrintUrlTemplate.replace(':id', orderId);

                    $.ajax({
                        url: finalInvoiceUrl,
                        type: 'GET',
                        success: function(invoiceHtml) {
                            $('#invoice-content').html(invoiceHtml);
                            $('#pos-print-btn').attr('href', finalPosPrintUrl);
                            $('#a4-print-btn').attr('href', finalA4PrintUrl);
                            invoiceModal.show();
                        }
                    });
                }
            },
            error: (xhr) => {
                let msg = 'An unexpected error occurred.';
                if (xhr.responseJSON) msg = xhr.responseJSON.message || Object.values(xhr.responseJSON.errors).join('\n');
                Swal.fire('Order Failed', msg, 'error');
            },
            complete: () => { btn.prop('disabled', false).html('Pay'); }
        });
    });

    $('#invoiceModal').on('hidden.bs.modal', function () {
        cart = [];
        renderCart();
        $('#cart-discount-input, #cart-total-pay-input').val('0.00');
        $('#order-notes').val('');
        $('input[name="discountType"][value="fixed"]').prop('checked', true);
        calculateSummary();
    });


    // --- Expired Products Modal Logic ---
    $('#expiredProductsModal').on('show.bs.modal', function () {
        const tbody = $('#expired-products-body');
        
        // Show loading state
        tbody.html('<tr><td colspan="4" class="text-center py-3"><div class="spinner-border text-primary" role="status"></div> Loading...</td></tr>');

        // Updated Tenant Condition for Expired Products Route
        let expiredUrl = @if(function_exists('tenant') && tenant('id')) 
            "{{ route('tenant.pos.expired.products', tenant('id')) }}"
        @else 
            "{{ route('pos.expired.products') }}"
        @endif;

        $.ajax({
            url: expiredUrl,
            type: 'GET',
            success: function(data) {
                tbody.empty();
                
                if (data.length === 0) {
                    tbody.html('<tr><td colspan="4" class="text-center text-success fw-bold py-3">No expired products found!</td></tr>');
                    return;
                }

                data.forEach((item, index) => {
                    const productName = item.product ? item.product.product_name : 'Unknown Product';
                    // const batchNo = item.batch_no || '-'; // Enable if you handle batch numbers
                    
                    const row = `
                        <tr>
                            <th scope="row">${index + 1}</th>
                            <td>${productName}</td>
                            {{-- <td>${batchNo}</td> --}}
                            <td class="text-danger fw-bold">${item.expiry_date}</td>
                            <td>${item.quantity}</td>
                        </tr>
                    `;
                    tbody.append(row);
                });
            },
            error: function() {
                tbody.html('<tr><td colspan="4" class="text-center text-danger">Failed to load data. Please try again.</td></tr>');
            }
        });
    });

});
</script>
@endsection