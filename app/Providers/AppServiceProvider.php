<?php

namespace App\Providers;

use App\Models\Attachment;
use App\Models\CashLog;
use App\Models\Cheque;
use App\Models\Collection;
use App\Models\Contact;
use App\Models\Employee;
use App\Models\EmployeeBalanceLog;
use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\InventoryItemStore;
use App\Models\InventoryTransaction;
use App\Models\InventoryTransactionItem;
use App\Models\LoyaltyPointTransaction;
use App\Models\MpesaPayment;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseTransaction;
use App\Models\QuantityAdjustment;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\ReloadAndBillMeta;
use App\Models\SalaryAdjustment;
use App\Models\SalaryRecord;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleTemplate;
use App\Models\Setting;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use App\Observers\AuditObserver;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Opcodes\LogViewer\Facades\LogViewer;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Initialize analytics tracking
        Blade::directive('init', function () {
            return config('init');
        });

        LogViewer::auth(function ($request) {
            /** @var \App\Models\User */
            $user = Auth::user();

            return $user && $user->hasRole('super-admin');
        });

        // Register audit observers for all critical models
        try {
            if (Schema::hasTable('audit_logs')) {
                User::observe(AuditObserver::class);
                Sale::observe(AuditObserver::class);
                SaleItem::observe(AuditObserver::class);
                Purchase::observe(AuditObserver::class);
                PurchaseItem::observe(AuditObserver::class);
                PurchaseTransaction::observe(AuditObserver::class);
                Product::observe(AuditObserver::class);
                ProductBatch::observe(AuditObserver::class);
                ProductStock::observe(AuditObserver::class);
                Contact::observe(AuditObserver::class);
                Employee::observe(AuditObserver::class);
                SalaryRecord::observe(AuditObserver::class);
                EmployeeBalanceLog::observe(AuditObserver::class);
                Expense::observe(AuditObserver::class);
                CashLog::observe(AuditObserver::class);
                Transaction::observe(AuditObserver::class);
                Cheque::observe(AuditObserver::class);
                Quotation::observe(AuditObserver::class);
                QuotationItem::observe(AuditObserver::class);
                InventoryItem::observe(AuditObserver::class);
                InventoryTransaction::observe(AuditObserver::class);
                InventoryTransactionItem::observe(AuditObserver::class);
                InventoryItemStore::observe(AuditObserver::class);
                Store::observe(AuditObserver::class);
                MpesaPayment::observe(AuditObserver::class);
                Collection::observe(AuditObserver::class);
                LoyaltyPointTransaction::observe(AuditObserver::class);
                QuantityAdjustment::observe(AuditObserver::class);
                ReloadAndBillMeta::observe(AuditObserver::class);
                SalaryAdjustment::observe(AuditObserver::class);
                SaleTemplate::observe(AuditObserver::class);
                Attachment::observe(AuditObserver::class);
            }
        } catch (\Throwable $e) {
            // Skip observer registration if database is not available (e.g., during testing/migrations)
        }

        // Load mail settings from database (if table exists)
        // Skip during console commands and if table doesn't exist yet
        try {
            if (! App::runningInConsole() && Schema::hasTable('settings')) {
                $mailSetting = Setting::where('meta_key', 'mail_settings')->first();

                if ($mailSetting) {
                    $mailSettings = json_decode($mailSetting->meta_value);
                    Config::set(['mail.driver' => 'smtp']);
                    Config::set(['mail.host' => $mailSettings->mail_host]);
                    Config::set(['mail.port' => $mailSettings->mail_port]);
                    Config::set(['mail.username' => $mailSettings->mail_username]);
                    Config::set(['mail.password' => $mailSettings->mail_password]);
                    Config::set(['mail.encryption' => $mailSettings->mail_encryption]);
                    Config::set(['mail.from.address' => $mailSettings->mail_from_address]);
                    Config::set(['mail.from.name' => $mailSettings->mail_from_name]);
                }
            }
        } catch (\Exception $e) {
            // Silently fail if settings table doesn't exist (e.g., during fresh installation)
            \Illuminate\Support\Facades\Log::debug('Settings table not available: '.$e->getMessage());
        }
    }
}
