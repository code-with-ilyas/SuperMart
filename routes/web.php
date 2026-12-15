<?php

use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MartRecordController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerLedgerController;
use App\Http\Controllers\DashboardReportController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExpenseReportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LowStockController;
use App\Http\Controllers\POSController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductUnitController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\RecurringExpenseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleReturnController;
use App\Http\Controllers\ShortExpiryController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockOutController;
use App\Http\Controllers\StockReportController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupplierPaymentController;
use App\Http\Controllers\SupplierPurchaseController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TradingReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public White-Label Home
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');

/*
|--------------------------------------------------------------------------
| Super Admin SaaS Control Center (/admin/*)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:Super Admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/backup', [AdminDashboardController::class, 'backup'])->name('backup');

        // Clients & Subscriptions Manager
        Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
        Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');
        Route::patch('/tenants/{tenant}', [TenantController::class, 'update'])->name('tenants.update');
        Route::patch('/tenants/{tenant}/toggle', [TenantController::class, 'toggleStatus'])->name('tenants.toggle');
        Route::patch('/tenants/{tenant}/mode', [TenantController::class, 'updateMode'])->name('tenants.mode');
        Route::patch('/tenants/{tenant}/subscription', [TenantController::class, 'updateSubscription'])->name('tenants.subscription');
        Route::patch('/tenants/{tenant}/modules', [TenantController::class, 'updateModules'])->name('tenants.modules');

        // Branches under a tenant
        Route::post('/tenants/{tenant}/branches', [BranchController::class, 'store'])->name('tenants.branches.store');
        Route::patch('/branches/{branch}/toggle', [BranchController::class, 'toggle'])->name('branches.toggle');

        // Home Page & Branding Studio CMS
        Route::get('/settings', [SiteSettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SiteSettingController::class, 'update'])->name('settings.update');
    });

/*
|--------------------------------------------------------------------------
| Shared Authenticated Profile Routes (Super Admin + Client Users)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Client ERP Operational Routes (Tenant Active + Module + Role Isolated)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'tenant.active'])->group(function () {

    // Dashboard & Analytics
    Route::get('/dashboard', [DashboardReportController::class, 'dashboard'])->middleware('permission:dashboard')->name('dashboard');
    Route::middleware('permission:reports')->group(function () {
        Route::get('/expense-report', [DashboardReportController::class, 'expenseReport'])->name('expense.report');
        Route::get('/profit-report', [DashboardReportController::class, 'profitReport'])->name('profit.report');
    });

    // Point of Sale (Admin & Cashier)
    Route::middleware(['tenant.active:pos', 'permission:pos'])->group(function () {
        Route::get('/pos', [POSController::class, 'index'])->name('pos.index');
        Route::post('/pos', [POSController::class, 'store'])->name('pos.store');
        Route::post('/pos/store', [POSController::class, 'store'])->name('pos.store.legacy');
        Route::get('/pos/search', [POSController::class, 'search'])->name('pos.search');
        Route::get('/pos/print/{id}', [POSController::class, 'printOrder'])->name('pos.print');
        Route::get('/pos/invoice/{id}', [POSController::class, 'invoice'])->name('pos.invoice');
        Route::get('/pos/product-stock/{id}', [POSController::class, 'getProductStock'])->name('pos.product.stock');
        Route::get('/pos/stock/{id}', [POSController::class, 'getProductStock'])->name('pos.stock');
        Route::post('/pos/customers/store', [POSController::class, 'storeCustomer'])->name('pos.customers.store');
        Route::post('/pos/draft/store', [POSController::class, 'storeDraft'])->name('pos.draft.store');
        Route::delete('/pos/draft/{id}/delete', [POSController::class, 'deleteDraft'])->name('pos.draft.delete');
        Route::get('/pos/history', [POSController::class, 'history'])->name('pos.history');
        Route::get('/pos/drafts', [POSController::class, 'drafts'])->name('pos.drafts');
    });

    // Customers & Ledger (Baqaya)
    Route::middleware(['tenant.active:customers', 'permission:customers'])->group(function () {
        Route::get('customer-ledger', [CustomerLedgerController::class, 'index'])->name('customer-ledger.index');
        Route::get('customers/{customer}/ledger', [CustomerLedgerController::class, 'ledger'])->name('customers.ledger');
        Route::get('customers/{customer}/ledger/print', [CustomerLedgerController::class, 'ledgerPrint'])->name('customers.ledger.print');
        Route::post('customers/{customer}/payments', [CustomerLedgerController::class, 'storePayment'])->name('customers.payments.store');
        Route::delete('customers/{customer}/payments/{payment}', [CustomerLedgerController::class, 'destroyPayment'])->name('customers.payments.destroy');
        Route::resource('customers', CustomerController::class)->except(['show']);
    });

    // Client Branch Creation (enforces Single vs Multi-Branch limit)
    Route::post('/branches', [BranchController::class, 'storeForCurrentTenant'])
        ->middleware(['admin', 'permission:settings', 'station.access:create'])
        ->name('client.branches.store');

    // Role-Permission Guarded Client ERP Modules
    // (tenant module must be enabled AND the user's role must grant it)
    Route::group([], function () {

        // Staff, Roles & Branches Management
        Route::middleware('permission:team')->group(function () {
            Route::get('/team', [TeamController::class, 'index'])->name('team.index');
            Route::post('/team/users', [TeamController::class, 'storeUser'])->name('team.users.store');
            Route::patch('/team/users/{user}', [TeamController::class, 'updateUser'])->name('team.users.update');
            Route::delete('/team/users/{user}', [TeamController::class, 'destroyUser'])->name('team.users.destroy');
            Route::post('/team/roles', [TeamController::class, 'storeRole'])->name('team.roles.store');
            Route::patch('/team/roles/{role}', [TeamController::class, 'updateRole'])->name('team.roles.update');
            Route::delete('/team/roles/{role}', [TeamController::class, 'destroyRole'])->name('team.roles.destroy');
        });

        // Product Management
        Route::middleware(['tenant.active:products', 'permission:products'])->group(function () {
            Route::resource('product-categories', ProductCategoryController::class)->except(['show']);
            Route::resource('product-units', ProductUnitController::class)->except(['show']);
            Route::get('products/lookup', [ProductController::class, 'lookupByBarcode'])->name('products.lookup');
            Route::resource('products', ProductController::class)->except(['show']);
        });

        // Stock Management
        Route::middleware(['tenant.active:stocks', 'permission:stocks'])->group(function () {
            Route::get('stocks/lookup', [StockController::class, 'lookupByBarcode'])->name('stocks.lookup');
            Route::resource('stocks', StockController::class)->except(['show']);
        });

        // Suppliers
        Route::middleware(['tenant.active:suppliers', 'permission:suppliers'])->group(function () {
            Route::resource('suppliers', SupplierController::class)->except(['show']);
        });

        // Supplier Purchases
        Route::middleware(['tenant.active:supplier_purchases', 'permission:purchases'])->group(function () {
            Route::get('supplier-purchases/lookup', [SupplierPurchaseController::class, 'lookupByBarcode'])->name('supplier-purchases.lookup');
            Route::post('supplier-purchases/quick-product', [SupplierPurchaseController::class, 'storeQuickProduct'])->name('supplier-purchases.quick-product');
            Route::post('supplier-purchases/{id}/mark-received', [SupplierPurchaseController::class, 'markReceived'])->name('supplier-purchases.mark-received');
            Route::resource('supplier-purchases', SupplierPurchaseController::class)->except(['show']);

            Route::get('supplier-payments', [SupplierPaymentController::class, 'index'])->name('supplier-payments.index');
            Route::post('supplier-payments', [SupplierPaymentController::class, 'store'])->name('supplier-payments.store');
            Route::delete('supplier-payments/{supplierPayment}', [SupplierPaymentController::class, 'destroy'])->name('supplier-payments.destroy');

            Route::get('purchase-returns', [PurchaseReturnController::class, 'index'])->name('purchase-returns.index');
            Route::post('purchase-returns', [PurchaseReturnController::class, 'store'])->name('purchase-returns.store');
            Route::get('purchase-returns/{purchaseReturn}/edit', [PurchaseReturnController::class, 'edit'])->name('purchase-returns.edit');
            Route::put('purchase-returns/{purchaseReturn}', [PurchaseReturnController::class, 'update'])->name('purchase-returns.update');
            Route::delete('purchase-returns/{purchaseReturn}', [PurchaseReturnController::class, 'destroy'])->name('purchase-returns.destroy');
        });

        // Sale Returns (fixed route order: static routes before /{id})
        Route::middleware(['tenant.active:sale_returns', 'permission:pos'])->prefix('sale-returns')->name('sale-returns.')->group(function () {
            Route::get('/', [SaleReturnController::class, 'index'])->name('index');
            Route::get('/create', [SaleReturnController::class, 'create'])->name('create');
            Route::post('/', [SaleReturnController::class, 'store'])->name('store');
            Route::get('/search-products', [SaleReturnController::class, 'searchProducts'])->name('search-products');
            Route::get('/search-orders', [SaleReturnController::class, 'searchOrders'])->name('search-orders');
            Route::get('/order/{id}/items', [SaleReturnController::class, 'orderItems'])->name('order-items');
            Route::get('/stats', [SaleReturnController::class, 'getReturnStats'])->name('stats');
            Route::get('/{id}', [SaleReturnController::class, 'show'])->name('show');
            Route::get('/{id}/print', [SaleReturnController::class, 'print'])->name('print');
            Route::put('/{id}/status', [SaleReturnController::class, 'updateStatus'])->name('update-status');
            Route::delete('/{id}', [SaleReturnController::class, 'destroy'])->name('destroy');
        });

        // Mart POS Records
        Route::middleware(['tenant.active:mart_records', 'permission:reports'])->group(function () {
            Route::get('mart-records/preview', [MartRecordController::class, 'preview'])->name('mart-records.preview');
            Route::get('mart-records/pdf', [MartRecordController::class, 'pdf'])->name('mart-records.pdf');
            Route::get('mart-records/print', [MartRecordController::class, 'print'])->name('mart-records.print');
            Route::resource('mart-records', MartRecordController::class);
        });

        // Stock Reports
        Route::middleware(['tenant.active:stock_reports', 'permission:reports'])->group(function () {
            Route::get('stock-reports', [StockReportController::class, 'index'])->name('stock-reports.index');
            Route::get('stock-reports/create', [StockReportController::class, 'create'])->name('stock-reports.create');
            Route::post('stock-reports', [StockReportController::class, 'store'])->name('stock-reports.store');
            Route::get('stock-reports/{stockReport}', [StockReportController::class, 'show'])->name('stock-reports.show');
            Route::delete('stock-reports/{stockReport}', [StockReportController::class, 'destroy'])->name('stock-reports.destroy');
            Route::get('stock-reports/{stockReport}/pdf', [StockReportController::class, 'pdf'])->name('stock-reports.pdf');
            Route::get('stock-reports/{stockReport}/print', [StockReportController::class, 'print'])->name('stock-reports.print');
        });

        // Reports
        Route::middleware(['tenant.active:reports', 'permission:reports'])->prefix('reports')->group(function () {
            Route::get('/sales', [ReportController::class, 'sales'])->name('reports.sales');
            Route::get('/stock', [ReportController::class, 'stock'])->name('reports.stock');
            Route::get('/expenses', [ExpenseReportController::class, 'index'])->name('reports.expenses');
            Route::post('/expenses', [ExpenseReportController::class, 'generate'])->name('reports.expenses.generate');
            Route::get('/profit', [ExpenseReportController::class, 'profitReport'])->name('reports.profit');
            Route::get('/profit/search', [ExpenseReportController::class, 'searchProfitOrders'])->name('reports.profit.search');
        });

        // Short Expiry Tracking
        Route::middleware(['tenant.active:short_expiry', 'permission:stocks'])->group(function () {
            Route::prefix('short-expiry')->name('short-expiry.')->group(function () {
                Route::get('/', [ShortExpiryController::class, 'index'])->name('index');
                Route::get('/pdf', [ShortExpiryController::class, 'pdf'])->name('pdf');
                Route::post('/{short_expiry}/dispose', [ShortExpiryController::class, 'dispose'])->name('dispose');
            });

            Route::get('/short-expiry-count', function () {
                return response()->json([
                    'count' => \App\Models\StockBatch::active()->expiringWithin(30)->count(),
                ]);
            })->name('short-expiry.count');
        });

        // Expenses
        Route::middleware(['tenant.active:expenses', 'permission:expenses'])->group(function () {
            Route::resource('expense-categories', ExpenseCategoryController::class)->except(['show']);
            Route::resource('expenses', ExpenseController::class)->except(['show']);
        });

        // Recurring Expenses
        Route::middleware(['tenant.active:recurring_expenses', 'permission:expenses'])->prefix('recurring-expenses')->group(function () {
            Route::resource('/', RecurringExpenseController::class)->except(['show'])
                ->names([
                    'index'   => 'recurring-expenses.index',
                    'create'  => 'recurring-expenses.create',
                    'store'   => 'recurring-expenses.store',
                    'edit'    => 'recurring-expenses.edit',
                    'update'  => 'recurring-expenses.update',
                    'destroy' => 'recurring-expenses.destroy',
                ])->parameters(['' => 'recurring']);
        });

        // Stock Outs
        Route::middleware(['tenant.active:stock_outs', 'permission:stocks'])->prefix('stock-outs')->name('stock_outs.')->group(function () {
            Route::get('/', [StockOutController::class, 'index'])->name('index');
            Route::get('/lookup', [StockOutController::class, 'lookupByBarcode'])->name('lookup');
            Route::get('/create', [StockOutController::class, 'create'])->name('create');
            Route::post('/', [StockOutController::class, 'store'])->name('store');
            Route::get('/{stockOut}/edit', [StockOutController::class, 'edit'])->name('edit');
            Route::put('/{stockOut}', [StockOutController::class, 'update'])->name('update');
            Route::get('/{stockOut}', [StockOutController::class, 'show'])->name('show');
            Route::delete('/{stockOut}', [StockOutController::class, 'destroy'])->name('destroy');
        });

        // Inventory Management
        Route::prefix('inventory')->group(function () {
            Route::middleware(['tenant.active:stock_adjustments', 'permission:stocks'])->group(function () {
                Route::get('/stock-adjustments', [StockAdjustmentController::class, 'index'])->name('stock_adjustments.index');
                Route::get('/stock-adjustments/create', [StockAdjustmentController::class, 'create'])->name('stock_adjustments.create');
                Route::post('/stock-adjustments', [StockAdjustmentController::class, 'store'])->name('stock_adjustments.store');
                Route::get('/stock-adjustments/{stockAdjustment}', [StockAdjustmentController::class, 'show'])->name('stock_adjustments.show');
                Route::get('/stock-adjustments/{stockAdjustment}/edit', [StockAdjustmentController::class, 'edit'])->name('stock_adjustments.edit');
                Route::put('/stock-adjustments/{stockAdjustment}', [StockAdjustmentController::class, 'update'])->name('stock_adjustments.update');
                Route::delete('/stock-adjustments/{stockAdjustment}', [StockAdjustmentController::class, 'destroy'])->name('stock_adjustments.destroy');
            });

            Route::middleware(['tenant.active:low_stock', 'permission:stocks'])->get('/low-stock', [LowStockController::class, 'index'])->name('low_stock.index');
        });

        // Trading Report
        Route::middleware(['tenant.active:trading_report', 'permission:reports'])->group(function () {
            Route::get('/trading-report', [TradingReportController::class, 'index'])->name('trading-report');
            Route::get('/trading-report/pdf', [TradingReportController::class, 'pdf'])->name('trading-report.pdf');
            Route::get('/trading-report/print', [TradingReportController::class, 'print'])->name('trading-report.print');
        });
    });
});

require __DIR__ . '/auth.php';
