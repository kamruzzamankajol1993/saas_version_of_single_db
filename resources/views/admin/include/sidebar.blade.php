@php
     $usr = Auth::user();
 @endphp

 <nav id="sidebar">
            <div class="sidebar-header">
                <img src="{{asset('/')}}{{$front_logo_name}}" alt="{{ $ins_name }} Logo" class="img-fluid">
            </div>
            <ul class="nav flex-column" id="sidebar-menu">

                @if(function_exists('tenant') && tenant('id'))

                @if ($usr->can('dashboardView'))
                <li class="nav-item">
                    <a class="nav-link {{ Route::is('tenant.dashboard')  ? 'active' : '' }}" href="{{route('tenant.dashboard', tenant('id'))}}">
                        <i data-feather="grid"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                @endif
                @else
                 @if ($usr->can('dashboardView'))
                <li class="nav-item">
                    <a class="nav-link {{ Route::is('home')  ? 'active' : '' }}" href="{{route('home')}}">
                        <i data-feather="grid"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                @endif
                @endif
                
                <li class="sidebar-title">
                    <span>Invoice & Product</span>
                </li>

                {{-- INVOICE / SELL MENU --}}
                @if($usr->can('sellView') || $usr->can('sellAdd') || $usr->can('sellDelete') || $usr->can('sellUpdate'))
                <li class="nav-item">
                     <a class="nav-link" href="#ordersSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="ordersSubmenu">
                        <i data-feather="shopping-bag"></i>
                        <span>Invoice</span>
                        <i data-feather="chevron-down" class="ms-auto"></i>
                    </a>
                    <ul class="collapse list-unstyled {{ Route::is('tenant.sell.*') || Route::is('sell.*') ? 'show' : ''}}" id="ordersSubmenu" data-bs-parent="#sidebar-menu">
                        
                        @if($usr->can('sellAdd'))
                        <li>
                            @if(function_exists('tenant') && tenant('id'))
                                <a class="nav-link {{ Route::is('tenant.sell.create') ? 'active' : '' }}" href="{{ route('tenant.sell.create', tenant('id')) }}">Create Invoice</a>
                            @else
                                <a class="nav-link {{ Route::is('sell.create') ? 'active' : '' }}" href="{{ route('sell.create') }}">Create Invoice</a>
                            @endif
                        </li>
                        @endif

                        @if($usr->can('sellView') || $usr->can('sellDelete') || $usr->can('sellUpdate'))  
                        <li>
                            @if(function_exists('tenant') && tenant('id'))
                                <a class="nav-link {{ Route::is('tenant.sell.index') || Route::is('tenant.sell.edit') || Route::is('tenant.sell.show') ? 'active' : '' }}" href="{{ route('tenant.sell.index', tenant('id')) }}">Invoice List</a>
                            @else
                                <a class="nav-link {{ Route::is('sell.index') || Route::is('sell.edit') || Route::is('sell.show') ? 'active' : '' }}" href="{{ route('sell.index') }}">Invoice List</a>
                            @endif
                        </li>
                        @endif
                    </ul>
                </li>
                @endif

                {{-- EXCHANGE MENU --}}
                @if($usr->can('exchangeView') || $usr->can('exchangeAdd'))
                <li class="nav-item">
                     <a class="nav-link" href="#exchangeSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="exchangeSubmenu">
                        <i data-feather="refresh-cw"></i>
                        <span>Exchange</span>
                        <i data-feather="chevron-down" class="ms-auto"></i>
                    </a>
                    <ul class="collapse list-unstyled {{ Route::is('tenant.exchange.*') || Route::is('exchange.*') ? 'show' : ''}}" id="exchangeSubmenu" data-bs-parent="#sidebar-menu">
                        
                        {{-- Create Exchange --}}
                        @if($usr->can('exchangeAdd'))
                        <li>
                            @if(function_exists('tenant') && tenant('id'))
                                <a class="nav-link {{ Route::is('tenant.exchange.create') ? 'active' : '' }}" href="{{ route('tenant.exchange.create', tenant('id')) }}">New Exchange</a>
                            @else
                                <a class="nav-link {{ Route::is('exchange.create') ? 'active' : '' }}" href="{{ route('exchange.create') }}">New Exchange</a>
                            @endif
                        </li>
                        @endif

                        {{-- Exchange List --}}
                        @if($usr->can('exchangeView'))  
                        <li>
                            @if(function_exists('tenant') && tenant('id'))
                                <a class="nav-link {{ Route::is('tenant.exchange.index') ? 'active' : '' }}" href="{{ route('tenant.exchange.index', tenant('id')) }}">Exchange List</a>
                            @else
                                <a class="nav-link {{ Route::is('exchange.index') ? 'active' : '' }}" href="{{ route('exchange.index') }}">Exchange List</a>
                            @endif
                        </li>
                        @endif
                    </ul>
                </li>
                @endif

                  @if ($usr->can('sellTypeAdd') || $usr->can('sellTypeView') ||  $usr->can('sellTypeDelete') ||  $usr->can('sellTypeUpdate') || $usr->can('brandAdd') || $usr->can('brandView') ||  $usr->can('brandDelete') ||  $usr->can('brandUpdate') || $usr->can('categoryAdd') || $usr->can('categoryView') ||  $usr->can('categoryDelete') ||  $usr->can('categoryUpdate') || $usr->can('productAdd') || $usr->can('productView') ||  $usr->can('productDelete') ||  $usr->can('productUpdate'))
