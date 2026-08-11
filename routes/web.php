<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\ChargeController;
use App\Http\Controllers\ChequeController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeBalanceController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PermissionRequestController;
use App\Http\Controllers\POSController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductImportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\QuantityController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ReloadController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalaryRecordController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleTemplateController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\SupervisorController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TwoFactorAuthenticationController;
use App\Http\Controllers\TwoFactorChallengeController;
use App\Http\Controllers\UpgradeController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Installer routes (must be before auth routes)
require __DIR__.'/installer.php';

// Health check endpoint for Render
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toIso8601String(),
        'service' => 'StockFlowPOS',
    ]);
});

Route::get('/', function () {
    return redirect('login');
})->middleware('check.installed');

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::get('/editor', function () {
        return Inertia::render('BlockEditor/Editor');
    })->middleware('permission:settings');

    Route::get('/receipt/{id}', [SaleController::class, 'receipt'])->name('sales.receipt');
    Route::get('/api/receipt-text-raw/{id}', [SaleController::class, 'apiReceipt']);
    Route::get('/api/sales/{sale}/receipt', [SaleController::class, 'getReceipt'])->name('sales.receipt.api');

    Route::middleware('permission:sales')->group(function () {
        Route::get('/pending-sales-receipt/{contact_id}', [SaleController::class, 'pendingSalesReceipt']);
        Route::get('/api/sales/{sale}/status', [SaleController::class, 'getStatus'])->name('sales.status');
        Route::post('/api/sales/exclude', [SaleController::class, 'getSalesExcluding'])->name('sales.exclude');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile', [ProfileController::class, 'update']);
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard')->name('dashboard');
    Route::post('/dashboard/summary', [DashboardController::class, 'getDashboardSummary'])->middleware('permission:dashboard')->name('dashboard.summary');
    Route::post('/dashboard/sold-items-summary', [DashboardController::class, 'getSoldItemsSummary'])->middleware('permission:dashboard');
    Route::get('/dashboard/widgets', function () {
        return Inertia::render('Dashboard/DashboardWidgetManager');
    })->middleware('permission:dashboard')->name('dashboard.widgets');

    Route::middleware('superadmin')->group(function () {
        Route::get('/audit-log', [AuditController::class, 'index'])->name('audit.index');
        Route::get('/audit-log/export', [AuditController::class, 'export'])->name('audit.export');
    });

    Route::middleware('permission:stores')->group(function () {
        Route::get('/stores', [StoreController::class, 'index'])->name('store');
        Route::post('/store', [StoreController::class, 'store']);
        Route::post('/store/{id}', [StoreController::class, 'update']);
        Route::post('/store/{id}/delete', [StoreController::class, 'destroy'])->name('store.destroy');
        Route::post('/change-store', [StoreController::class, 'changeSelectedStore'])->name('change.store');
    });

    Route::middleware('permission:collections')->group(function () {
        Route::get('/collections', [CollectionController::class, 'index'])->name('collection');
        Route::post('/collection', [CollectionController::class, 'store']);
        Route::post('/collection/{id}', [CollectionController::class, 'update']);
        Route::delete('/collections/{id}', [CollectionController::class, 'destroy']);
        Route::post('/collections/quick-create', [CollectionController::class, 'quickCreate'])->name('collections.quick-create');
    });

    Route::middleware('permission:products')->group(function () {
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::get('/products/{id}/edit', [ProductController::class, 'find'])->name('products.find');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::post('/products/quick-create', [ProductController::class, 'quickCreateByBarcode'])->name('products.quick-create');
        Route::get('/products/import/template', [ProductImportController::class, 'template'])->name('products.import.template');
        Route::get('/products/export', [ProductImportController::class, 'export'])->middleware('throttle:10,1')->name('products.export');
        Route::post('/products/import', [ProductImportController::class, 'import'])->middleware('throttle:10,1')->name('products.import');
        Route::post('/products/bulk-update', [ProductController::class, 'bulkUpdate'])->name('products.bulk-update');
        Route::get('/products/bulk-editor', function () {
            $products = \App\Models\Product::with(['batches', 'collections'])->paginate(100);
            $collections = \App\Models\Collection::select('id', 'name')->get();
            return Inertia::render('Products/BulkProductEditor', [
                'products' => $products,
                'collections' => $collections,
            ]);
        })->name('products.bulk-editor');
        Route::post('/products/{id}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{id}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::get('/products/search', [ProductController::class, 'searchProduct'])->name('products.search');
        Route::post('/storebatch', [ProductController::class, 'storeNewBatch'])->name('products.newbatch');
        Route::post('/checkBatch', [ProductController::class, 'checkBatch'])->name('products.checkbatch');
        Route::post('/productbatch/{id}', [ProductController::class, 'updateBatch'])->name('products.updatebatch');
        Route::post('/productbatch/{batch_id}/toggle-featured', [ProductController::class, 'toggleFeatured'])->name('products.toggle-featured');
        Route::delete('/productbatch/{batch_id}', [ProductController::class, 'deleteBatch'])->name('products.delete-batch');
        Route::get('/getproducts/{store_id}', [ProductController::class, 'getProductsResponse'])->name('products.getproducts');
        Route::get('/product/{batch_id}/barcode', [ProductController::class, 'getBarcode'])->name('products.barcode');
        Route::get('/product/{batch_id}/barcode-v2', [ProductController::class, 'barcodeV2'])->name('products.barcode-v2');
        Route::get('/api/products/{product_id}/batches', [ProductController::class, 'getBatches'])->name('products.getBatches');
    });

    Route::middleware('permission:pos')->group(function () {
        Route::get('/pos', [POSController::class, 'index'])->name('pos.index');
        Route::get('/pos/{sale_id}/return', [POSController::class, 'returnIndex'])->name('pos.return');
        Route::post('/pos/checkout', [POSController::class, 'checkout'])->name('pos.checkout');
        Route::get('/pos/customer-display', [POSController::class, 'customerDisplay']);
        Route::post('/pos/filter', [POSController::class, 'getProductsByFilter']);
        Route::post('/pos/quick-create-product', [ProductController::class, 'quickCreateByBarcode'])->name('pos.quick-create-product');
        Route::get('/pos/{id}/edit', [POSController::class, 'editSale'])->name('pos.edit');
    });

    Route::middleware('permission:customers')->group(function () {
        Route::get('/customers', [ContactController::class, 'index'])->defaults('type', 'customer')->name('customers.index');
        Route::get('/vendors', [ContactController::class, 'index'])->defaults('type', 'vendor')->name('vendors.index');
        Route::post('/contact', [ContactController::class, 'store'])->name('contacts.store');
        Route::post('/contact/{id}', [ContactController::class, 'update'])->name('contacts.update');
        Route::get('/contact/{id}/loyalty-points', [ContactController::class, 'loyaltyPoints'])->name('contacts.loyalty.points');
        Route::post('/contact/{id}/loyalty-points', [ContactController::class, 'addLoyaltyPoints'])->name('contacts.loyalty.add');
    });

    Route::middleware('permission:sales')->group(function () {
        Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('/sold-items', [SaleController::class, 'solditems'])->name('sales.items');
        Route::get('/sold-items-summary', [SaleController::class, 'soldItemSummary'])->name('sales.items.summary');
        Route::delete('/sales/{id}', [SaleController::class, 'destroy'])->name('sales.destroy');
        Route::get('/sale-notification/{id}', [SaleController::class, 'sendNotification']);
    });

    Route::middleware('permission:purchases')->group(function () {
        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchase/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchase/store', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/purchases/return', [\App\Http\Controllers\PurchaseReturnController::class, 'index'])->name('purchases.return');
        Route::post('/purchases/return', [\App\Http\Controllers\PurchaseReturnController::class, 'store'])->name('purchases.return.store');
    });

    Route::middleware('permission:inventory')->group(function () {
        Route::post('/quantity/store', [QuantityController::class, 'store'])->name('quantity.store');
        Route::get('/quantity/{stock_id}/log', [QuantityController::class, 'getAdjustmentsLog']);
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('/inventory-items', [InventoryController::class, 'store'])->name('inventory.store');
        Route::post('/inventory-items/{id}', [InventoryController::class, 'update'])->name('inventory.update');
        Route::delete('/inventory-items/{id}', [InventoryController::class, 'destroy'])->name('inventory.destroy');
        Route::post('/inventory-single-transaction', [InventoryController::class, 'inventorySingleTransactionStore']);
        Route::get('/inventory-purchase', [InventoryController::class, 'inventoryPurchase']);
        Route::post('/inventory-purchase', [InventoryController::class, 'inventoryPurchaseStore']);
        Route::get('/inventory-logs', [InventoryController::class, 'inventoryLogs']);
        Route::post('/inventory-transfer', [InventoryController::class, 'inventoryTransfer'])->name('inventory.transfer');
        Route::get('/inventory-transfer', [InventoryController::class, 'inventoryTransferPage'])->name('inventory.transfer.page');
    });

    Route::middleware('permission:payments')->group(function () {
        Route::post('/customer-transaction', [TransactionController::class, 'storeCustomerTransaction']);
        Route::post('/vendor-transaction', [TransactionController::class, 'storeVendorTransaction']);
        Route::get('/payments/{type}', [TransactionController::class, 'viewPayments']);
        Route::post('/getpayments/{type}', [TransactionController::class, 'findPayments']);
        Route::post('/delete-payment/{type}', [TransactionController::class, 'deletePayment']);
    });

    Route::middleware('permission:reports')->group(function () {
        Route::get('reports/dailycash', [ReportController::class, 'getDailyCashReport'])->name('reports.dailycash');
        Route::post('reports/dailycash', [ReportController::class, 'storeDailyCashReport'])->name('reports.store.dailycash');
        Route::get('reports/sales', [ReportController::class, 'getSalesReport'])->name('reports.sales');
        Route::get('reports/{customer}/customer-pending', [ReportController::class, 'getCustomerPendingReport']);
        Route::get('reports/{vendor}/vendor-pending', [ReportController::class, 'getVendorPendingReport']);
        Route::get('reports/{id}/customer', [ReportController::class, 'getCustomerReport'])->name('reports.customer');
        Route::get('reports/{id}/vendor', [ReportController::class, 'getVendorReport'])->name('reports.vendor');
        Route::get('reports/summary-report', [ReportController::class, 'getSummaryReport'])->name('reports.summary');
        Route::get('reports/profit-loss', [ReportController::class, 'getProfitLossReport'])->name('reports.profit-loss');
        Route::get('reports/inventory-analytics', [ReportController::class, 'getInventoryAnalytics'])->name('reports.inventory-analytics');
        Route::get('reports/product-velocity', [ReportController::class, 'getProductVelocityReport'])->name('reports.product-velocity');
        Route::get('reports/branch-performance', [ReportController::class, 'getBranchPerformanceReport'])->name('reports.branch-performance');
        Route::get('reports/cashier-performance', [ReportController::class, 'getCashierPerformanceReport'])->name('reports.cashier-performance');
        Route::get('reports/purchase-analytics', [ReportController::class, 'getPurchaseAnalytics'])->name('reports.purchase-analytics');
        Route::get('reports/expense-analytics', [ReportController::class, 'getExpenseAnalytics'])->name('reports.expense-analytics');
        Route::get('reports/saved', [ReportController::class, 'getSavedReports'])->name('reports.saved');
        Route::get('reports/scheduled', function () {
            return Inertia::render('Reports/ScheduledReports');
        })->name('reports.scheduled');
        Route::get('reports/templates', function () {
            $reports = \App\Models\Setting::where('meta_key', 'like', 'report_%')->get()->map(function ($setting) {
                $data = json_decode($setting->meta_value, true);
                return [
                    'id' => $data['id'] ?? str_replace('report_', '', $setting->meta_key),
                    'name' => $data['name'] ?? $setting->meta_key,
                    'type' => $data['type'] ?? 'custom',
                    'created_at' => $data['created_at'] ?? $setting->updated_at,
                    'meta_key' => $setting->meta_key,
                ];
            })->values();
            return Inertia::render('Reports/ReportBuilderList', ['reports' => $reports]);
        })->name('reports.templates');
        Route::delete('reports/saved/{id}', [ReportController::class, 'deleteSavedReport'])->name('reports.saved.delete');
        Route::get('reports/saved/{id}/run', [ReportController::class, 'runSavedReport'])->name('reports.saved.run');
        Route::get('reports/export', [ReportController::class, 'exportReport'])->name('reports.export');
        Route::get('reports/builder', function () {
            return Inertia::render('Reports/ReportBuilder');
        })->name('reports.builder');
        Route::get('reports/builder/preview', [ReportController::class, 'builderPreview'])->name('reports.builder.preview');
        Route::post('reports/builder', [ReportController::class, 'builderStore'])->name('reports.builder.store');
        Route::post('/getorderdetails/{type}', [ReportController::class, 'viewOrderDetails']);
    });

    Route::get('/reloads', [ReloadController::class, 'index'])->middleware('permission:reloads');
    Route::post('/reloads/{id}/update', [ReloadController::class, 'update'])->middleware('permission:reloads');

    Route::middleware('superadmin')->group(function () {
        Route::get('/link-storage', function () {
            Artisan::call('storage:link');

            return 'Linked with storage';
        });

        Route::get('/maintenance', [UpgradeController::class, 'showMaintenance'])->name('maintenance.index');
        Route::post('/upload-v2', [UpgradeController::class, 'handleUploadV2'])->name('maintenance.upload');
        Route::get('/update', [UpgradeController::class, 'showUploadForm'])->name('upload.form');
        Route::post('/upload', [UpgradeController::class, 'handleUpload'])->name('upload.handle');

        Route::get('/api/maintenance/database/tables', [UpgradeController::class, 'getDatabaseTables']);
        Route::get('/api/maintenance/database/migrations', [UpgradeController::class, 'getMigrationStatus']);
        Route::post('/api/maintenance/database/migrate', [UpgradeController::class, 'runMigrations']);
        Route::post('/api/maintenance/database/seed', [UpgradeController::class, 'runSeeders']);
        Route::get('/api/maintenance/database/backup', [UpgradeController::class, 'backupDatabase']);
    });

    Route::middleware('permission:media')->group(function () {
        Route::get('/media', [MediaController::class, 'index']);
        Route::get('/migrate-images', [MediaController::class, 'migrateImages']);
        Route::post('/optimize-image', [MediaController::class, 'optimizeImages']);
    });

    Route::middleware('permission:cheques')->group(function () {
        Route::get('/cheques', [ChequeController::class, 'index'])->name('cheques.index');
        Route::post('/cheques/store', [ChequeController::class, 'store'])->name('cheques.store');
        Route::post('/cheques/{cheque}/update', [ChequeController::class, 'update'])->name('cheques.update');
        Route::post('/cheques/{cheque}/destroy', [ChequeController::class, 'destroy'])->name('cheques.destroy');
    });

    Route::middleware('permission:quotations')->group(function () {
        Route::post('/quotations', [QuotationController::class, 'store'])->name('quotations.store');
        Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');
        Route::post('/quotations/{quotation}', [QuotationController::class, 'destroy'])->name('quotations.destroy');
        Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])->name('quotations.show');
    });

    Route::middleware('permission:sale-templates')->group(function () {
        Route::resource('sale-templates', SaleTemplateController::class);
    });

    Route::get('/clear-cache', function () {
        Artisan::call('cache:clear');
        Artisan::call('config:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');
        Artisan::call('event:clear');
        Artisan::call('optimize:clear');

        return response()->view('clear-cache', [], 200);
    })->middleware('superadmin');

    Route::get('/check-update', function () {
        return 'Update';
    });

    Route::middleware('superadmin')->group(function () {
        Route::get('/api/backups', [BackupController::class, 'listBackups'])->name('backups.list');
        Route::get('/api/backups/now', [BackupController::class, 'backupNow'])->name('backups.now');
        Route::get('/api/backups/check-schedule', [BackupController::class, 'checkBackupSchedule'])->name('backups.check-schedule');
        Route::post('/api/backups/schedule', [BackupController::class, 'updateBackupSchedule'])->name('backups.update-schedule');
        Route::delete('/api/backups/{file}', [BackupController::class, 'deleteBackup'])

            ->name('backups.delete');
        Route::get('/download-backup/{file}', [BackupController::class, 'download'])->name('backups.download');
        Route::get('/backup-now', [BackupController::class, 'downloadBackupZip'])->name('backups.download-now');
    });

    Route::post('/test-mail', function (Request $request) {
        Mail::raw('Test email', function ($message) use ($request) {
            $message->to($request->input('test_mail'))->subject('Mail received');
        });

        return 'Mail sent';
    })->middleware('superadmin');

    Route::middleware('permission:settings')->group(function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings-update', [SettingController::class, 'update'])->name('settings.update');
        Route::get('/settings/quote-template', [SettingController::class, 'quoteTemplate']);
        Route::get('/settings/receipt-template', [SettingController::class, 'receiptTemplate']);
        Route::get('/settings/barcode-template', [SettingController::class, 'barcodeTemplate']);
        Route::post('/settings/save-template', [SettingController::class, 'updateTemplate']);
        Route::get('/settings/custom-css', [SettingController::class, 'customCSS']);
        Route::post('/settings/custom-css', [SettingController::class, 'updateCustomCSS']);
        Route::post('/settings/module/{action}', [SettingController::class, 'updateModule']);
        Route::post('/settings/get-template', [SettingController::class, 'getTemplate'])->name('settings.gettemplate');

        Route::get('/settings/email-templates', function () {
            return Inertia::render('Settings/EmailTemplateDesigner');
        })->name('settings.email-templates');

        Route::get('/settings/sms-templates', function () {
            return Inertia::render('Settings/SmsTemplateDesigner');
        })->name('settings.sms-templates');

        Route::get('/settings/workflow-automation', function () {
            return Inertia::render('Settings/WorkflowAutomation');
        })->name('settings.workflow-automation');

        Route::get('/api/barcode-template', [SettingController::class, 'getBarcodeTemplate'])->name('barcode.template.get');
        Route::post('/api/barcode-template', [SettingController::class, 'saveBarcodeTemplate'])->name('barcode.template.save');
        Route::post('/api/barcode-template/preview', [SettingController::class, 'renderBarcodeTemplatePreview'])->name('barcode.template.preview');
    });

    Route::middleware('permission:charges')->group(function () {
        Route::get('/charges', [ChargeController::class, 'index'])->name('charges.index');
        Route::post('/charges', [ChargeController::class, 'store'])->name('charges.store');
        Route::put('/charges/{charge}', [ChargeController::class, 'update'])->name('charges.update');
        Route::delete('/charges/{charge}', [ChargeController::class, 'destroy'])->name('charges.destroy');
    });

    Route::get('/charges/active', [ChargeController::class, 'getActive'])->name('charges.active');
    Route::get('/charges/default', [ChargeController::class, 'getDefault'])->name('charges.default');

    Route::middleware('permission:expenses')->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expense', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::post('/expense/{id}/delete', [ExpenseController::class, 'delete'])->name('expenses.delete');
    });

    Route::middleware('permission:employees')->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::post('/employee', [EmployeeController::class, 'store'])->name('employees.store');
        Route::post('/employee/{id}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::post('/employee/{id}/delete', [EmployeeController::class, 'delete'])->name('employees.delete');

        Route::get('/payroll', [SalaryRecordController::class, 'index']);
        Route::post('/salary-records', [SalaryRecordController::class, 'store']);
        Route::post('/salary/{id}/delete', [SalaryRecordController::class, 'delete']);

        Route::get('/salary-records/{id}/adjustments', [SalaryRecordController::class, 'adjustments'])->name('salary.adjustments');
        Route::post('/salary-records/{id}/adjustments', [SalaryRecordController::class, 'storeAdjustment'])->name('salary.adjustments.store');
        Route::put('/salary-adjustments/{id}', [SalaryRecordController::class, 'updateAdjustment'])->name('salary.adjustments.update');
        Route::delete('/salary-adjustments/{id}', [SalaryRecordController::class, 'destroyAdjustment'])->name('salary.adjustments.destroy');

        Route::post('/employee-balance', [EmployeeBalanceController::class, 'store']);
        Route::get('/employee-balance-log', [EmployeeBalanceController::class, 'balanceLog']);
    });

    Route::middleware('permission:users')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/user', [UserController::class, 'store'])->name('user.store');
        Route::get('/user/role', [UserController::class, 'userRole'])->middleware('superadmin')->name('user.role');
        Route::post('/user/role', [UserController::class, 'storeRole'])->middleware('superadmin')->name('user.storeRole');
        Route::post('/user/{roleId}/role', [UserController::class, 'updateRole'])->middleware('superadmin')->name('user.updateRole');
        Route::post('/user/{id}', [UserController::class, 'update'])->name('user.update');
        Route::post('/users/{id}/deactivate', [UserController::class, 'userDeactivate'])->name('user.deactivate');
        Route::get('/user/permission-builder', function () {
            return Inertia::render('User/VisualPermissionBuilder');
        })->name('user.permission-builder');
    });

    Route::middleware(['auth', 'active.user'])->group(function () {
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/api/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');

        Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
        Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:10,1')->name('two-factor.challenge.store');

        Route::post('/user/two-factor/enable', [TwoFactorAuthenticationController::class, 'enable'])->middleware('throttle:5,1')->name('user.two-factor.enable');
        Route::post('/user/two-factor/confirm', [TwoFactorAuthenticationController::class, 'confirm'])->middleware('throttle:5,1')->name('user.two-factor.confirm');
        Route::post('/user/two-factor/disable', [TwoFactorAuthenticationController::class, 'disable'])->middleware('throttle:5,1')->name('user.two-factor.disable');

        Route::middleware('permission:users')->group(function () {
            Route::get('/permission-requests', [PermissionRequestController::class, 'index'])->name('permission-requests.index');
            Route::post('/permission-requests/{permissionRequest}/approve', [PermissionRequestController::class, 'approve'])->name('permission-requests.approve');
            Route::post('/permission-requests/{permissionRequest}/reject', [PermissionRequestController::class, 'reject'])->name('permission-requests.reject');
            Route::post('/permission-requests/{permissionRequest}/revoke', [PermissionRequestController::class, 'revoke'])->name('permission-requests.revoke');
            Route::post('/profile/supervisor-settings', [ProfileController::class, 'updateSupervisorSettings'])->name('profile.supervisor-settings');
        });

        Route::post('/profile/revoke-sessions', [ProfileController::class, 'revokeSessions'])->name('profile.revoke-sessions');

        Route::post('/permission-requests', [PermissionRequestController::class, 'store'])->name('permission-requests.store');
        Route::get('/api/permission-requests/check', [PermissionRequestController::class, 'check'])->name('permission-requests.check');

        Route::post('/api/supervisor/authorize', [SupervisorController::class, 'authorize'])->middleware('throttle:5,1')->name('supervisor.authorize');

        Route::get('/exit', function () {
            return Inertia::render('Exit');
        })->name('exit');

        Route::post('/exit/backup-and-close', [BackupController::class, 'backupAndClose'])->name('exit.backup');
    });
});

require __DIR__.'/auth.php';
