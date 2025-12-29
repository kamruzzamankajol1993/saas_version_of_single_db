<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\StockAdjustmentController;
use App\Http\Controllers\Admin\PayrollController;
use App\Http\Controllers\Admin\DamageAndLostController;
use App\Http\Controllers\Admin\SystemInformationController;
use App\Http\Controllers\Admin\VendorSortingController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\DesignationController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\ClientSayController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\NewsAndMediaController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\SocialLinkController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\Admin\ExtraPageController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\AboutUsController;
use App\Http\Controllers\Admin\ContactController;
use App\Http\Controllers\Front\TextController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Front\AuthController;
use App\Http\Controllers\Front\CustomerPersonalController;
use App\Http\Controllers\Admin\DefaultLocationController;
use App\Http\Controllers\Admin\SearchLogController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\HolidayCalenderController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\UnitController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\BarcodeController;
use App\Http\Controllers\Admin\SliderControlController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\RewardPointController;
use App\Http\Controllers\Admin\ExpenseCategoryController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\PosController;
use App\Http\Controllers\Admin\StockController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\AdvanceSalaryController;
use App\Http\Controllers\Admin\BankController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AccountingSettingController;
use App\Http\Controllers\Admin\OpeningBalanceController;
use App\Http\Controllers\Admin\ShareholderDepositController;
use App\Http\Controllers\Admin\ShareholderWithdrawController;
use App\Http\Controllers\Admin\CashBookController;
use App\Http\Controllers\Admin\BankBookController;
use App\Http\Controllers\Admin\MedicineGroupController;
use App\Http\Controllers\Admin\ProductTypeController;
use App\Http\Controllers\Admin\SellTypeController;
use App\Http\Controllers\Admin\RackController;

Route::get('/clear', function() {
    \Illuminate\Support\Facades\Artisan::call('cache:clear');
    \Illuminate\Support\Facades\Artisan::call('config:clear');
    \Illuminate\Support\Facades\Artisan::call('config:cache');
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    \Illuminate\Support\Facades\Artisan::call('route:clear');
    return redirect()->back();
});


Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
Route::post('/payment/success', [FrontController::class, 'paymentSuccess'])->name('payment.success');
Route::post('/payment/fail', [FrontController::class, 'paymentFail'])->name('payment.fail');
Route::post('/payment/cancel', [FrontController::class, 'paymentCancel'])->name('payment.cancel');

Route::resource('customerPersonalTicket', CustomerPersonalController::class);

Route::controller(CustomerPersonalController::class)->group(function () {
    Route::get('/customerGeneralTicketPdf/{id}', 'customerGeneralTicketPdf')->name('customerGeneralTicketPdf');
Route::get('/customerPersonalTicketPdf/{id}', 'customerPersonalTicketPdf')->name('customerPersonalTicketPdf');
    Route::get('/customerPersonalTicket', 'customerPersonalTicket')->name('customerPersonalTicket');
});
Route::controller(LoginController::class)->group(function () {

    Route::get('/', 'viewLoginPage')->name('viewLoginPage');
    Route::get('/password/reset', 'showLinkRequestForm')->name('showLinkRequestForm');
    Route::post('/password/reset/submit', 'reset')->name('reset');

});

Route::controller(TextController::class)->group(function () {
    Route::post('/textMessageAll', 'textMessage')->name('text.index');
});

Route::controller(AuthController::class)->group(function () {
    Route::get('/login-register', 'loginregisterPage')->name('front.loginRegister');

    Route::post('/login-user-post', 'loginUserPost')->name('front.loginUserPost');
    Route::post('/register-user-post', 'registerUserPost')->name('front.registerUserPost');

      // --- NEW PASSWORD RESET ROUTES ---
    Route::get('forgot-password', 'showForgotPasswordForm')->name('front.password.request');
    Route::post('forgot-password', 'sendResetLink')->name('front.password.email');
    Route::get('reset-password/{token}', 'showResetPasswordForm')->name('front.password.reset');
    Route::post('reset-password', 'resetPassword')->name('front.password.update'); // Note: This reuses the standard 'password.update' name
});


    