<li class="nav-item">
    <a class="nav-link" href="#productsSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="productsSubmenu">
        <i data-feather="tag"></i>
        <span>Products</span>
        <i data-feather="chevron-down" class="ms-auto"></i>
    </a>
    <ul class="collapse list-unstyled {{Route::is('tenant.unit.*') || Route::is('unit.*') || Route::is('tenant.rack.*') || Route::is('rack.*') || Route::is('tenant.sellType.*') || Route::is('sellType.*') || Route::is('tenant.productType.*') || Route::is('productType.*') || Route::is('tenant.product.*') || Route::is('product.*') || Route::is('tenant.brand.*') || Route::is('brand.*') || Route::is('tenant.category.*') || Route::is('category.*') || Route::is('tenant.medicineGroup.*') || Route::is('medicineGroup.*') ? 'show' : '' }}" id="productsSubmenu" data-bs-parent="#sidebar-menu">
        
        {{-- Product List --}}
        @if ($usr->can('productView') ||  $usr->can('productDelete') ||  $usr->can('productUpdate'))
            <li>
                @if(function_exists('tenant') && tenant('id'))
                    <a class="nav-link {{ Route::is('tenant.product.index') || Route::is('tenant.product.edit') || Route::is('tenant.product.show') ? 'active' : '' }}" href="{{route('tenant.product.index', tenant('id'))}}">Product List</a>
                @else
                    <a class="nav-link {{ Route::is('product.index') || Route::is('product.edit') || Route::is('product.show') ? 'active' : '' }}" href="{{route('product.index')}}">Product List</a>
                @endif
            </li>
        @endif

        {{-- Add Product --}}
        @if ($usr->can('productAdd'))
            <li>
                @if(function_exists('tenant') && tenant('id'))
                    <a class="nav-link {{Route::is('tenant.product.create') ? 'active' : ''}}" href="{{route('tenant.product.create', tenant('id'))}}">Add Product</a>
                @else
                    <a class="nav-link {{Route::is('product.create') ? 'active' : ''}}" href="{{route('product.create')}}">Add Product</a>
                @endif
            </li>
        @endif

        {{-- Brand (Brand) --}}
        @if ($usr->can('brandAdd') || $usr->can('brandView') ||  $usr->can('brandDelete') ||  $usr->can('brandUpdate'))
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.brand.index') || Route::is('tenant.brand.edit') || Route::is('tenant.brand.create') ? 'active' : '' }}" href="{{ route('tenant.brand.index', tenant('id')) }}">Brand List</a>
            @else
                <a class="nav-link {{ Route::is('brand.index') || Route::is('brand.edit') || Route::is('brand.create') ? 'active' : '' }}" href="{{ route('brand.index') }}">Brand List</a>
            @endif
        @endif

        {{-- Category --}}
        @if ($usr->can('categoryAdd') || $usr->can('categoryView') ||  $usr->can('categoryDelete') ||  $usr->can('categoryUpdate'))
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.category.index') || Route::is('tenant.category.edit') || Route::is('tenant.category.create') ? 'active' : '' }}" href="{{ route('tenant.category.index', tenant('id')) }}">Category</a>
            @else
                <a class="nav-link {{ Route::is('category.index') || Route::is('category.edit') || Route::is('category.create') ? 'active' : '' }}" href="{{ route('category.index') }}">Category</a>
            @endif
        @endif

        {{-- Medicine Group --}}
        @if ($usr->can('medicineGroupAdd') || $usr->can('medicineGroupView') ||  $usr->can('medicineGroupDelete') ||  $usr->can('medicineGroupUpdate'))
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.medicineGroup.index') || Route::is('tenant.medicineGroup.edit') || Route::is('tenant.medicineGroup.create') ? 'active' : '' }}" href="{{ route('tenant.medicineGroup.index', tenant('id')) }}">Medicine Group</a>
            @else
                <a class="nav-link {{ Route::is('medicineGroup.index') || Route::is('medicineGroup.edit') || Route::is('medicineGroup.create') ? 'active' : '' }}" href="{{ route('medicineGroup.index') }}">Medicine Group</a>
            @endif
        @endif

        {{-- Product Type --}}
        @if ($usr->can('productTypeAdd') || $usr->can('productTypeView') ||  $usr->can('productTypeDelete') ||  $usr->can('productTypeUpdate'))
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.productType.index') || Route::is('tenant.productType.edit') || Route::is('tenant.productType.create') ? 'active' : '' }}" href="{{ route('tenant.productType.index', tenant('id')) }}">Product Type</a>
            @else
                <a class="nav-link {{ Route::is('productType.index') || Route::is('productType.edit') || Route::is('productType.create') ? 'active' : '' }}" href="{{ route('productType.index') }}">Product Type</a>
            @endif
        @endif

        {{-- Sell Type --}}
        @if ($usr->can('sellTypeAdd') || $usr->can('sellTypeView') ||  $usr->can('sellTypeDelete') ||  $usr->can('sellTypeUpdate'))
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.sellType.index') || Route::is('tenant.sellType.edit') || Route::is('tenant.sellType.create') ? 'active' : '' }}" href="{{ route('tenant.sellType.index', tenant('id')) }}">Sell Type</a>
            @else
                <a class="nav-link {{ Route::is('sellType.index') || Route::is('sellType.edit') || Route::is('sellType.create') ? 'active' : '' }}" href="{{ route('sellType.index') }}">Sell Type</a>
            @endif
        @endif

        {{-- Rack --}}
        @if ($usr->can('rackAdd') || $usr->can('rackView') ||  $usr->can('rackDelete') ||  $usr->can('rackUpdate'))
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.rack.index') || Route::is('tenant.rack.edit') || Route::is('tenant.rack.create') ? 'active' : '' }}" href="{{ route('tenant.rack.index', tenant('id')) }}">Rack</a>
            @else
                <a class="nav-link {{ Route::is('rack.index') || Route::is('rack.edit') || Route::is('rack.create') ? 'active' : '' }}" href="{{ route('rack.index') }}">Rack</a>
            @endif
        @endif


        @if ($usr->can('unitAdd') || $usr->can('unitView') ||  $usr->can('unitDelete') ||  $usr->can('unitUpdate'))
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.unit.index') || Route::is('tenant.unit.edit') || Route::is('tenant.unit.create') ? 'active' : '' }}" href="{{ route('tenant.unit.index', tenant('id')) }}">Unit</a>
            @else
                <a class="nav-link {{ Route::is('unit.index') || Route::is('unit.edit') || Route::is('unit.create') ? 'active' : '' }}" href="{{ route('unit.index') }}">Unit</a>
            @endif
        @endif

        {{-- Barcode --}}
        @if ($usr->can('barcodeView'))
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.barcode.index') ? 'active' : '' }}" href="{{ route('tenant.barcode.index', tenant('id')) }}">Print Barcode</a>
            @else
                <a class="nav-link {{ Route::is('barcode.index') ? 'active' : '' }}" href="{{ route('barcode.index') }}">Print Barcode</a>
            @endif
        @endif

    </ul>
</li>
@endif
               @if ($usr->can('customerAdd') || $usr->can('customerView') ||  $usr->can('customerDelete') ||  $usr->can('customerUpdate'))
                <li class="nav-item">
                    <a class="nav-link {{ Route::is('customer.index') || Route::is('customer.edit') || Route::is('customer.create') ? 'active' : '' }}" href="{{ route('customer.index') }}">
                        <i data-feather="users"></i>
                        <span>Customers</span>
                    </a>
                </li>
@endif
                    @if ($usr->can('offerDetailAdd') || $usr->can('offerDetailView') ||  $usr->can('offerDetailDelete') || $usr->can('offerDetailUpdate') || $usr->can('bundleofferAdd') || $usr->can('bundleofferView') ||  $usr->can('bundleofferDelete') ||  $usr->can('bundleofferUpdate'))
                <li class="sidebar-title">
                    <span>Coupon</span>
                </li>
                
                    @if ($usr->can('couponAdd') || $usr->can('couponView') ||  $usr->can('couponDelete') ||  $usr->can('couponUpdate'))
                <li class="nav-item">
                    <a class="nav-link {{ Route::is('coupon.index') || Route::is('coupon.edit') || Route::is('coupon.create') ? 'active' : '' }}" href="{{ route('coupon.index') }}">
                        <i data-feather="bar-chart-2"></i>
                        <span>Coupons</span>
                    </a>
                </li>
                @endif
               
                    @endif

                    @if(has_plan_feature('module_supplier'))

@if ($usr->can('stockView') || $usr->can('supplierAdd') || $usr->can('supplierView') ||  $usr->can('supplierDelete') ||  $usr->can('supplierUpdate') ||$usr->can('purchaseAdd') || $usr->can('purchaseView') ||  $usr->can('purchaseDelete') ||  $usr->can('purchaseUpdate'))
<li class="sidebar-title">
    <span>Inventory</span>
</li>

{{-- PURCHASE MENU --}}
@if ($usr->can('purchaseAdd') || $usr->can('purchaseView') ||  $usr->can('purchaseDelete') ||  $usr->can('purchaseUpdate'))
<li class="nav-item">
    <a class="nav-link" href="#purchaseSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="purchaseSubmenu">
        <i data-feather="truck"></i>
        <span>Purchase</span>
        <i data-feather="chevron-down" class="ms-auto"></i>
    </a>
    <ul class="collapse list-unstyled {{ Route::is('tenant.purchase.*') || Route::is('purchase.*') ? 'show' : '' }}" id="purchaseSubmenu" data-bs-parent="#sidebar-menu">
        @if($usr->can('purchaseAdd'))
            <li>
                @if(function_exists('tenant') && tenant('id'))
                    <a class="nav-link {{ Route::is('tenant.purchase.create') ? 'active' : '' }}" href="{{ route('tenant.purchase.create', tenant('id')) }}">Create Purchase</a>
                @else
                    <a class="nav-link {{ Route::is('purchase.create') ? 'active' : '' }}" href="{{ route('purchase.create') }}">Create Purchase</a>
                @endif
            </li>
        @endif
        
        @if($usr->can('purchaseView'))
            <li>
                @if(function_exists('tenant') && tenant('id'))
                    <a class="nav-link {{ Route::is('tenant.purchase.index') || Route::is('tenant.purchase.show') || Route::is('tenant.purchase.edit') ? 'active' : '' }}" href="{{ route('tenant.purchase.index', tenant('id')) }}">Purchase List</a>
                @else
                    <a class="nav-link {{ Route::is('purchase.index') || Route::is('purchase.show') || Route::is('purchase.edit') ? 'active' : '' }}" href="{{ route('purchase.index') }}">Purchase List</a>
                @endif
            </li>
        @endif
    </ul>
</li>
@endif

