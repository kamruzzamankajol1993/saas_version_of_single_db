<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByPath;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use App\Http\Controllers\Tenant\Auth\TenantLoginController;
use App\Http\Controllers\Tenant\TenantDashboardController;
use App\Http\Controllers\Admin\SystemInformationController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\DesignationController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\VendorSortingController;
use App\Http\Controllers\Admin\DamageAndLostController;
use App\Http\Controllers\Admin\StockAdjustmentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\MedicineGroupController;
use App\Http\Controllers\Admin\ProductTypeController;
use App\Http\Controllers\Admin\SellTypeController;
use App\Http\Controllers\Admin\RackController;
use App\Http\Controllers\Admin\PosController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\PayrollController;
use App\Http\Controllers\Admin\AdvanceSalaryController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\ExpenseCategoryController;
use App\Http\Controllers\Admin\ExpenseController;

Route::group([
    'prefix' => '{tenant}', 
    'middleware' => [
        'web',
        InitializeTenancyByPath::class,
        //PreventAccessFromCentralDomains::class,
    ],
], function () {

    // Auth Routes
    Route::get('/login', [TenantLoginController::class, 'showLoginForm'])->name('tenant.login');
    Route::post('/login', [TenantLoginController::class, 'login'])->name('tenant.login.submit');
    Route::post('/logout', [TenantLoginController::class, 'logout'])->name('tenant.logout');

    // Protected Routes
    Route::middleware('auth')->group(function () {
        
        Route::get('/', function () {
            return redirect()->route('tenant.dashboard');
        });

        Route::middleware(['plan.feature:module_accounting'])->group(function () {
            // Accounting modules placeholder
        });

        // --- START FIX: Named Group to prevent collision with Central Admin routes ---
        Route::group(['as' => 'tenant.'], function () {


            Route::resource('expense-category', ExpenseCategoryController::class);
Route::get('ajax-expense-category', [ExpenseCategoryController::class, 'data'])->name('expense-category.data');

Route::get('ajax-expenses', [ExpenseController::class, 'data'])->name('ajax.expense.data');
Route::resource('expense', ExpenseController::class);

            Route::get('ajax-transactions', [TransactionController::class, 'data'])->name('ajax.transaction.data');
Route::resource('transaction', TransactionController::class)->except(['edit', 'update']);

            Route::get('ajax-accounts', [AccountController::class, 'data'])->name('ajax.account.data');
Route::resource('account', AccountController::class);


            Route::get('ajax-advance-salaries', [AdvanceSalaryController::class, 'data'])->name('ajax.advance_salary.data');
Route::resource('advance-salary', AdvanceSalaryController::class);

Route::get('payroll/payslip/{id}', [PayrollController::class, 'payslip'])->name('payroll.payslip');
            // Payroll Routes
Route::get('ajax-payrolls', [PayrollController::class, 'data'])->name('ajax.payroll.data');
Route::resource('payroll', PayrollController::class);


            Route::get('ajax-attendances', [AttendanceController::class, 'data'])->name('ajax.attendance.data');
Route::resource('attendance', AttendanceController::class);

Route::get('ajax-employees', [EmployeeController::class, 'data'])->name('ajax.employee.data');
    Route::resource('employee', EmployeeController::class);
            Route::prefix('reports')->name('report.')->group(function () {

                Route::get('/balance-sheet', [ReportController::class, 'balanceSheet'])->name('balance_sheet');
    Route::get('/account-statement', [ReportController::class, 'accountStatement'])->name('account_statement');
    Route::get('/expense-report', [ReportController::class, 'expenseReport'])->name('expense_report');
    Route::get('salesReport', [ReportController::class, 'salesReport'])->name('sales');
    Route::get('sales-data', [ReportController::class, 'salesReportData'])->name('sales.data');

    Route::get('customer', [ReportController::class, 'customerReport'])->name('customer');
    Route::get('customer-data', [ReportController::class, 'customerReportData'])->name('customer.data');

    Route::get('category', [ReportController::class, 'categoryReport'])->name('category');
    Route::get('category-data', [ReportController::class, 'categoryReportData'])->name('category.data');

    Route::get('income', [ReportController::class, 'incomeReport'])->name('income');
    Route::get('income-data', [ReportController::class, 'incomeReportData'])->name('income.data');

    Route::get('profit-loss', [ReportController::class, 'profitLossReport'])->name('profit_loss');
    Route::get('profit-loss/data', [ReportController::class, 'profitLossReportData'])->name('profit_loss.data');
});

Route::post('/purchase/payment/store', [App\Http\Controllers\Admin\PurchaseController::class, 'storePayment'])->name('purchase.payment.store');
            // --- Purchase Return Routes ---
Route::controller(App\Http\Controllers\Admin\PurchaseReturnController::class)
    ->prefix('purchase-return')
    ->name('purchase_return.')
    ->group(function () {
        
    Route::get('/', 'index')->name('index');
    Route::get('/data', 'data')->name('data'); // AJAX Table Data
    Route::get('/create', 'create')->name('create');
    Route::post('/search-purchase', 'searchPurchase')->name('search'); // AJAX Search
    Route::post('/store', 'store')->name('store');

    // View & Print Routes
    Route::get('/view-modal/{id}', 'viewModal')->name('view.modal');
    Route::get('/print-a4/{id}', 'printA4')->name('print.a4');

    Route::get('/show/{id}', 'show')->name('show'); // New Show Page
        Route::post('/payment/store', 'storePayment')->name('payment.store');
});

            Route::controller(App\Http\Controllers\Admin\ExchangeController::class)->prefix('exchange')->name('exchange.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('-data', 'data')->name('data');
    Route::get('/create', 'create')->name('create');
    Route::post('/search-invoice', 'searchInvoice')->name('search'); // AJAX search
    Route::post('/store', 'store')->name('store');

    // New Invoice Routes
    Route::get('/view-modal/{id}', 'viewInvoiceModal')->name('view.modal');
    Route::get('/print-a4/{id}', 'printA4')->name('print.a4');
    Route::get('/print-pos/{id}', 'printPOS')->name('print.pos');
});

            Route::resource('pos', PosController::class);
Route::get('pos-expired-products', [PosController::class, 'getExpiredProducts'])->name('pos.expired.products');
// Route to handle live customer search
Route::get('/orders-invoice/{order}', [PosController::class, 'showInvoice'])->name('pos.orders.invoice');
Route::get('/orders-print/{order}', [PosController::class, 'printInvoice'])->name('pos.orders.print');
Route::post('/orders-store', [PosController::class, 'storeOrder'])->name('pos.orders.store');
Route::get('customers-search', [PosController::class, 'search'])->name('customers.search');
Route::get('/bundle-offers', [PosController::class, 'getBundleOffers'])->name('pos.bundle-offers.get');
Route::get('/bundle-offers/{bundleOfferProduct}', [PosController::class, 'getBundleOfferDetails'])->name('pos.bundle-offers.details');
// Route to handle new customer creation
Route::post('customers', [PosController::class, 'store'])->name('customers.store');
Route::get('pos-products', [PosController::class, 'getProducts'])->name('pos.products.get');
    Route::get('pos-products/{product}', [PosController::class, 'getProductDetails'])->name('pos.products.details');


    // UPDATED: New Routes for Print using PosController
Route::get('/orders-print-a4/{id}', [PosController::class, 'printA4'])->name('pos.print.a4');
Route::get('/orders-print-pos/{id}', [PosController::class, 'printPOS'])->name('pos.print.pos');
Route::get('order-print-a5/{order}', [PosController::class, 'printA5'])->name('order.print.a5');


            Route::get('ajax-customers', [CustomerController::class, 'data'])->name('ajax.customer.data');
    Route::resource('customer', CustomerController::class);
    Route::post('/customer/ajax-store', [CustomerController::class,'ajaxStore'])->name('customer.ajax.store');


             Route::controller(App\Http\Controllers\Admin\SellController::class)->prefix('sell')->name('sell.')->group(function () {
    
    // Custom Routes (Must be defined before resource to avoid conflict)
    Route::get('-get-data', 'data')->name('data'); // AJAX Data
    Route::get('/search-products', 'searchProducts')->name('searchProducts');
    
    // Payment Routes
    Route::post('/payment/store', 'storePayment')->name('payment.store');
    Route::get('/payment/history/{id}', 'paymentHistory')->name('payment.history');
Route::post('/bulk-delete', 'bulkDelete')->name('bulk_delete');
    // PDF & View Routes
    //Route::get('/pdf/{id}', 'printInvoicePdf')->name('pdf');
    Route::get('/view-modal/{id}', 'viewInvoiceModal')->name('view.modal');
    Route::get('/pdf/{id}/{format}', 'printInvoicePdf')->name('pdf');
});

 Route::controller(VendorSortingController::class)->prefix('vendor-sorting')->name('vendor_sorting.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data'); // AJAX Data Route
        Route::get('/manage/{brand}/{supplier}', 'manage')->name('manage');
        Route::post('/store', 'store')->name('store');

        // --- NEW: Edit & Update Routes ---
            Route::get('/edit/{id}', 'edit')->name('edit');
            Route::put('/update/{id}', 'update')->name('update');
        
        // AJAX Actions
        Route::post('/move-to-order', 'moveToOrder')->name('move_to_order');
        Route::post('/move-back', 'moveBack')->name('move_back');
        Route::post('/delete-items', 'deleteItems')->name('delete_items');
    });
            // --- Damage & Lost Custom Routes ---
    Route::controller(DamageAndLostController::class)->group(function () {
        Route::get('ajax/damage-lost/data', 'data')->name('ajax.damage-lost.data');
        Route::get('ajax/damage-lost/search', 'searchProducts')->name('ajax.damage-lost.search');
    });

    // --- Damage & Lost Resource Routes ---
    Route::resource('damage-lost', DamageAndLostController::class);


            // --- Stock Adjustment Custom Routes ---
    Route::controller(StockAdjustmentController::class)->group(function () {
        // Data Route with custom URL
        Route::get('stock-adjustment-data', 'data')->name('stock_adjustment.data');
        // History Route
        Route::get('stock-adjustment/history/{id}', 'history')->name('stock_adjustment.history');
    });

    // --- Stock Adjustment Resource Routes ---
    // Using 'names' array to match the underscore naming convention in your Blade (stock_adjustment.*)
    Route::resource('stock-adjustment', StockAdjustmentController::class)
        ->only(['index', 'store'])
        ->names([
            'index' => 'stock_adjustment.index',
            'store' => 'stock_adjustment.store',
        ]);


            Route::resource('purchase', PurchaseController::class);
    Route::get('ajax-purchases-data', [PurchaseController::class, 'data'])->name('ajax.purchase.data');
    Route::get('ajax-purchase-search-products', [PurchaseController::class, 'searchProducts'])->name('ajax.purchase.search-products');

               // Supplier Routes
     Route::post('supplier/import', [SupplierController::class, 'import'])->name('supplier.import');
    Route::resource('supplier', SupplierController::class);
    Route::get('ajax-suppliers-data', [SupplierController::class, 'data'])->name('ajax.supplier.data');
    Route::get('suppliers-export-pdf', [SupplierController::class, 'exportPdf'])->name('supplier.export.pdf');
    Route::get('suppliers-export-excel', [SupplierController::class, 'exportExcel'])->name('supplier.export.excel');

            Route::get('barcode', [BarcodeController::class, 'index'])->name('barcode.index');
            Route::get('barcode/search', [BarcodeController::class, 'search'])->name('barcode.search');
            Route::post('barcode/print', [BarcodeController::class, 'print'])->name('barcode.print');

            Route::post('brand/import', [BrandController::class, 'import'])->name('brand.import');
            Route::get('ajax_brands', [BrandController::class, 'data'])->name('ajax.brand.data');
            Route::resource('brand', BrandController::class);

            Route::get('ajax_category', [CategoryController::class, 'data'])->name('ajax.category.data');
            Route::resource('category', CategoryController::class);
Route::post('category/import', [CategoryController::class, 'import'])->name('category.import');

            Route::get('ajax_unit', [UnitController::class, 'data'])->name('ajax.unit.data');
            Route::resource('unit', UnitController::class);
Route::post('unit/import', [UnitController::class, 'import'])->name('unit.import');
            // Unit Routes
            Route::get('ajax_units', [UnitController::class, 'data'])->name('ajax.unit.data');
            Route::resource('unit', UnitController::class);

            Route::post('product/import', [ProductController::class, 'import'])->name('product.import');
Route::get('product/alternatives/{id}', [App\Http\Controllers\Admin\ProductController::class, 'getAlternatives'])->name('product.alternatives');
            Route::post('products/bulk-status-update', [App\Http\Controllers\Admin\ProductController::class, 'bulkStatusUpdate'])->name('ajax.product.bulk-status-update');
    Route::get('ajax_products', [ProductController::class, 'data'])->name('ajax.product.data');
        Route::get('get_subcategories/{categoryId}', [ProductController::class, 'getSubcategories'])->name('get_subcategories');
    Route::get('get-sub-subcategories/{subcategoryId}', [ProductController::class, 'getSubSubcategories'])->name('get.sub-subcategories');
    Route::get('get-size-chart-entries/{id}', [ProductController::class, 'getSizeChartEntries'])->name('get.size-chart.entries');
    Route::resource('product', ProductController::class);
Route::get('ajax_products_delete', [ProductController::class, 'ajax_products_delete'])->name('ajax_products_delete');
Route::get('admin/products/get-subcategories/{categoryId}', [ProductController::class, 'getSubcategories'])->name('product.get-subcategories');
            Route::post('rack/import', [RackController::class, 'import'])->name('rack.import');
            Route::resource('rack', RackController::class);
            Route::get('ajax-rack-data', [RackController::class, 'data'])->name('ajax.rack.data');

            Route::post('productType/import', [ProductTypeController::class, 'import'])->name('productType.import');
            Route::resource('productType', ProductTypeController::class);
            Route::get('ajax-productType-data', [ProductTypeController::class, 'data'])->name('ajax.productType.data');

            Route::post('sellType/import', [SellTypeController::class, 'import'])->name('sellType.import');
            Route::resource('sellType', SellTypeController::class);
            Route::get('ajax-sellType-data', [SellTypeController::class, 'data'])->name('ajax.sellType.data');

            Route::post('medicineGroup/import', [MedicineGroupController::class, 'import'])->name('medicineGroup.import');
            Route::resource('medicineGroup', MedicineGroupController::class);
            Route::get('ajax-medicineGroup-data', [MedicineGroupController::class, 'data'])->name('ajax.medicineGroup.data');
            
            Route::resource('setting', SettingController::class);
            Route::resource('branch', BranchController::class);
            Route::resource('designation', DesignationController::class);
            Route::resource('permissions', PermissionController::class);
            Route::resource('roles', RoleController::class);
            Route::resource('users', UserController::class);
            Route::resource('systemInformation', SystemInformationController::class);

            // Dashboard
            Route::get('/dashboard', [TenantDashboardController::class, 'index'])->name('dashboard');

            // Permission Custom Routes
            Route::controller(PermissionController::class)->group(function () {
                Route::get('/downloadPermissionPdf','downloadPermissionPdf')->name('downloadPermissionPdf');
                Route::get('/downloadPermissionExcel','downloadPermissionExcel')->name('downloadPermissionExcel');
                Route::get('/ajax-table-permission/data','data')->name('ajax.permissiontable.data');
            });

            Route::controller(DesignationController::class)->group(function () {

                Route::get('/downloadDesignationPdf','downloadDesignationPdf')->name('downloadDesignationPdf');
                Route::get('/downloadDesignationExcel','downloadDesignationExcel')->name('downloadDesignationExcel');
                Route::get('/ajax-table-designation/data','data')->name('ajax.designationtable.data');
    
            });

            Route::controller(BranchController::class)->group(function () {

            Route::get('/downloadBranchPdf','downloadBranchPdf')->name('downloadBranchPdf');
            Route::get('/downloadBranchExcel','downloadBranchExcel')->name('downloadBranchExcel');
            Route::get('/ajax-table-branch/data','data')->name('ajax.branchtable.data');


            });

            Route::controller(UserController::class)->group(function () {

            Route::get('/downloadUserPdf','downloadUserPdf')->name('downloadUserPdf');
            Route::get('/downloadUserExcel','downloadUserExcel')->name('downloadUserExcel');
            Route::get('/ajax-table-user/data','data')->name('ajax.usertable.data');


            });


            Route::controller(SystemInformationController::class)->group(function () {

    Route::get('/downloadSystemInformationPdf','downloadSystemInformationPdf')->name('downloadSystemInformationPdf');
    Route::get('/downloadSystemInformationExcel','downloadSystemInformationExcel')->name('downloadSystemInformationExcel');
    Route::get('/ajax-table-systemInformation/data','data')->name('ajax.systemInformationtable.data');


    });



    Route::controller(RoleController::class)->group(function () {

    Route::get('/downloadRolePdf','downloadRolePdf')->name('downloadRolePdf');
    Route::get('/downloadRoleExcel','downloadRoleExcel')->name('downloadRoleExcel');
    Route::get('/ajax-table-role/data','data')->name('ajax.roletable.data');


    });

     Route::controller(BranchController::class)->group(function () {

    Route::get('/downloadBranchPdf','downloadBranchPdf')->name('downloadBranchPdf');
    Route::get('/downloadBranchExcel','downloadBranchExcel')->name('downloadBranchExcel');
    Route::get('/ajax-table-branch/data','data')->name('ajax.branchtable.data');


    });

    Route::controller(DesignationController::class)->group(function () {

    Route::get('/downloadDesignationPdf','downloadDesignationPdf')->name('downloadDesignationPdf');
    Route::get('/downloadDesignationExcel','downloadDesignationExcel')->name('downloadDesignationExcel');
    Route::get('/ajax-table-designation/data','data')->name('ajax.designationtable.data');
    

    });

            // Setting Custom Routes
            Route::controller(SettingController::class)->group(function () {
                Route::get('/error_500', 'error_500')->name('error_500');
                
                // Note: I removed 'tenant.' from the names below because the group ['as' => 'tenant.'] adds it automatically.
                Route::get('/profileView', 'profileView')->name('profileView');
                Route::get('/profileSetting', 'profileSetting')->name('profileSetting');

                Route::post('/profileSettingUpdate', 'profileSettingUpdate')->name('profileSettingUpdate');
                Route::post('/passwordUpdate', 'passwordUpdate')->name('passwordUpdate');
                Route::post('/checkMailPost', 'checkMailPost')->name('checkMailPost');
                Route::get('/checkMailForPassword', 'checkMailForPassword')->name('checkMailForPassword');

                Route::get('/newEmailNotify', 'newEmailNotify')->name('newEmailNotify');
                Route::post('/postPasswordChange', 'postPasswordChange')->name('postPasswordChange');
                Route::get('/accountPasswordChange/{id}', 'accountPasswordChange')->name('accountPasswordChange');
            });

        });
        // --- END FIX ---
        
    });
});