Route::group(['middleware' => ['auth']], function() {

Route::post('/purchase/payment/store', [App\Http\Controllers\Admin\PurchaseController::class, 'storePayment'])->name('purchase.payment.store');
    // --- Purchase Return Routes ---
Route::controller(App\Http\Controllers\Admin\PurchaseReturnController::class)
    ->prefix('purchase-return')
    ->name('purchase_return.')
    ->group(function () {
        
    Route::get('/', 'index')->name('index');
    Route::get('-data', 'data')->name('data'); // AJAX Table Data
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

// Standard Resource Routes
Route::resource('sell', App\Http\Controllers\Admin\SellController::class);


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



Route::get('/vendor-sorting-get-data', [VendorSortingController::class, 'getData'])->name('vendorSorting.getData');

    // Routes for products, categories, brands, etc.

      Route::post('rack/import', [RackController::class, 'import'])->name('rack.import');
Route::resource('rack', RackController::class);
Route::get('ajax-rack-data', [RackController::class, 'data'])->name('ajax.rack.data');

    Route::post('productType/import', [ProductTypeController::class, 'import'])->name('productType.import');
Route::resource('productType', ProductTypeController::class);
Route::get('ajax-productType-data', [ProductTypeController::class, 'data'])->name('ajax.productType.data');

Route::post('sellType/import', [SellTypeController::class, 'import'])->name('sellType.import');
Route::resource('sellType', SellTypeController::class);
Route::get('ajax-sellType-data', [SellTypeController::class, 'data'])->name('ajax.sellType.data');

Route::get('ajax-transactions', [TransactionController::class, 'data'])->name('ajax.transaction.data');
Route::resource('transaction', TransactionController::class)->except(['edit', 'update']);

Route::get('ajax-advance-salaries', [AdvanceSalaryController::class, 'data'])->name('ajax.advance_salary.data');
Route::resource('advance-salary', AdvanceSalaryController::class);
// Payroll Routes
Route::get('ajax-payrolls', [PayrollController::class, 'data'])->name('ajax.payroll.data');
Route::resource('payroll', PayrollController::class);
Route::get('payroll/payslip/{id}', [PayrollController::class, 'payslip'])->name('payroll.payslip');

Route::post('medicineGroup/import', [MedicineGroupController::class, 'import'])->name('medicineGroup.import');
Route::resource('medicineGroup', MedicineGroupController::class);
Route::get('ajax-medicineGroup-data', [MedicineGroupController::class, 'data'])->name('ajax.medicineGroup.data');

    // end routes for products, categories, brands, etc.
Route::get('ajax-attendances', [AttendanceController::class, 'data'])->name('ajax.attendance.data');
Route::resource('attendance', AttendanceController::class);
Route::get('ajax-employees', [EmployeeController::class, 'data'])->name('ajax.employee.data');
    Route::resource('employee', EmployeeController::class);




 Route::get('ajax_pharmacy_owners', [App\Http\Controllers\Admin\PharmacyOwnerController::class, 'data'])->name('ajax.pharmacy-owner.data');
Route::resource('pharmacy-owner', App\Http\Controllers\Admin\PharmacyOwnerController::class);
    Route::get('ajax_plans', [App\Http\Controllers\Admin\PlanController::class, 'data'])->name('ajax.plan.data');
Route::get('ajax_plans_delete', [App\Http\Controllers\Admin\PlanController::class, 'destroy'])->name('ajax.plan.delete'); // Matches your pattern
Route::post('plans/bulk-status-update', [App\Http\Controllers\Admin\PlanController::class, 'bulkStatusUpdate'])->name('ajax.plan.bulk-status-update');
Route::resource('plan', App\Http\Controllers\Admin\PlanController::class);

Route::get('ajax_features', [App\Http\Controllers\Admin\FeatureController::class, 'data'])->name('ajax.feature.data');
Route::get('ajax_features_delete', [App\Http\Controllers\Admin\FeatureController::class, 'destroy'])->name('ajax.feature.delete');
Route::resource('feature', App\Http\Controllers\Admin\FeatureController::class);

// If you want a specific route for features management later:
 Route::resource('feature', App\Http\Controllers\Admin\FeatureController::class);

  
    // SMS Gateway Setting Routes
    Route::get('setting/sms-gateway', [App\Http\Controllers\Admin\SmsGatewaySettingController::class, 'index'])->name('setting.sms.index');
    Route::post('setting/sms-gateway', [App\Http\Controllers\Admin\SmsGatewaySettingController::class, 'store'])->name('setting.sms.store');

 Route::get('featured-category', [App\Http\Controllers\Admin\FeaturedCategoryController::class, 'index'])->name('featured-category.index');
    Route::post('featured-category', [App\Http\Controllers\Admin\FeaturedCategoryController::class, 'update'])->name('featured-category.update');

Route::delete('review-images/{image}', [ReviewController::class, 'destroyImage'])->name('review.image.destroy');
    // Profit & Loss Routes
    Route::get('profit-and-loss', [ReportController::class, 'profitAndLossIndex'])->name('profit_and_loss.index');
    Route::get('profit-and-loss-generate', [ReportController::class, 'generateProfitAndLoss'])->name('profit_and_loss.generate');
     Route::get('profit-and-loss-print', [ReportController::class, 'printProfitAndLoss'])->name('profit_and_loss.print');


     // Trial Balance Routes
    Route::get('trial-balance', [ReportController::class, 'trialBalanceIndex'])->name('trial_balance.index');
    Route::get('trial-balance-generate', [ReportController::class, 'generateTrialBalance'])->name('trial_balance.generate');
    Route::get('trial-balance-print', [ReportController::class, 'printTrialBalance'])->name('trial_balance.print');

     // General Ledger
    Route::get('general-ledger', [ReportController::class, 'generalLedgerIndex'])->name('general_ledger.index');
    Route::get('general-ledger-generate', [ReportController::class, 'generateGeneralLedger'])->name('general_ledger.generate');
      Route::get('general-ledger-print', [ReportController::class, 'printGeneralLedger'])->name('general_ledger.print');
    
    // Balance Sheet

    Route::get('balance-sheet-generate', [ReportController::class, 'generateBalanceSheet'])->name('balance_sheet.generate');
     Route::get('balance-sheet-print', [ReportController::class, 'printBalanceSheet'])->name('balance_sheet.print');
    
    // A single endpoint for dependencies like the account list
    Route::get('dependencies', [ReportController::class, 'getReportDependencies'])->name('dependencies');
Route::get('admin/products/get-subcategories/{categoryId}', [ProductController::class, 'getSubcategories'])->name('product.get-subcategories');

     // Bank Book Report Routes
    Route::get('reports-bank-book', [BankBookController::class, 'index'])->name('reports.bank_book.index');
    Route::get('reports-bank-book-dependencies', [BankBookController::class, 'getDependencies'])->name('reports.bank_book.dependencies');
    Route::get('reports-bank-book-generate', [BankBookController::class, 'generateReport'])->name('reports.bank_book.generate');
    Route::get('reports/bank-book-print', [BankBookController::class, 'printReport'])->name('reports.bank_book.print');

    Route::get('reports-cash-book', [CashBookController::class, 'index'])->name('reports.cash_book.index');
    Route::get('reports-cash-book-dependencies', [CashBookController::class, 'getDependencies'])->name('reports.cash_book.dependencies');
    Route::get('reports-cash-book-generate', [CashBookController::class, 'generateReport'])->name('reports.cash_book.generate');
    Route::get('reports/cash-book-print', [CashBookController::class, 'printReport'])->name('reports.cash_book.print');


      // Shareholder Withdraw Routes
    Route::resource('shareholder-withdraws', ShareholderWithdrawController::class)->except('show');
    Route::get('ajax-shareholder-withdraws-data', [ShareholderWithdrawController::class, 'data'])->name('ajax.shareholder-withdraws.data');


    // Shareholder Deposit Routes
    Route::resource('shareholder-deposits', ShareholderDepositController::class)->except('show');
    Route::get('ajax-shareholder-deposits-data', [ShareholderDepositController::class, 'data'])->name('ajax.shareholder-deposits.data');

     // Opening Balances Routes
    Route::resource('opening-balances', OpeningBalanceController::class)->except('show');
    Route::get('ajax-opening-balances-data', [OpeningBalanceController::class, 'data'])->name('ajax.opening-balances.data');

     // Accounting Settings Routes
    Route::resource('accounting-settings', AccountingSettingController::class)->except('show');
    Route::get('ajax-accounting-settings-data', [AccountingSettingController::class, 'data'])->name('ajax.accounting-settings.data');


    // Chart of Accounts Routes
    Route::get('ajax-accounts', [AccountController::class, 'data'])->name('ajax.account.data');
Route::resource('account', AccountController::class);

    // Bank Routes
    Route::resource('banks', BankController::class);
    Route::get('ajax-banks-data', [BankController::class, 'data'])->name('ajax.banks.data');

    // Shareholder List Routes
    Route::get('/shareholders', [UserController::class, 'shareholderIndex'])->name('shareholders.index');
    Route::get('/ajax-shareholders-data', [UserController::class, 'shareholdersData'])->name('ajax.shareholders.data');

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

    // Stock Management Routes
    Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
    Route::get('stock-products-variants/{product}', [StockController::class, 'getVariants'])->name('stock.variants.get');
    Route::post('stock-update', [StockController::class, 'update'])->name('stock.update');
    Route::get('/stock-variants-history-size/{variant}/{sizeId}', [StockController::class, 'getHistory'])->name('stock.history.get');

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

Route::resource('pos', PosController::class);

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

    Route::resource('expense-category', ExpenseCategoryController::class);
Route::get('ajax-expense-category', [ExpenseCategoryController::class, 'data'])->name('expense-category.data');

Route::get('ajax-expenses', [ExpenseController::class, 'data'])->name('ajax.expense.data');
Route::resource('expense', ExpenseController::class);

    Route::prefix('reward-points')->name('reward.')->group(function () {
        Route::get('data', [RewardPointController::class, 'data'])->name('data');
    Route::get('settings', [RewardPointController::class, 'settings'])->name('settings');
    Route::post('settings', [RewardPointController::class, 'updateSettings'])->name('settings.update');
    Route::get('history', [RewardPointController::class, 'history'])->name('history');
    Route::get('history/{customer}', [RewardPointController::class, 'customerHistory'])->name('customer.history');
});
Route::get('pos-expired-products', [PosController::class, 'getExpiredProducts'])->name('pos.expired.products');
Route::post('/order-customer-quick-store', [OrderController::class, 'quickStoreCustomer'])->name('order.customer.quick-store');
    // Add this to your admin route group
Route::post('orders/bulk-update-status', [OrderController::class, 'bulkUpdateStatus'])->name('order.bulk-update-status');
    Route::post('order-payment/{order}', [OrderController::class, 'storePayment'])->name('order.payment.store');
// UPDATED: New Routes for Print using PosController
Route::get('/orders-print-a4/{id}', [PosController::class, 'printA4'])->name('pos.print.a4');
Route::get('/orders-print-pos/{id}', [PosController::class, 'printPOS'])->name('pos.print.pos');
Route::get('order-print-a5/{order}', [PosController::class, 'printA5'])->name('order.print.a5');

Route::get('order-search-customers', [OrderController::class, 'searchCustomers'])->name('order.search-customers');

       Route::get('ajax_orders', [OrderController::class, 'data'])->name('ajax.order.data');
        Route::post('storeorder-update-status/{order}', [OrderController::class, 'updateStatus'])->name('order.update-status');
    Route::get('orderstore_details/{id}', [OrderController::class, 'getDetails'])->name('order.get-details');
    Route::get('ordersdestroymultiple', [OrderController::class, 'destroyMultiple'])->name('order.destroy-multiple');
    Route::resource('order', OrderController::class);

     Route::get('order-get-customer-details/{id}', [OrderController::class, 'getCustomerDetails'])->name('order.get-customer-details');
    Route::get('order-search-products', [OrderController::class, 'searchProducts'])->name('order.search-products');
 Route::get('order-get-product-details/{id}', [OrderController::class, 'getProductDetails'])->name('order.get-product-details'); // Add this
    Route::get('slider-control', [SliderControlController::class, 'index'])->name('slider.control.index');
    Route::post('slider-control', [SliderControlController::class, 'update'])->name('slider.control.update');
    Route::get('slider-control/search', [SliderControlController::class, 'searchProducts'])->name('slider.control.search');

  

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

    // Unit Routes
    Route::get('ajax_units', [UnitController::class, 'data'])->name('ajax.unit.data');
    Route::resource('unit', UnitController::class);

  Route::post('unit/import', [UnitController::class, 'import'])->name('unit.import');
Route::post('product/import', [ProductController::class, 'import'])->name('product.import');
Route::get('product/alternatives/{id}', [App\Http\Controllers\Admin\ProductController::class, 'getAlternatives'])->name('product.alternatives');
// Product Routes
Route::post('products/bulk-status-update', [App\Http\Controllers\Admin\ProductController::class, 'bulkStatusUpdate'])->name('ajax.product.bulk-status-update');
    Route::get('ajax_products', [ProductController::class, 'data'])->name('ajax.product.data');
        Route::get('get_subcategories/{categoryId}', [ProductController::class, 'getSubcategories'])->name('get_subcategories');
    Route::get('get-sub-subcategories/{subcategoryId}', [ProductController::class, 'getSubSubcategories'])->name('get.sub-subcategories');
    Route::get('get-size-chart-entries/{id}', [ProductController::class, 'getSizeChartEntries'])->name('get.size-chart.entries');
    Route::resource('product', ProductController::class);
Route::get('ajax_products_delete', [ProductController::class, 'ajax_products_delete'])->name('ajax_products_delete');

Route::resource('coupon', CouponController::class);
Route::get('ajax-coupons', [CouponController::class, 'data'])->name('ajax.coupons.data');
Route::post('/coupons/apply', [CouponController::class, 'applyCoupon'])->name('coupons.apply');

    Route::controller(AuthController::class)->group(function () {

        Route::get('/user-dashboard', 'userDashboard')->name('front.userDashboard');
        Route::post('/profile/update', 'updateProfile')->name('profile.update');
        Route::post('/password/update', 'updatePassword')->name('password.update');
});
    //website part




Route::resource('defaultLocation', DefaultLocationController::class);
    Route::resource('searchLog', SearchLogController::class);

     Route::controller(SearchLogController::class)->group(function () {

    Route::get('/ajax-table-searchLog/data','data')->name('ajax.searchLogtable.data');


    });

    Route::resource('aboutUs', AboutUsController::class);
    Route::resource('contact', ContactController::class);

    Route::resource('banner', BannerController::class);
    Route::resource('clientSay', ClientSayController::class);
    //Route::resource('review', ReviewController::class);
    // Review Routes
    Route::resource('review', ReviewController::class);
    Route::get('ajax/reviews/data', [ReviewController::class, 'data'])->name('ajax.review.data');
    Route::resource('newsAndMedia', NewsAndMediaController::class);
    Route::resource('gallery', GalleryController::class);
    Route::resource('socialLink', SocialLinkController::class);
    Route::resource('blog', BlogController::class);
    Route::resource('extraPage', ExtraPageController::class);
    Route::resource('message', MessageController::class);

    //setting part start
    Route::resource('setting', SettingController::class);
    Route::resource('branch', BranchController::class);
    Route::resource('designation', DesignationController::class);
    Route::resource('permissions', PermissionController::class);
    Route::resource('roles', RoleController::class);
    Route::resource('users', UserController::class);
    Route::resource('systemInformation', SystemInformationController::class);


    Route::get('ajax-customers', [CustomerController::class, 'data'])->name('ajax.customer.data');
    Route::resource('customer', CustomerController::class);
    Route::post('/customer/ajax-store', [CustomerController::class,'ajaxStore'])->name('customer.ajax.store');

    Route::resource('service', ServiceController::class);


    Route::controller(ServiceController::class)->group(function () {
    
        Route::get('/service/export','exportServices')->name('service.export');
    });

   

    


    Route::controller(CustomerController::class)->group(function () {
Route::get('/customers/export','exportCustomers')->name('customer.export');
        Route::get('/customers/check-email','checkEmailUniqueness')->name('customers.checkEmail');

    Route::get('/downloadcustomerPdf','downloadcustomerPdf')->name('downloadcustomerPdf');
    Route::get('/downloadcustomerExcel','downloadcustomerExcel')->name('downloadcustomerExcel');
    Route::get('/ajax-table-customer/data','data')->name('ajax.customertable.data');


    });





    Route::controller(UserController::class)->group(function () {

    Route::get('/downloadUserPdf','downloadUserPdf')->name('downloadUserPdf');
    Route::get('/downloadUserExcel','downloadUserExcel')->name('downloadUserExcel');
    Route::get('/ajax-table-user/data','data')->name('ajax.usertable.data');


    });

    // holiday route added
    Route::resource('holidayCalender', HolidayCalenderController::class)->parameters([
    'holidayCalender' => 'aircraft_model_id' // This tells Laravel to use 'aircraft_model_id' instead of 'holidayCalender'
]);

    Route::controller(HolidayCalenderController::class)->group(function () {

        Route::get('/ajax-table-holidayCalender/data','data')->name('ajax.holidayCalendertable.data');
 });

Route::get('holidayCalender_data', [HolidayCalenderController::class, 'data'])->name('holidayCalender.data');
Route::delete('holidayCalender/single/{holidayCalender_id}', [HolidayCalenderController::class, 'deleteSingleHoliday'])->name('holidayCalender.deleteSingle');
    ///holiday route addd ended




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
Route::post('permissions/bulk-delete', [PermissionController::class, 'destroyMultiple'])->name('permissions.bulk_delete');

     Route::controller(PermissionController::class)->group(function () {

    Route::get('/downloadPermissionPdf','downloadPermissionPdf')->name('downloadPermissionPdf');
    Route::get('/downloadPermissionExcel','downloadPermissionExcel')->name('downloadPermissionExcel');
    Route::get('/ajax-table-permission/data','data')->name('ajax.permissiontable.data');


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

    Route::controller(UserController::class)->group(function () {


        Route::get('/activeOrInActiveUser/{status}/{id}', 'activeOrInActiveUser')->name('activeOrInActiveUser');

    });


    Route::controller(SettingController::class)->group(function () {

        Route::get('/error_500', 'error_500')->name('error_500');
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
    //setting part end
});

Route::get('/tenancy/assets/{path}', [Stancl\Tenancy\Controllers\TenantAssetController::class, 'show'])
    ->where('path', '(.*)')
    ->name('stancl.tenancy.asset');