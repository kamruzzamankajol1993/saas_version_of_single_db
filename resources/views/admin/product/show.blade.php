@extends('admin.master.master')
@section('title', 'Product Details')
@section('css')
    <style>
        /* --- Layout Adjustments --- */
        .main-content { font-size: 0.9rem; }
        .main-content h2 { font-size: 1.6rem; }
        .main-content h5 { font-size: 1.1rem; }
        .form-label { font-weight: 600; color: #5e6e82; margin-bottom: 0.2rem; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .data-value { font-size: 0.95rem; color: #344767; font-weight: 500; margin-bottom: 1rem; }
        
        /* --- Card Styles --- */
        .card { box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); border: none; margin-bottom: 1.5rem; }
        .card-header { background-color: #fff; border-bottom: 1px solid #edf2f7; padding: 1.25rem; }
        .card-body { padding: 1.5rem; }

        /* --- Price Table --- */
        .price-table th { background-color: #f8f9fa; font-weight: 600; color: #5e6e82; font-size: 0.85rem; }
        .price-table td { vertical-align: middle; }
        .unit-badge { font-size: 0.75rem; padding: 0.35em 0.65em; border-radius: 0.25rem; background-color: #e9ecef; color: #495057; font-weight: 600; margin-left: 5px; }
    </style>
@endsection

@section('body')
<main class="main-content">
    <div class="container-fluid py-4">
        {{-- Header --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h2 class="mb-0">{{ $product->product_name }}</h2>
                <span class="text-muted">Code: {{ $product->product_code }}</span>
            </div>
            <div>
                {{-- Back to List Button --}}
                <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.product.index', tenant('id')) }}@else{{ route('product.index') }}@endif" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to List
                </a>

                {{-- Edit Product Button --}}
                <a href="@if(function_exists('tenant') && tenant('id')){{ route('tenant.product.edit', [tenant('id'), $product->id]) }}@else{{ route('product.edit', $product->id) }}@endif" class="btn btn-primary">
                    <i class="fas fa-edit me-1"></i> Edit Product
                </a>
            </div>
        </div>

        <div class="row">
            {{-- Left Column: Basic Info & Image --}}
            <div class="col-md-4">
                {{-- Product Image --}}
                <div class="card">
                    <div class="card-body text-center">
                        @if($product->product_image)
                            <img src="{{ asset($product->product_image) }}" class="img-fluid rounded mb-3" style="max-height: 300px; object-fit: contain;" alt="{{ $product->product_name }}">
                        @else
                            <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 250px;">
                                <div class="text-muted">
                                    <i class="fas fa-image fa-3x mb-2"></i>
                                    <p>No Image Available</p>
                                </div>
                            </div>
                        @endif
                        
                        <div class="mt-3">
                             @if($product->available_status)
                                <span class="badge bg-success px-3 py-2">Active Status</span>
                            @else
                                <span class="badge bg-danger px-3 py-2">Inactive Status</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Key Details --}}
                <div class="card">
                    <div class="card-header"><h5 class="mb-0">Product Classification</h5></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6">
                                <label class="form-label">Product Type</label>
                                <p class="data-value">{{ $product->productType->name ?? 'N/A' }}</p>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Medicine Group</label>
                                <p class="data-value">{{ $product->medicineGroup->name ?? 'N/A' }}</p>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Brand</label>
                                <p class="data-value">{{ $product->brand->name ?? 'N/A' }}</p>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Supplier</label>
                                <p class="data-value">{{ $product->supplier->name ?? 'N/A' }}</p>
                            </div>
                            <div class="col-12 border-top pt-3">
                                <label class="form-label">Category</label>
                                <p class="data-value">
                                    {{ $product->category->name ?? 'N/A' }}
                                    @if($product->childCategory)
                                        <i class="fas fa-chevron-right mx-1 text-muted" style="font-size: 0.7rem;"></i> 
                                        {{ $product->childCategory->name }}
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                {{-- Logistics --}}
                 <div class="card">
                    <div class="card-header"><h5 class="mb-0">Logistics</h5></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-12">
                                <label class="form-label">Rack Location</label>
                                <p class="data-value text-primary font-weight-bold">
                                    <i class="fas fa-th me-1"></i> {{ $product->rack->name ?? 'Not Assigned' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Pricing & Config --}}
            <div class="col-md-8">
                
                {{-- Pricing Configuration --}}
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Pricing & Unit Configuration</h5>
                        <span class="badge bg-info text-dark">{{ $product->sellType->name ?? 'Standard' }}</span>
                    </div>
                    <div class="card-body">
                        
                        {{-- Discounts --}}
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded border">
                                    <label class="form-label">Min Discount</label>
                                    <h5 class="mb-0 text-dark">{{ number_format($product->min_discount, 2) }}%</h5>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded border">
                                    <label class="form-label">Max Discount</label>
                                    <h5 class="mb-0 text-dark">{{ number_format($product->max_discount, 2) }}%</h5>
                                </div>
                            </div>
                        </div>

                        {{-- Pricing Table --}}
                        <h6 class="text-uppercase text-muted mb-3" style="font-size: 0.75rem; letter-spacing: 1px;">Price Breakdown</h6>
                        <div class="table-responsive">
                            <table class="table table-bordered price-table">
                                <thead>
                                    <tr>
                                        <th style="width: 30%;">Unit Type</th>
                                        <th>Buying Price</th>
                                        <th>Selling Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {{-- BOX ROW --}}
                                    @if($product->total_medicine_quantity_per_box > 1)
                                    <tr>
                                        <td>
                                            <strong>Full Box</strong>
                                            <div class="text-muted small mt-1">
                                                Contains: {{ $product->total_stripe_per_box }} Stripes × {{ $product->total_unit_per_stripe }} Units
                                                <br>
                                                Total: <strong>{{ $product->total_medicine_quantity_per_box }}</strong> Pcs
                                            </div>
                                        </td>
                                        <td>
                                            <span class="text-dark fw-bold">${{ number_format($product->buying_price_per_box, 2) }}</span>
                                        </td>
                                        <td>
                                            <span class="text-primary fw-bold">${{ number_format($product->selling_price_per_box, 2) }}</span>
                                        </td>
                                    </tr>
                                    {{-- STRIPE ROW --}}
                                    <tr>
                                        <td>
                                            <strong>Per Stripe</strong>
                                            <div class="text-muted small mt-1">Contains: {{ $product->total_unit_per_stripe }} Units</div>
                                        </td>
                                        <td>
                                            ${{ number_format($product->buying_price_per_stripe, 2) }}
                                        </td>
                                        <td>
                                            ${{ number_format($product->selling_price_per_stripe, 2) }}
                                        </td>
                                    </tr>
                                    @endif

                                    {{-- UNIT ROW --}}
                                    <tr>
                                        <td>
                                            <strong>Single Unit</strong> (Pcs)
                                        </td>
                                        <td>
                                            ${{ number_format($product->per_unit_buying_price, 2) }}
                                        </td>
                                        <td>
                                            ${{ number_format($product->per_unit_selling_price, 2) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Description --}}
                <div class="card">
                    <div class="card-header"><h5 class="mb-0">Description</h5></div>
                    <div class="card-body">
                        @if($product->short_description)
                            <div class="description-content">
                                {!! $product->short_description !!}
                            </div>
                        @else
                            <p class="text-muted fst-italic">No description provided.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection