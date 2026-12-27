<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SalesImportController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\GoogleSheetController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\DailySheetController;
use App\Http\Controllers\CreditController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

// Authentication Routes (PUBLIC - no middleware)
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
// First run of the Windows app: creates the shop's administrator, then closes itself.
Route::get('/setup', [SetupController::class, 'show'])->name('setup');
Route::post('/setup', [SetupController::class, 'store'])->name('setup.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Protected Routes (require login)
Route::middleware(['auth'])->group(function () {
    
    // Authentication routes (if any)
    if (file_exists(base_path('routes/auth.php'))) {
        require base_path('routes/auth.php');
    }

    // Dashboard routes
    Route::prefix('dashboard')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/stats', [DashboardController::class, 'getStats'])->name('dashboard.stats');
        Route::get('/chart-data', [DashboardController::class, 'getChartData'])->name('dashboard.chart-data');
        Route::get('/recent-activities', [DashboardController::class, 'getRecentActivitiesData'])->name('dashboard.recent-activities');
        Route::post('/quick-action', [DashboardController::class, 'quickAction'])->name('dashboard.quick-action');
        Route::post('/export', [DashboardController::class, 'exportData'])->name('dashboard.export');
    });

    // Product routes
    Route::prefix('products')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('products.index');
        Route::get('/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/', [ProductController::class, 'store'])->name('products.store');
        Route::get('/{product}', [ProductController::class, 'show'])->name('products.show');
        Route::get('/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::patch('/{product}/update-stock', [ProductController::class, 'updateStock'])->name('products.update-stock');
    });

    // Category routes
    Route::prefix('categories')->group(function () {
        Route::get('/', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/{category}', [CategoryController::class, 'show'])->name('categories.show');
        Route::get('/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    });

    // Supplier routes
    Route::resource('suppliers', SupplierController::class);

    // Inventory routes
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::get('/product/{product}/adjust', [InventoryController::class, 'adjustForm'])->name('adjust.form');
        Route::post('/product/{product}/adjust', [InventoryController::class, 'adjust'])->name('adjust');
        Route::get('/product/{product}/history', [InventoryController::class, 'history'])->name('history');
        Route::post('/product/{product}/quick-add', [InventoryController::class, 'quickAdd'])->name('quick-add');
    });

    // POS routes
    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::post('/cart/add', [PosController::class, 'addToCart'])->name('cart.add');
        Route::post('/cart/update', [PosController::class, 'updateCart'])->name('cart.update');
        Route::post('/cart/remove', [PosController::class, 'removeFromCart'])->name('cart.remove');
        Route::post('/cart/clear', [PosController::class, 'clearCart'])->name('cart.clear');
        Route::post('/checkout', [PosController::class, 'store'])->name('checkout');
        Route::get('/receipt/{sale}', [PosController::class, 'receipt'])->name('receipt');
        Route::get('/search', [PosController::class, 'search'])->name('search');
        
        // POS Customer routes
        Route::get('/search-customers', [PosController::class, 'searchCustomers'])->name('search-customers');
        Route::post('/select-customer', [PosController::class, 'selectCustomer'])->name('select-customer');
        Route::post('/clear-customer', [PosController::class, 'clearCustomer'])->name('clear-customer');
        Route::post('/quick-add-customer', [PosController::class, 'quickAddCustomer'])->name('quick-add-customer');
    });

    // Purchase Orders routes
    Route::resource('purchase-orders', PurchaseOrderController::class);
    Route::post('/purchase-orders/{purchaseOrder}/mark-ordered', [PurchaseOrderController::class, 'markOrdered'])->name('purchase-orders.mark-ordered');
    Route::get('/purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receiveForm'])->name('purchase-orders.receive-form');
    Route::post('/purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');

    // Sales Reports routes
    Route::prefix('sales')->name('sales.')->group(function () {
        Route::get('/', [SaleController::class, 'index'])->name('index');
        Route::get('/daily', [SaleController::class, 'daily'])->name('daily');
        Route::get('/weekly', [SaleController::class, 'weekly'])->name('weekly');
        Route::get('/weekly/export-csv', [SaleController::class, 'exportWeeklyCsv'])->name('weekly.export-csv');
        Route::get('/monthly', [SaleController::class, 'monthly'])->name('monthly');
        Route::get('/monthly/export-csv', [SaleController::class, 'exportMonthlyCsv'])->name('monthly.export-csv');
        
        // Import routes
        Route::get('/import', [SalesImportController::class, 'showForm'])->name('import.form');
        Route::post('/import/stock', [SalesImportController::class, 'uploadStock'])->name('import.stock');
        Route::post('/import/cost', [SalesImportController::class, 'uploadCost'])->name('import.cost');
        Route::get('/import/analyze', [SalesImportController::class, 'analyze'])->name('import.analyze');
        
        Route::get('/{sale}', [SaleController::class, 'show'])->name('show');
        Route::post('/{sale}/void', [SaleController::class, 'void'])->name('void');
        Route::get('/{sale}/print', [SaleController::class, 'print'])->name('print');
    });

    // Customer routes
    Route::resource('customers', CustomerController::class);
    Route::get('/customers/loyalty/dashboard', [CustomerController::class, 'loyalty'])->name('customers.loyalty');
    Route::get('/api/customers/search', [CustomerController::class, 'search'])->name('customers.search');

    // User Management routes
    Route::resource('users', UserController::class);
    Route::post('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::get('/users/{user}/activity', [UserController::class, 'activity'])->name('users.activity');
    Route::get('/activity-logs', [UserController::class, 'allActivity'])->name('users.activity.all');
    Route::get('/profile', [UserController::class, 'profile'])->name('users.profile');
    Route::post('/profile/update', [UserController::class, 'updateProfile'])->name('users.profile.update');

    // Reports routes
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/products', [ReportController::class, 'products'])->name('products');
        Route::get('/profit', [ReportController::class, 'profit'])->name('profit');
    });

    // Daily stock sheet and cash-up
    Route::prefix('daily-sheets')->name('daily-sheets.')->group(function () {
        Route::get('/', [DailySheetController::class, 'index'])->name('index');
        Route::post('/', [DailySheetController::class, 'store'])->name('store');
        Route::get('/{dailySheet}', [DailySheetController::class, 'show'])->name('show');
        Route::post('/{dailySheet}/counts', [DailySheetController::class, 'updateCounts'])->name('counts');
        Route::post('/{dailySheet}/cash-up', [DailySheetController::class, 'updateCashUp'])->name('cashup');
        Route::post('/{dailySheet}/expenses', [DailySheetController::class, 'addExpense'])->name('expenses.store');
        Route::delete('/{dailySheet}/expenses/{expense}', [DailySheetController::class, 'deleteExpense'])->name('expenses.destroy');
        Route::post('/{dailySheet}/credit', [DailySheetController::class, 'addCredit'])->name('credit.store');
        Route::delete('/{dailySheet}/credit/{credit}', [DailySheetController::class, 'deleteCredit'])->name('credit.destroy');
        Route::post('/{dailySheet}/receipts', [DailySheetController::class, 'addReceipt'])->name('receipts.store');
        Route::get('/{dailySheet}/receipts/{receipt}', [DailySheetController::class, 'showReceipt'])->name('receipts.show');
        Route::delete('/{dailySheet}/receipts/{receipt}', [DailySheetController::class, 'deleteReceipt'])->name('receipts.destroy');
        Route::post('/{dailySheet}/close', [DailySheetController::class, 'close'])->name('close');
        Route::post('/{dailySheet}/reopen', [DailySheetController::class, 'reopen'])->name('reopen');
    });

    // Customer debts
    Route::get('/credit', [CreditController::class, 'index'])->name('credit.index');
    Route::get('/credit/{customer}', [CreditController::class, 'show'])->name('credit.show');
});