{{-- SUPPLIER MENU --}}
@if($usr->can('supplierAdd') || $usr->can('supplierView') ||  $usr->can('supplierDelete') ||  $usr->can('supplierUpdate'))
<li class="nav-item">
    @if(function_exists('tenant') && tenant('id'))
        <a class="nav-link {{ Route::is('tenant.supplier.index') || Route::is('tenant.supplier.create') || Route::is('tenant.supplier.edit') || Route::is('tenant.supplier.show') ? 'active' : '' }}" href="{{ route('tenant.supplier.index', tenant('id')) }}">
            <i data-feather="briefcase"></i>
            <span>Supplier</span>
        </a>
    @else
        <a class="nav-link {{ Route::is('supplier.index') || Route::is('supplier.create') || Route::is('supplier.edit') || Route::is('supplier.show') ? 'active' : '' }}" href="{{ route('supplier.index') }}">
            <i data-feather="briefcase"></i>
            <span>Supplier</span>
        </a>
    @endif
</li>
@endif
{{-- PURCHASE RETURN MENU --}}
@if($usr->can('purchaseReturnView') || $usr->can('purchaseReturnAdd'))
<li class="nav-item">
     <a class="nav-link" href="#purchaseReturnSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="purchaseReturnSubmenu">
        <i data-feather="corner-up-left"></i>
        <span>Purchase Return</span>
        <i data-feather="chevron-down" class="ms-auto"></i>
    </a>
    <ul class="collapse list-unstyled {{ Route::is('tenant.purchase_return.*') || Route::is('purchase_return.*') ? 'show' : ''}}" id="purchaseReturnSubmenu" data-bs-parent="#sidebar-menu">
        
        {{-- Create Return --}}
        @if($usr->can('purchaseReturnAdd'))
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.purchase_return.create') ? 'active' : '' }}" href="{{ route('tenant.purchase_return.create', tenant('id')) }}">New Return</a>
            @else
                <a class="nav-link {{ Route::is('purchase_return.create') ? 'active' : '' }}" href="{{ route('purchase_return.create') }}">New Return</a>
            @endif
        </li>
        @endif

        {{-- Return List --}}
        @if($usr->can('purchaseReturnView'))  
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.purchase_return.index') ? 'active' : '' }}" href="{{ route('tenant.purchase_return.index', tenant('id')) }}">Return List</a>
            @else
                <a class="nav-link {{ Route::is('purchase_return.index') ? 'active' : '' }}" href="{{ route('purchase_return.index') }}">Return List</a>
            @endif
        </li>
        @endif
    </ul>
</li>
@endif
{{-- STOCK MENU --}}
@if ($usr->can('stockView'))
<li class="nav-item">
  @if(function_exists('tenant') && tenant('id'))
        {{-- Tenant Route --}}
        <a class="nav-link {{ Route::is('tenant.stock_adjustment.index') ? 'active' : '' }}" href="{{ route('tenant.stock_adjustment.index', tenant('id')) }}">
            <i data-feather="archive"></i>
            <span>Stock Adjustment</span>
        </a>
    @else
        {{-- Standard Route --}}
        <a class="nav-link {{ Route::is('stock_adjustment.index') ? 'active' : '' }}" href="{{ route('stock_adjustment.index') }}">
            <i data-feather="archive"></i>
            <span>Stock Adjustment</span>
        </a>
    @endif
</li>
@endif

{{-- DAMAGE & LOST MENU (New) --}}
@if ($usr->can('damageLostView') || $usr->can('damageLostAdd') || $usr->can('damageLostDelete') || $usr->can('damageLostUpdate'))
<li class="nav-item">
    @if(function_exists('tenant') && tenant('id'))
        <a class="nav-link {{ Route::is('tenant.damage-lost.index') || Route::is('tenant.damage-lost.create') || Route::is('tenant.damage-lost.edit') ? 'active' : '' }}" href="{{ route('tenant.damage-lost.index', tenant('id')) }}">
            <i data-feather="alert-circle"></i>
            <span>Damage & Lost</span>
        </a>
    @else
        <a class="nav-link {{ Route::is('damage-lost.index') || Route::is('damage-lost.create') || Route::is('damage-lost.edit') ? 'active' : '' }}" href="{{ route('damage-lost.index') }}">
            <i data-feather="alert-circle"></i>
            <span>Damage & Lost</span>
        </a>
    @endif
</li>
@endif
{{-- NEW: VENDOR SORTING MENU --}}
@if ($usr->can('vendorSortingView') || $usr->can('vendorSortingAdd') || $usr->can('vendorSortingDelete') || $usr->can('vendorSortingUpdate'))
<li class="nav-item">
    @if(function_exists('tenant') && tenant('id'))
        <a class="nav-link {{ Route::is('tenant.vendor_sorting.index') || Route::is('tenant.vendor_sorting.manage') || Route::is('tenant.vendor_sorting.edit') ? 'active' : '' }}" href="{{ route('tenant.vendor_sorting.index', tenant('id')) }}">
            <i data-feather="list"></i>
            <span>Medicine Sorting</span>
        </a>
    @else
        <a class="nav-link {{ Route::is('vendor_sorting.index') || Route::is('vendor_sorting.manage') || Route::is('vendor_sorting.edit') ? 'active' : '' }}" href="{{ route('vendor_sorting.index') }}">
            <i data-feather="list"></i>
            <span>Medicine Sorting</span>
        </a>
    @endif
</li>
@endif

