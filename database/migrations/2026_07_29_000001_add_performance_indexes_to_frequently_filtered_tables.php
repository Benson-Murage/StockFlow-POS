<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (! Schema::hasColumn('sales', 'store_id')) {
                return;
            }

            if (! $this->hasIndex('sales', 'sales_store_id_sale_date_index')) {
                $table->index(['store_id', 'sale_date'], 'sales_store_id_sale_date_index');
            }

            if (! $this->hasIndex('sales', 'sales_contact_id_index')) {
                $table->index('contact_id', 'sales_contact_id_index');
            }

            if (! $this->hasIndex('sales', 'sales_created_at_index')) {
                $table->index('created_at', 'sales_created_at_index');
            }

            if (! $this->hasIndex('sales', 'sales_status_payment_status_index')) {
                $table->index(['status', 'payment_status'], 'sales_status_payment_status_index');
            }
        });

        Schema::table('sale_items', function (Blueprint $table) {
            if (! $this->hasIndex('sale_items', 'sale_items_sale_id_index')) {
                $table->index('sale_id', 'sale_items_sale_id_index');
            }

            if (! $this->hasIndex('sale_items', 'sale_items_product_id_index')) {
                $table->index('product_id', 'sale_items_product_id_index');
            }

            if (! $this->hasIndex('sale_items', 'sale_items_batch_id_index')) {
                $table->index('batch_id', 'sale_items_batch_id_index');
            }
        });

        Schema::table('product_stocks', function (Blueprint $table) {
            if (! $this->hasIndex('product_stocks', 'product_stocks_store_id_batch_id_index')) {
                $table->index(['store_id', 'batch_id'], 'product_stocks_store_id_batch_id_index');
            }

            if (! $this->hasIndex('product_stocks', 'product_stocks_product_id_index')) {
                $table->index('product_id', 'product_stocks_product_id_index');
            }
        });

        Schema::table('purchases', function (Blueprint $table) {
            if (! Schema::hasColumn('purchases', 'contact_id')) {
                return;
            }

            if (! $this->hasIndex('purchases', 'purchases_contact_id_index')) {
                $table->index('contact_id', 'purchases_contact_id_index');
            }

            if (! $this->hasIndex('purchases', 'purchases_store_id_index')) {
                $table->index('store_id', 'purchases_store_id_index');
            }

            if (! $this->hasIndex('purchases', 'purchases_purchase_date_index')) {
                $table->index('purchase_date', 'purchases_purchase_date_index');
            }
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            if (! $this->hasIndex('purchase_items', 'purchase_items_purchase_id_index')) {
                $table->index('purchase_id', 'purchase_items_purchase_id_index');
            }

            if (! $this->hasIndex('purchase_items', 'purchase_items_product_id_index')) {
                $table->index('product_id', 'purchase_items_product_id_index');
            }
        });

        Schema::table('expenses', function (Blueprint $table) {
            if (! Schema::hasColumn('expenses', 'store_id')) {
                return;
            }

            if (! $this->hasIndex('expenses', 'expenses_store_id_index')) {
                $table->index('store_id', 'expenses_store_id_index');
            }

            if (! $this->hasIndex('expenses', 'expenses_expense_date_index')) {
                $table->index('expense_date', 'expenses_expense_date_index');
            }
        });

        Schema::table('salary_records', function (Blueprint $table) {
            if (! $this->hasIndex('salary_records', 'salary_records_employee_id_index')) {
                $table->index('employee_id', 'salary_records_employee_id_index');
            }

            if (! $this->hasIndex('salary_records', 'salary_records_store_id_index')) {
                $table->index('store_id', 'salary_records_store_id_index');
            }

            if (! $this->hasIndex('salary_records', 'salary_records_salary_date_index')) {
                $table->index('salary_date', 'salary_records_salary_date_index');
            }
        });

        Schema::table('transactions', function (Blueprint $table) {
            if (! $this->hasIndex('transactions', 'transactions_sales_id_index')) {
                $table->index('sales_id', 'transactions_sales_id_index');
            }

            if (! $this->hasIndex('transactions', 'transactions_contact_id_index')) {
                $table->index('contact_id', 'transactions_contact_id_index');
            }

            if (! $this->hasIndex('transactions', 'transactions_store_id_index')) {
                $table->index('store_id', 'transactions_store_id_index');
            }
        });

        Schema::table('cash_logs', function (Blueprint $table) {
            if (! $this->hasIndex('cash_logs', 'cash_logs_contact_id_index')) {
                $table->index('contact_id', 'cash_logs_contact_id_index');
            }

            if (! $this->hasIndex('cash_logs', 'cash_logs_store_id_index')) {
                $table->index('store_id', 'cash_logs_store_id_index');
            }

            if (! $this->hasIndex('cash_logs', 'cash_logs_transaction_date_index')) {
                $table->index('transaction_date', 'cash_logs_transaction_date_index');
            }
        });

        Schema::table('inventory_transactions', function (Blueprint $table) {
            if (! $this->hasIndex('inventory_transactions', 'inventory_transactions_store_id_transaction_date_index')) {
                $table->index(['store_id', 'transaction_date'], 'inventory_transactions_store_id_transaction_date_index');
            }
        });

        Schema::table('inventory_transaction_items', function (Blueprint $table) {
            if (! $this->hasIndex('inventory_transaction_items', 'inventory_transaction_items_transaction_id_index')) {
                $table->index('inventory_transaction_id', 'inventory_transaction_items_transaction_id_index');
            }

            if (! $this->hasIndex('inventory_transaction_items', 'inventory_transaction_items_item_id_index')) {
                $table->index('inventory_item_id', 'inventory_transaction_items_item_id_index');
            }
        });

        Schema::table('product_batches', function (Blueprint $table) {
            if (! $this->hasIndex('product_batches', 'product_batches_product_id_index')) {
                $table->index('product_id', 'product_batches_product_id_index');
            }
        });

        Schema::table('mpesa_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('mpesa_payments', 'sale_id')) {
                return;
            }

            if (! $this->hasIndex('mpesa_payments', 'mpesa_payments_sale_id_status_index')) {
                $table->index(['sale_id', 'status'], 'mpesa_payments_sale_id_status_index');
            }
        });

        Schema::table('purchase_transactions', function (Blueprint $table) {
            if (! $this->hasIndex('purchase_transactions', 'purchase_transactions_purchase_id_index')) {
                $table->index('purchase_id', 'purchase_transactions_purchase_id_index');
            }

            if (! $this->hasIndex('purchase_transactions', 'purchase_transactions_contact_id_index')) {
                $table->index('contact_id', 'purchase_transactions_contact_id_index');
            }
        });

        Schema::table('inventory_item_stores', function (Blueprint $table) {
            if (! $this->hasIndex('inventory_item_stores', 'inventory_item_stores_item_store_index')) {
                $table->index(['inventory_item_id', 'store_id'], 'inventory_item_stores_item_store_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $this->dropIndexByName('sales', 'sales_store_id_sale_date_index');
            $this->dropIndexByName('sales', 'sales_contact_id_index');
            $this->dropIndexByName('sales', 'sales_created_at_index');
            $this->dropIndexByName('sales', 'sales_status_payment_status_index');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $this->dropIndexByName('sale_items', 'sale_items_sale_id_index');
            $this->dropIndexByName('sale_items', 'sale_items_product_id_index');
            $this->dropIndexByName('sale_items', 'sale_items_batch_id_index');
        });

        Schema::table('product_stocks', function (Blueprint $table) {
            $this->dropIndexByName('product_stocks', 'product_stocks_store_id_batch_id_index');
            $this->dropIndexByName('product_stocks', 'product_stocks_product_id_index');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $this->dropIndexByName('purchases', 'purchases_contact_id_index');
            $this->dropIndexByName('purchases', 'purchases_store_id_index');
            $this->dropIndexByName('purchases', 'purchases_purchase_date_index');
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $this->dropIndexByName('purchase_items', 'purchase_items_purchase_id_index');
            $this->dropIndexByName('purchase_items', 'purchase_items_product_id_index');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $this->dropIndexByName('expenses', 'expenses_store_id_index');
            $this->dropIndexByName('expenses', 'expenses_expense_date_index');
        });

        Schema::table('salary_records', function (Blueprint $table) {
            $this->dropIndexByName('salary_records', 'salary_records_employee_id_index');
            $this->dropIndexByName('salary_records', 'salary_records_store_id_index');
            $this->dropIndexByName('salary_records', 'salary_records_salary_date_index');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $this->dropIndexByName('transactions', 'transactions_sales_id_index');
            $this->dropIndexByName('transactions', 'transactions_contact_id_index');
            $this->dropIndexByName('transactions', 'transactions_store_id_index');
        });

        Schema::table('cash_logs', function (Blueprint $table) {
            $this->dropIndexByName('cash_logs', 'cash_logs_contact_id_index');
            $this->dropIndexByName('cash_logs', 'cash_logs_store_id_index');
            $this->dropIndexByName('cash_logs', 'cash_logs_transaction_date_index');
        });

        Schema::table('inventory_transactions', function (Blueprint $table) {
            $this->dropIndexByName('inventory_transactions', 'inventory_transactions_store_id_transaction_date_index');
        });

        Schema::table('inventory_transaction_items', function (Blueprint $table) {
            $this->dropIndexByName('inventory_transaction_items', 'inventory_transaction_items_transaction_id_index');
            $this->dropIndexByName('inventory_transaction_items', 'inventory_transaction_items_item_id_index');
        });

        Schema::table('product_batches', function (Blueprint $table) {
            $this->dropIndexByName('product_batches', 'product_batches_product_id_index');
        });

        Schema::table('mpesa_payments', function (Blueprint $table) {
            $this->dropIndexByName('mpesa_payments', 'mpesa_payments_sale_id_status_index');
        });

        Schema::table('purchase_transactions', function (Blueprint $table) {
            $this->dropIndexByName('purchase_transactions', 'purchase_transactions_purchase_id_index');
            $this->dropIndexByName('purchase_transactions', 'purchase_transactions_contact_id_index');
        });

        Schema::table('inventory_item_stores', function (Blueprint $table) {
            $this->dropIndexByName('inventory_item_stores', 'inventory_item_stores_item_store_index');
        });
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            $rows = $connection->select("PRAGMA index_list(".($connection->getTablePrefix().$table).")");

            return collect($rows)->contains('name', $indexName);
        }

        if ($driver === 'mysql') {
            $rows = $connection->select(
                "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?",
                [$table, $indexName]
            );

            return ! empty($rows);
        }

        if ($driver === 'pgsql') {
            $rows = $connection->select(
                "SELECT indexname FROM pg_indexes WHERE tablename = ? AND indexname = ?",
                [$table, $indexName]
            );

            return ! empty($rows);
        }

        return false;
    }

    private function dropIndexByName(string $table, string $indexName): void
    {
        if ($this->hasIndex($table, $indexName)) {
            Schema::table($table, function (Blueprint $table) use ($indexName) {
                $table->dropIndex($indexName);
            });
        }
    }
};