// ========== M-PESA ROUTES ==========
// Only signed-in staff may start or check a payment. Safaricom itself calls the callback, so it has no sign-in.
Route::middleware(['auth'])->group(function () {
    Route::post('/mpesa/initiate', [App\Http\Controllers\MpesaController::class, 'initiate'])->name('mpesa.initiate');
    Route::get('/mpesa/query/{payment}', [App\Http\Controllers\MpesaController::class, 'query'])->name('mpesa.query');

    // Shop name, till number and M-Pesa keys (admin only)
    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/mpesa-check', [SettingController::class, 'check'])->name('settings.mpesa-check');
    Route::get('/settings/google-sheet', [GoogleSheetController::class, 'show'])->name('settings.sheet');
    Route::post('/settings/google-sheet', [GoogleSheetController::class, 'connect'])->name('settings.sheet.connect');
    Route::post('/settings/google-sheet/send', [GoogleSheetController::class, 'send'])->name('settings.sheet.send');
    Route::post('/settings/google-sheet/disconnect', [GoogleSheetController::class, 'disconnect'])->name('settings.sheet.disconnect');
});
Route::post('/mpesa/callback', [App\Http\Controllers\MpesaController::class, 'callback'])->name('mpesa.callback');

// Fallback route
Route::fallback(function () {
    return redirect()->route('login');
});