@endif
                @endif
              
 @if ($usr->can('reportAdd'))
                

                  <li class="nav-item">
    <a class="nav-link" href="#normalReportSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="normalReportSubmenu">
        <i data-feather="file-text"></i> <span>Normal Report</span>
        <i data-feather="chevron-down" class="ms-auto"></i>
    </a>
    <ul class="collapse list-unstyled {{ Route::is('tenant.report.*') || Route::is('report.*') ? 'show' : '' }}" id="normalReportSubmenu" data-bs-parent="#sidebar-menu">
        
        {{-- Sales Report --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.report.sales') ? 'active' : '' }}" href="{{ route('tenant.report.sales', tenant('id')) }}">Sales Report</a>
            @else
                <a class="nav-link {{ Route::is('report.sales') ? 'active' : '' }}" href="{{ route('report.sales') }}">Sales Report</a>
            @endif
        </li>

        {{-- Customer Report --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.report.customer') ? 'active' : '' }}" href="{{ route('tenant.report.customer', tenant('id')) }}">Customer Report</a>
            @else
                <a class="nav-link {{ Route::is('report.customer') ? 'active' : '' }}" href="{{ route('report.customer') }}">Customer Report</a>
            @endif
        </li>

        {{-- Category Wise Report --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.report.category') ? 'active' : '' }}" href="{{ route('tenant.report.category', tenant('id')) }}">Category Wise Report</a>
            @else
                <a class="nav-link {{ Route::is('report.category') ? 'active' : '' }}" href="{{ route('report.category') }}">Category Wise Report</a>
            @endif
        </li>

        {{-- Income Report --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.report.income') ? 'active' : '' }}" href="{{ route('tenant.report.income', tenant('id')) }}">Income Report</a>
            @else
                <a class="nav-link {{ Route::is('report.income') ? 'active' : '' }}" href="{{ route('report.income') }}">Income Report</a>
            @endif
        </li>

        {{-- Profit & Loss Report --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.report.profit_loss') ? 'active' : '' }}" href="{{ route('tenant.report.profit_loss', tenant('id')) }}">Profit & Loss Report</a>
            @else
                <a class="nav-link {{ Route::is('report.profit_loss') ? 'active' : '' }}" href="{{ route('report.profit_loss') }}">Profit & Loss Report</a>
            @endif
        </li>
    </ul>
</li>
@endif

                <li class="sidebar-title">
                    <span>Administration</span>
                </li>
 {{-- Pharmacy Owners --}}
               
                  {{-- NEW: SUBSCRIPTION MANAGEMENT SECTION --}}
                @if ($usr->can('planAdd') || $usr->can('planView') ||  $usr->can('planDelete') ||  $usr->can('planUpdate'))
                <li class="sidebar-title">
                    <span>Subscription</span>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#planSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="planSubmenu">
                        <i data-feather="package"></i>
                        <span>Plans</span>
                        <i data-feather="chevron-down" class="ms-auto"></i>
                    </a>
                    <ul class="collapse list-unstyled {{ Route::is('plan.index') || Route::is('plan.create') || Route::is('plan.edit') || Route::is('feature.index') || Route::is('feature.create') || Route::is('feature.edit') ? 'show' : '' }}" id="planSubmenu" data-bs-parent="#sidebar-menu">
                         @if ($usr->can('planView'))
                        <li><a class="nav-link {{ Route::is('plan.index') ? 'active' : '' }}" href="{{ route('plan.index') }}">Plan List</a></li>
                        @endif
                         @if ($usr->can('planAdd'))
                        <li><a class="nav-link {{ Route::is('plan.create') ? 'active' : '' }}" href="{{ route('plan.create') }}">Create Plan</a></li>
                        @endif
                        {{-- Feature Management Link --}}
                        @if ($usr->can('planView') || $usr->can('planAdd')) {{-- Reuse plan permissions or create new ones --}}
                        <li><a class="nav-link {{ Route::is('feature.index') || Route::is('feature.create') || Route::is('feature.edit') ? 'active' : '' }}" href="{{ route('feature.index') }}">Feature List</a></li>
                        @endif
                    </ul>
                </li>
                @endif

                 @if ($usr->can('pharmacyOwnerAdd') || $usr->can('pharmacyOwnerView'))
                <li class="nav-item">
                    <a class="nav-link" href="#pharmacyOwnerSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="pharmacyOwnerSubmenu">
                        <i data-feather="users"></i>
                        <span>Pharmacy Owners</span>
                        <i data-feather="chevron-down" class="ms-auto"></i>
                    </a>
                    <ul class="collapse list-unstyled {{ Route::is('pharmacy-owner.*') ? 'show' : '' }}" id="pharmacyOwnerSubmenu" data-bs-parent="#sidebar-menu">
                        @if ($usr->can('pharmacyOwnerView'))
                        <li><a class="nav-link {{ Route::is('pharmacy-owner.index') ? 'active' : '' }}" href="{{ route('pharmacy-owner.index') }}">Owner List</a></li>
                        @endif
                        @if ($usr->can('pharmacyOwnerAdd'))
                        <li><a class="nav-link {{ Route::is('pharmacy-owner.create') ? 'active' : '' }}" href="{{ route('pharmacy-owner.create') }}">Add Owner</a></li>
                        @endif
                    </ul>
                </li>
                @endif
                {{-- END: SUBSCRIPTION MANAGEMENT SECTION --}}

                {{-- HRM MENU --}}
@if ($usr->can('employeeView') || $usr->can('employeeAdd')) 
<li class="nav-item">
    <a class="nav-link" href="#hrmSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="hrmSubmenu">
        <i data-feather="users"></i>
        <span>HRM</span>
        <i data-feather="chevron-down" class="ms-auto"></i>
    </a>
    <ul class="collapse list-unstyled {{ 
        Route::is('tenant.employee.*') || Route::is('employee.*') ||
        Route::is('tenant.attendance.*') || Route::is('attendance.*') ||
        Route::is('tenant.advance-salary.*') || Route::is('advance-salary.*') ||
        Route::is('tenant.payroll.*') || Route::is('payroll.*') 
        ? 'show' : '' 
    }}" id="hrmSubmenu" data-bs-parent="#sidebar-menu">
        
        {{-- 1. Employee Management --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.employee.index') ? 'active' : '' }}" href="{{ route('tenant.employee.index', tenant('id')) }}">Employee List</a>
            @else
                <a class="nav-link {{ Route::is('employee.index') ? 'active' : '' }}" href="{{ route('employee.index') }}">Employee List</a>
            @endif
        </li>
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.employee.create') ? 'active' : '' }}" href="{{ route('tenant.employee.create', tenant('id')) }}">Add Employee</a>
            @else
                <a class="nav-link {{ Route::is('employee.create') ? 'active' : '' }}" href="{{ route('employee.create') }}">Add Employee</a>
            @endif
        </li>

        {{-- 2. Attendance --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.attendance.index') || Route::is('tenant.attendance.create') || Route::is('tenant.attendance.edit') ? 'active' : '' }}" href="{{ route('tenant.attendance.index', tenant('id')) }}">Attendance</a>
            @else
                <a class="nav-link {{ Route::is('attendance.index') || Route::is('attendance.create') || Route::is('attendance.edit') ? 'active' : '' }}" href="{{ route('attendance.index') }}">Attendance</a>
            @endif
        </li>

        {{-- 3. Advance Salary --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.advance-salary.index') || Route::is('tenant.advance-salary.create') || Route::is('tenant.advance-salary.edit') ? 'active' : '' }}" href="{{ route('tenant.advance-salary.index', tenant('id')) }}">Advance Salary</a>
            @else
                <a class="nav-link {{ Route::is('advance-salary.index') || Route::is('advance-salary.create') || Route::is('advance-salary.edit') ? 'active' : '' }}" href="{{ route('advance-salary.index') }}">Advance Salary</a>
            @endif
        </li>

        {{-- 4. Payroll --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.payroll.index') || Route::is('tenant.payroll.create') || Route::is('tenant.payroll.edit') ? 'active' : '' }}" href="{{ route('tenant.payroll.index', tenant('id')) }}">Payroll</a>
            @else
                <a class="nav-link {{ Route::is('payroll.index') || Route::is('payroll.create') || Route::is('payroll.edit') ? 'active' : '' }}" href="{{ route('payroll.index') }}">Payroll</a>
            @endif
        </li>

    </ul>
</li>
@endif
  @if(has_plan_feature('module_accounting'))
   @if ($usr->can('accountSettingAdd') || $usr->can('accountSettingView') ||$usr->can('accountSettingDelete') || $usr->can('accountSettingUpdate') || $usr->can('opening-balancesAdd') || $usr->can('opening-balancesView') ||$usr->can('opening-balancesDelete') || $usr->can('opening-balancesUpdate') || $usr->can('coaAdd') || $usr->can('coaView') ||$usr->can('coaDelete') || $usr->can('coaUpdate') || $usr->can('bankAdd') || $usr->can('bankView') ||$usr->can('bankDelete') || $usr->can('bankUpdate') || $usr->can('shareholderAdd') || $usr->can('shareholderView') ||  $usr->can('shareholderDelete') ||  $usr->can('shareholderUpdate'))
{{-- ACCOUNTING MENU --}}
<li class="nav-item">
    <a class="nav-link" href="#accountingSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="accountingSubmenu">
        <i data-feather="dollar-sign"></i> 
        <span>Accounting</span>
        <i data-feather="chevron-down" class="ms-auto"></i>
    </a>
    <ul class="collapse list-unstyled {{ 
        Route::is('tenant.account.*') || Route::is('account.*') || 
        Route::is('tenant.transaction.*') || Route::is('transaction.*') 
        ? 'show' : '' 
    }}" id="accountingSubmenu" data-bs-parent="#sidebar-menu">
        
        {{-- Account List --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.account.index') ? 'active' : '' }}" href="{{ route('tenant.account.index', tenant('id')) }}">Account List</a>
            @else
                <a class="nav-link {{ Route::is('account.index') ? 'active' : '' }}" href="{{ route('account.index') }}">Account List</a>
            @endif
        </li>

        {{-- Add Account --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.account.create') ? 'active' : '' }}" href="{{ route('tenant.account.create', tenant('id')) }}">Add Account</a>
            @else
                <a class="nav-link {{ Route::is('account.create') ? 'active' : '' }}" href="{{ route('account.create') }}">Add Account</a>
            @endif
        </li>

        {{-- Transaction History --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.transaction.index') ? 'active' : '' }}" href="{{ route('tenant.transaction.index', tenant('id')) }}">Transaction History</a>
            @else
                <a class="nav-link {{ Route::is('transaction.index') ? 'active' : '' }}" href="{{ route('transaction.index') }}">Transaction History</a>
            @endif
        </li>

        {{-- New Transaction (Deposit/Withdraw/Transfer) --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.transaction.create') ? 'active' : '' }}" href="{{ route('tenant.transaction.create', tenant('id')) }}">New Transaction</a>
            @else
                <a class="nav-link {{ Route::is('transaction.create') ? 'active' : '' }}" href="{{ route('transaction.create') }}">New Transaction</a>
            @endif
        </li>

    </ul>
</li>

    @if ($usr->can('expenseAdd') || $usr->can('expenseView') ||  $usr->can('expenseDelete') ||  $usr->can('expenseUpdate') || $usr->can('expense-categoryAdd') || $usr->can('expense-categoryView') ||  $usr->can('expense-categoryDelete') ||  $usr->can('expense-categoryUpdate'))
               
                <li class="nav-item">
    <a class="nav-link" href="#expenseSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="expenseSubmenu">
        <i data-feather="file-minus"></i> 
        <span>Expense</span>
        <i data-feather="chevron-down" class="ms-auto"></i>
    </a>
    <ul class="collapse list-unstyled {{ 
        Route::is('tenant.expense.*') || Route::is('expense.*') || 
        Route::is('tenant.expense-category.*') || Route::is('expense-category.*') 
        ? 'show' : '' 
    }}" id="expenseSubmenu" data-bs-parent="#sidebar-menu">
        
        {{-- Expense List --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.expense.index') ? 'active' : '' }}" href="{{ route('tenant.expense.index', tenant('id')) }}">Expense List</a>
            @else
                <a class="nav-link {{ Route::is('expense.index') ? 'active' : '' }}" href="{{ route('expense.index') }}">Expense List</a>
            @endif
        </li>

        {{-- Add Expense --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.expense.create') ? 'active' : '' }}" href="{{ route('tenant.expense.create', tenant('id')) }}">Add Expense</a>
            @else
                <a class="nav-link {{ Route::is('expense.create') ? 'active' : '' }}" href="{{ route('expense.create') }}">Add Expense</a>
            @endif
        </li>

        {{-- Categories --}}
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.expense-category.index') ? 'active' : '' }}" href="{{ route('tenant.expense-category.index', tenant('id')) }}">Expense Category</a>
            @else
                <a class="nav-link {{ Route::is('expense-category.index') ? 'active' : '' }}" href="{{ route('expense-category.index') }}">Expense Category</a>
            @endif
        </li>

    </ul>
</li>

{{-- REPORTS MENU --}}
<li class="nav-item">
    <a class="nav-link" href="#reportSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="reportSubmenu">
        <i data-feather="bar-chart-2"></i> 
        <span>Financial Reports</span>
        <i data-feather="chevron-down" class="ms-auto"></i>
    </a>
    <ul class="collapse list-unstyled {{ Route::is('tenant.report.*') || Route::is('report.*') ? 'show' : '' }}" id="reportSubmenu" data-bs-parent="#sidebar-menu">
        
        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.report.balance_sheet') ? 'active' : '' }}" href="{{ route('tenant.report.balance_sheet', tenant('id')) }}">Balance Sheet</a>
            @else
                <a class="nav-link {{ Route::is('report.balance_sheet') ? 'active' : '' }}" href="{{ route('report.balance_sheet') }}">Balance Sheet</a>
            @endif
        </li>

        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.report.account_statement') ? 'active' : '' }}" href="{{ route('tenant.report.account_statement', tenant('id')) }}">Account Statement</a>
            @else
                <a class="nav-link {{ Route::is('report.account_statement') ? 'active' : '' }}" href="{{ route('report.account_statement') }}">Account Statement</a>
            @endif
        </li>

        <li>
            @if(function_exists('tenant') && tenant('id'))
                <a class="nav-link {{ Route::is('tenant.report.expense_report') ? 'active' : '' }}" href="{{ route('tenant.report.expense_report', tenant('id')) }}">Expense Report</a>
            @else
                <a class="nav-link {{ Route::is('report.expense_report') ? 'active' : '' }}" href="{{ route('report.expense_report') }}">Expense Report</a>
            @endif
        </li>

    </ul>
</li>
@endif
@endif
@endif
            
                @if ( $usr->can('userAdd') || $usr->can('userView') ||  $usr->can('userDelete') ||  $usr->can('userUpdate') || $usr->can('designationAdd') || $usr->can('designationView') ||  $usr->can('designationDelete') ||  $usr->can('designationUpdate') || $usr->can('branchAdd') || $usr->can('branchView') ||  $usr->can('branchDelete') ||  $usr->can('branchUpdate'))
                <li class="sidebar-title">
                    <span>Settings</span>
                </li>

               
                <li class="nav-item">
                    <a class="nav-link" href="#accountSettingsSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="accountSettingsSubmenu">
                        <i data-feather="user"></i>
                        <span>Account</span>
                        <i data-feather="chevron-down" class="ms-auto"></i>
                    </a>
                    <ul class="collapse list-unstyled {{Route::is('tenant.users.*') || Route::is('users.*') || Route::is('branch.index') || Route::is('tenant.branch.index') || Route::is('branch.edit') || Route::is('branch.create') || Route::is('designation.index') || Route::is('designation.edit') || Route::is('tenant.designation.index') || Route::is('designation.create') ? 'show' : '' }}" id="accountSettingsSubmenu" data-bs-parent="#sidebar-menu">

                          @if ($usr->can('designationAdd') || $usr->can('designationView') ||  $usr->can('designationDelete') ||  $usr->can('designationUpdate'))
@if(function_exists('tenant') && tenant('id'))
                        <a class="nav-link {{ Route::is('tenant.designation.index') || Route::is('tenant.designation.edit') || Route::is('tenant.designation.create') ? 'active' : '' }}" href="{{ route('tenant.designation.index', tenant('id')) }}">
                            Designation
                        </a>
                        @else
                        <a class="nav-link {{ Route::is('designation.index') || Route::is('designation.edit') || Route::is('designation.create') ? 'active' : '' }}" href="{{ route('designation.index') }}">
                            Designation
                        </a>
                        @endif
                    @endif


                          @if ($usr->can('branchAdd') || $usr->can('branchView') ||  $usr->can('branchDelete') ||  $usr->can('branchUpdate'))

                          @if(function_exists('tenant') && tenant('id'))
                        <a class="nav-link {{ Route::is('tenant.branch.index') || Route::is('tenant.branch.edit') || Route::is('tenant.branch.create') ? 'active' : '' }}" href="{{ route('tenant.branch.index', tenant('id')) }}">
                            Branch
                        </a>
                        @else
                        <a class="nav-link {{ Route::is('branch.index') || Route::is('branch.edit') || Route::is('branch.create') ? 'active' : '' }}" href="{{ route('branch.index') }}">
                            Branch
                        </a>
                        @endif
                    @endif


                    @if ($usr->can('userAdd') || $usr->can('userView') ||  $usr->can('userDelete') ||  $usr->can('userUpdate'))

                    @if(function_exists('tenant') && tenant('id'))
        <a class="nav-link {{ Route::is('tenant.users.show') || Route::is('tenant.users.index') || Route::is('tenant.users.edit') || Route::is('tenant.users.create') ? 'active' : '' }}" href="{{ route('tenant.users.index', tenant('id')) }}">User</a>
                    @else   

                        <a class="nav-link {{ Route::is('users.show') || Route::is('users.index') || Route::is('users.edit') || Route::is('users.create') ? 'active' : '' }}" href="{{ route('users.index') }}">User</a>

                    @endif
                     @endif  
                    </ul>
                </li>
                @endif
                   @if ($usr->can('permissionAdd') || $usr->can('permissionView') ||  $usr->can('permissionDelete') ||  $usr->can('permissionUpdate') || $usr->can('roleAdd') || $usr->can('roleView') ||  $usr->can('roleUpdate') ||  $usr->can('roleDelete') || $usr->can('panelSettingAdd') || $usr->can('panelSettingView') ||  $usr->can('panelSettingDelete') ||  $usr->can('panelSettingUpdate'))
                 <li class="nav-item mb-5">
                    <a class="nav-link" href="#generalSettingsSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="generalSettingsSubmenu">
                        <i data-feather="settings"></i>
                        <span>General</span>
                        <i data-feather="chevron-down" class="ms-auto"></i>
                    </a>
                    <ul class="collapse list-unstyled {{ Route::is('tenant.permissions.index') || Route::is('tenant.permissions.edit') || Route::is('tenant.roles.show') || Route::is('roles.show') || Route::is('permissions.index') || Route::is('permissions.edit') || Route::is('permissions.create') || Route::is('roles.index') || Route::is('roles.edit') || Route::is('tenant.roles.index') || Route::is('tenant.roles.edit') || Route::is('tenant.roles.create') || Route::is('roles.create') || Route::is('tenant.systemInformation.index') || Route::is('systemInformation.index') || Route::is('systemInformation.edit') || Route::is('systemInformation.create') ? 'show' : '' }}" id="generalSettingsSubmenu" data-bs-parent="#sidebar-menu">

                            @if ($usr->can('panelSettingAdd') || $usr->can('panelSettingView') ||  $usr->can('panelSettingDelete') ||  $usr->can('panelSettingUpdate'))
                   
                              @if(function_exists('tenant') && tenant('id'))
                                <a class="nav-link {{ Route::is('tenant.systemInformation.index') || Route::is('tenant.systemInformation.edit') || Route::is('tenant.systemInformation.create') ? 'active' : '' }}" href="{{ route('tenant.systemInformation.index', tenant('id')) }}">Panel Settings</a>
                              @else
                        <a class="nav-link {{ Route::is('systemInformation.index') || Route::is('systemInformation.edit') || Route::is('systemInformation.create') ? 'active' : '' }}" href="{{ route('systemInformation.index') }}">Panel Settings</a>
                    @endif
                    @endif

                    @if ($usr->can('roleAdd') || $usr->can('roleView') ||  $usr->can('roleEdit') ||  $usr->can('roleDelete'))
                   @if(function_exists('tenant') && tenant('id'))
                    <a class="nav-link {{Route::is('tenant.roles.show') || Route::is('tenant.roles.index') || Route::is('tenant.roles.edit') || Route::is('tenant.roles.create') ? 'active' : '' }}" href="{{ route('tenant.roles.index', tenant('id')) }}">Role Management</a>
                   @else
                        <a class="nav-link {{Route::is('roles.show') || Route::is('roles.index') || Route::is('roles.edit') || Route::is('roles.create') ? 'active' : '' }}" href="{{ route('roles.index') }}">Role Management</a>
                    @endif
                    @endif

                    @if ($usr->can('permissionAdd') || $usr->can('permissionView') ||  $usr->can('permissionDelete') ||  $usr->can('permissionUpdate'))
                   
                    @if(function_exists('tenant') && tenant('id'))
        <a class="nav-link {{ Route::is('tenant.permissions.index') || Route::is('tenant.permissions.edit') || Route::is('tenant.permissions.create') ? 'active' : '' }}" href="{{ route('tenant.permissions.index', tenant('id')) }}">Permission Management</a>
                    @else
                        <a class="nav-link {{ Route::is('permissions.index') || Route::is('permissions.edit') || Route::is('permissions.create') ? 'active' : '' }}" href="{{ route('permissions.index') }}">Permission Management</a>
                    @endif
                    @endif

                    </ul>
                </li>
                @endif
            </ul>
        </nav>