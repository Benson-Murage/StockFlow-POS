<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class FixDatabaseIntegrityAndConstraints extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (Schema::hasColumn('sales', 'invoice_number')) {
                $indexName = 'sales_invoice_number_unique';
                $connection = Schema::getConnection();
                $driver = $connection->getDriverName();
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sales' AND INDEX_NAME = ?",
                        [$indexName]
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA index_list(sales)");
                    $exists = collect($rows)->contains('name', $indexName);
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'sales' AND indexname = ?", [$indexName]);
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $connection->table('sales')->whereNull('invoice_number')->update(['invoice_number' => 'PENDING-'.time().'-'.uniqid()]);
                    $table->unique('invoice_number', $indexName);
                }
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'sku')) {
                $indexName = 'products_sku_unique';
                $connection = Schema::getConnection();
                $driver = $connection->getDriverName();
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND INDEX_NAME = ?",
                        [$indexName]
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA index_list(products)");
                    $exists = collect($rows)->contains('name', $indexName);
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'products' AND indexname = ?", [$indexName]);
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $connection->table('products')->whereNull('sku')->update(['sku' => 'SKU-'.time().'-'.uniqid()]);
                    $table->unique('sku', $indexName);
                }
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'barcode')) {
                $indexName = 'products_barcode_unique';
                $connection = Schema::getConnection();
                $driver = $connection->getDriverName();
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND INDEX_NAME = ?",
                        [$indexName]
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA index_list(products)");
                    $exists = collect($rows)->contains('name', $indexName);
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'products' AND indexname = ?", [$indexName]);
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $connection->table('products')->whereNull('barcode')->update(['barcode' => 'BAR-'.time().'-'.uniqid()]);
                    $table->unique('barcode', $indexName);
                }
            }
        });

        Schema::table('reload_and_bill_metas', function (Blueprint $table) {
            if (Schema::hasTable('sale_items')) {
                $connection = Schema::getConnection();
                $driver = $connection->getDriverName();
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reload_and_bill_metas' AND COLUMN_NAME = 'sale_item_id' AND REFERENCED_TABLE_NAME IS NOT NULL"
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA foreign_key_list(reload_and_bill_metas)");
                    $exists = collect($rows)->contains('from', 'sale_item_id');
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT conname FROM pg_constraint WHERE conrelid = 'reload_and_bill_metas'::regclass AND confrelid = 'sale_items'::regclass");
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $table->foreign('sale_item_id')->references('id')->on('sale_items')->onDelete('cascade');
                }
            }
        });

        Schema::table('quantity_adjustments', function (Blueprint $table) {
            if (Schema::hasTable('product_batches')) {
                $connection = Schema::getConnection();
                $driver = $connection->getDriverName();
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quantity_adjustments' AND COLUMN_NAME = 'batch_id' AND REFERENCED_TABLE_NAME IS NOT NULL"
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA foreign_key_list(quantity_adjustments)");
                    $exists = collect($rows)->contains('from', 'batch_id');
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT conname FROM pg_constraint WHERE conrelid = 'quantity_adjustments'::regclass AND confrelid = 'product_batches'::regclass");
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $table->foreign('batch_id')->references('id')->on('product_batches')->onDelete('cascade');
                }
            }

            if (Schema::hasTable('product_stocks')) {
                $connection = Schema::getConnection();
                $driver = $connection->getDriverName();
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quantity_adjustments' AND COLUMN_NAME = 'stock_id' AND REFERENCED_TABLE_NAME IS NOT NULL"
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA foreign_key_list(quantity_adjustments)");
                    $exists = collect($rows)->contains('from', 'stock_id');
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT conname FROM pg_constraint WHERE conrelid = 'quantity_adjustments'::regclass AND confrelid = 'product_stocks'::regclass");
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $table->foreign('stock_id')->references('id')->on('product_stocks')->onDelete('cascade');
                }
            }

            if (Schema::hasTable('users')) {
                $connection = Schema::getConnection();
                $driver = $connection->getDriverName();
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quantity_adjustments' AND COLUMN_NAME = 'created_by' AND REFERENCED_TABLE_NAME IS NOT NULL"
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA foreign_key_list(quantity_adjustments)");
                    $exists = collect($rows)->contains('from', 'created_by');
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT conname FROM pg_constraint WHERE conrelid = 'quantity_adjustments'::regclass AND confrelid = 'users'::regclass");
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
                }
            }
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();

            if (Schema::hasColumn('sale_items', 'sale_id')) {
                $indexName = 'sale_items_sale_id_index';
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND INDEX_NAME = ?",
                        [$indexName]
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA index_list(sale_items)");
                    $exists = collect($rows)->contains('name', $indexName);
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'sale_items' AND indexname = ?", [$indexName]);
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $table->index('sale_id', $indexName);
                }
            }

            if (Schema::hasColumn('sale_items', 'product_id')) {
                $indexName = 'sale_items_product_id_index';
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND INDEX_NAME = ?",
                        [$indexName]
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA index_list(sale_items)");
                    $exists = collect($rows)->contains('name', $indexName);
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'sale_items' AND indexname = ?", [$indexName]);
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $table->index('product_id', $indexName);
                }
            }

            if (Schema::hasColumn('sale_items', 'batch_id')) {
                $indexName = 'sale_items_batch_id_index';
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND INDEX_NAME = ?",
                        [$indexName]
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA index_list(sale_items)");
                    $exists = collect($rows)->contains('name', $indexName);
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'sale_items' AND indexname = ?", [$indexName]);
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $table->index('batch_id', $indexName);
                }
            }

            if (Schema::hasColumn('sale_items', 'charge_id')) {
                $indexName = 'sale_items_charge_id_index';
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND INDEX_NAME = ?",
                        [$indexName]
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA index_list(sale_items)");
                    $exists = collect($rows)->contains('name', $indexName);
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'sale_items' AND indexname = ?", [$indexName]);
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $table->index('charge_id', $indexName);
                }
            }

            if (Schema::hasColumn('sale_items', 'sale_date')) {
                $indexName = 'sale_items_sale_date_index';
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND INDEX_NAME = ?",
                        [$indexName]
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA index_list(sale_items)");
                    $exists = collect($rows)->contains('name', $indexName);
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'sale_items' AND indexname = ?", [$indexName]);
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $table->index('sale_date', $indexName);
                }
            }
        });

        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'parent_id')) {
                $indexName = 'transactions_parent_id_index';
                $connection = Schema::getConnection();
                $driver = $connection->getDriverName();
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transactions' AND INDEX_NAME = ?",
                        [$indexName]
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA index_list(transactions)");
                    $exists = collect($rows)->contains('name', $indexName);
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'transactions' AND indexname = ?", [$indexName]);
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $table->index('parent_id', $indexName);
                }
            }
        });

        Schema::table('mpesa_payments', function (Blueprint $table) {
            if (Schema::hasColumn('mpesa_payments', 'merchant_request_id')) {
                $connection = Schema::getConnection();
                $driver = $connection->getDriverName();
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mpesa_payments' AND INDEX_NAME = 'mpesa_payments_merchant_request_id_unique'"
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA index_list(mpesa_payments)");
                    $exists = collect($rows)->contains('name', 'mpesa_payments_merchant_request_id_unique');
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'mpesa_payments' AND indexname = 'mpesa_payments_merchant_request_id_unique'");
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $table->unique('merchant_request_id', 'mpesa_payments_merchant_request_id_unique');
                }
            }

            if (Schema::hasColumn('mpesa_payments', 'checkout_request_id')) {
                $connection = Schema::getConnection();
                $driver = $connection->getDriverName();
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mpesa_payments' AND INDEX_NAME = 'mpesa_payments_checkout_request_id_unique'"
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA index_list(mpesa_payments)");
                    $exists = collect($rows)->contains('name', 'mpesa_payments_checkout_request_id_unique');
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'mpesa_payments' AND indexname = 'mpesa_payments_checkout_request_id_unique'");
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $table->unique('checkout_request_id', 'mpesa_payments_checkout_request_id_unique');
                }
            }
        });

        Schema::table('quotations', function (Blueprint $table) {
            if (Schema::hasColumn('quotations', 'quotation_number')) {
                $connection = Schema::getConnection();
                $driver = $connection->getDriverName();
                $exists = false;

                if ($driver === 'mysql') {
                    $rows = $connection->select(
                        "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quotations' AND INDEX_NAME = 'quotations_quotation_number_unique'"
                    );
                    $exists = ! empty($rows);
                } elseif ($driver === 'sqlite') {
                    $rows = $connection->select("PRAGMA index_list(quotations)");
                    $exists = collect($rows)->contains('name', 'quotations_quotation_number_unique');
                } elseif ($driver === 'pgsql') {
                    $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'quotations' AND indexname = 'quotations_quotation_number_unique'");
                    $exists = ! empty($rows);
                }

                if (! $exists) {
                    $table->unique('quotation_number', 'quotations_quotation_number_unique');
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();

            if ($driver === 'mysql') {
                $rows = $connection->select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sales' AND CONSTRAINT_NAME = 'sales_invoice_number_unique'"
                );
                if (! empty($rows)) {
                    $table->dropUnique('sales_invoice_number_unique');
                }
            } elseif ($driver === 'sqlite') {
                $rows = $connection->select("PRAGMA index_list(sales)");
                if (collect($rows)->contains('name', 'sales_invoice_number_unique')) {
                    $table->dropUnique('sales_invoice_number_unique');
                }
            } elseif ($driver === 'pgsql') {
                $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'sales' AND indexname = 'sales_invoice_number_unique'");
                if (! empty($rows)) {
                    $table->dropUnique('sales_invoice_number_unique');
                }
            }
        });

        Schema::table('products', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();

            if ($driver === 'mysql') {
                $rows = $connection->select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND CONSTRAINT_NAME = 'products_sku_unique'"
                );
                if (! empty($rows)) {
                    $table->dropUnique('products_sku_unique');
                }

                $rows = $connection->select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND CONSTRAINT_NAME = 'products_barcode_unique'"
                );
                if (! empty($rows)) {
                    $table->dropUnique('products_barcode_unique');
                }
            } elseif ($driver === 'sqlite') {
                $rows = $connection->select("PRAGMA index_list(products)");
                if (collect($rows)->contains('name', 'products_sku_unique')) {
                    $table->dropUnique('products_sku_unique');
                }
                if (collect($rows)->contains('name', 'products_barcode_unique')) {
                    $table->dropUnique('products_barcode_unique');
                }
            } elseif ($driver === 'pgsql') {
                $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'products' AND indexname = 'products_sku_unique'");
                if (! empty($rows)) {
                    $table->dropUnique('products_sku_unique');
                }
                $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'products' AND indexname = 'products_barcode_unique'");
                if (! empty($rows)) {
                    $table->dropUnique('products_barcode_unique');
                }
            }
        });

        Schema::table('reload_and_bill_metas', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();

            if ($driver === 'mysql') {
                $rows = $connection->select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reload_and_bill_metas' AND COLUMN_NAME = 'sale_item_id' AND REFERENCED_TABLE_NAME IS NOT NULL"
                );
                if (! empty($rows)) {
                    foreach ($rows as $row) {
                        $table->dropForeign($row->CONSTRAINT_NAME);
                    }
                }
            } elseif ($driver === 'sqlite') {
                $rows = $connection->select("PRAGMA foreign_key_list(reload_and_bill_metas)");
                if (collect($rows)->contains('from', 'sale_item_id')) {
                    $table->dropForeign(['sale_item_id']);
                }
            } elseif ($driver === 'pgsql') {
                $rows = $connection->select("SELECT conname FROM pg_constraint WHERE conrelid = 'reload_and_bill_metas'::regclass AND confrelid = 'sale_items'::regclass");
                if (! empty($rows)) {
                    foreach ($rows as $row) {
                        $table->dropForeign($row->conname);
                    }
                }
            }
        });

        Schema::table('quantity_adjustments', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();

            if ($driver === 'mysql') {
                $rows = $connection->select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quantity_adjustments' AND COLUMN_NAME = 'batch_id' AND REFERENCED_TABLE_NAME IS NOT NULL"
                );
                if (! empty($rows)) {
                    foreach ($rows as $row) {
                        $table->dropForeign($row->CONSTRAINT_NAME);
                    }
                }

                $rows = $connection->select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quantity_adjustments' AND COLUMN_NAME = 'stock_id' AND REFERENCED_TABLE_NAME IS NOT NULL"
                );
                if (! empty($rows)) {
                    foreach ($rows as $row) {
                        $table->dropForeign($row->CONSTRAINT_NAME);
                    }
                }

                $rows = $connection->select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quantity_adjustments' AND COLUMN_NAME = 'created_by' AND REFERENCED_TABLE_NAME IS NOT NULL"
                );
                if (! empty($rows)) {
                    foreach ($rows as $row) {
                        $table->dropForeign($row->CONSTRAINT_NAME);
                    }
                }
            } elseif ($driver === 'sqlite') {
                $rows = $connection->select("PRAGMA foreign_key_list(quantity_adjustments)");
                if (collect($rows)->contains('from', 'batch_id')) {
                    $table->dropForeign(['batch_id']);
                }
                if (collect($rows)->contains('from', 'stock_id')) {
                    $table->dropForeign(['stock_id']);
                }
                if (collect($rows)->contains('from', 'created_by')) {
                    $table->dropForeign(['created_by']);
                }
            } elseif ($driver === 'pgsql') {
                $rows = $connection->select("SELECT conname FROM pg_constraint WHERE conrelid = 'quantity_adjustments'::regclass AND confrelid = 'product_batches'::regclass");
                if (! empty($rows)) {
                    foreach ($rows as $row) {
                        $table->dropForeign($row->conname);
                    }
                }
                $rows = $connection->select("SELECT conname FROM pg_constraint WHERE conrelid = 'quantity_adjustments'::regclass AND confrelid = 'product_stocks'::regclass");
                if (! empty($rows)) {
                    foreach ($rows as $row) {
                        $table->dropForeign($row->conname);
                    }
                }
                $rows = $connection->select("SELECT conname FROM pg_constraint WHERE conrelid = 'quantity_adjustments'::regclass AND confrelid = 'users'::regclass");
                if (! empty($rows)) {
                    foreach ($rows as $row) {
                        $table->dropForeign($row->conname);
                    }
                }
            }
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            $indexesToDrop = [];

            if ($driver === 'mysql') {
                $indexNames = ['sale_items_sale_id_index', 'sale_items_product_id_index', 'sale_items_batch_id_index', 'sale_items_charge_id_index', 'sale_items_sale_date_index'];
                foreach ($indexNames as $indexName) {
                    $rows = $connection->select(
                        "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND INDEX_NAME = ?",
                        [$indexName]
                    );
                    if (! empty($rows)) {
                        $indexesToDrop[] = $indexName;
                    }
                }
            } elseif ($driver === 'sqlite') {
                $rows = $connection->select("PRAGMA index_list(sale_items)");
                foreach ($rows as $row) {
                    if (in_array($row->name, ['sale_items_sale_id_index', 'sale_items_product_id_index', 'sale_items_batch_id_index', 'sale_items_charge_id_index', 'sale_items_sale_date_index'])) {
                        $indexesToDrop[] = $row->name;
                    }
                }
            } elseif ($driver === 'pgsql') {
                $indexNames = ['sale_items_sale_id_index', 'sale_items_product_id_index', 'sale_items_batch_id_index', 'sale_items_charge_id_index', 'sale_items_sale_date_index'];
                foreach ($indexNames as $indexName) {
                    $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'sale_items' AND indexname = ?", [$indexName]);
                    if (! empty($rows)) {
                        $indexesToDrop[] = $indexName;
                    }
                }
            }

            foreach ($indexesToDrop as $indexName) {
                try {
                    $table->dropIndex($indexName);
                } catch (\Throwable $e) {
                    // Ignore errors if index doesn't exist
                }
            }
        });

        Schema::table('transactions', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            $indexName = 'transactions_parent_id_index';
            $exists = false;

            if ($driver === 'mysql') {
                $rows = $connection->select(
                    "SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transactions' AND INDEX_NAME = ?",
                    [$indexName]
                );
                $exists = ! empty($rows);
            } elseif ($driver === 'sqlite') {
                $rows = $connection->select("PRAGMA index_list(transactions)");
                $exists = collect($rows)->contains('name', $indexName);
            } elseif ($driver === 'pgsql') {
                $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'transactions' AND indexname = ?", [$indexName]);
                $exists = ! empty($rows);
            }

            if ($exists) {
                $table->dropIndex($indexName);
            }
        });

        Schema::table('mpesa_payments', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();

            if ($driver === 'mysql') {
                $rows = $connection->select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mpesa_payments' AND CONSTRAINT_NAME = 'mpesa_payments_merchant_request_id_unique'"
                );
                if (! empty($rows)) {
                    $table->dropUnique('mpesa_payments_merchant_request_id_unique');
                }

                $rows = $connection->select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mpesa_payments' AND CONSTRAINT_NAME = 'mpesa_payments_checkout_request_id_unique'"
                );
                if (! empty($rows)) {
                    $table->dropUnique('mpesa_payments_checkout_request_id_unique');
                }
            } elseif ($driver === 'sqlite') {
                $rows = $connection->select("PRAGMA index_list(mpesa_payments)");
                if (collect($rows)->contains('name', 'mpesa_payments_merchant_request_id_unique')) {
                    $table->dropUnique('mpesa_payments_merchant_request_id_unique');
                }
                if (collect($rows)->contains('name', 'mpesa_payments_checkout_request_id_unique')) {
                    $table->dropUnique('mpesa_payments_checkout_request_id_unique');
                }
            } elseif ($driver === 'pgsql') {
                $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'mpesa_payments' AND indexname = 'mpesa_payments_merchant_request_id_unique'");
                if (! empty($rows)) {
                    $table->dropUnique('mpesa_payments_merchant_request_id_unique');
                }
                $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'mpesa_payments' AND indexname = 'mpesa_payments_checkout_request_id_unique'");
                if (! empty($rows)) {
                    $table->dropUnique('mpesa_payments_checkout_request_id_unique');
                }
            }
        });

        Schema::table('quotations', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();

            if ($driver === 'mysql') {
                $rows = $connection->select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quotations' AND CONSTRAINT_NAME = 'quotations_quotation_number_unique'"
                );
                if (! empty($rows)) {
                    $table->dropUnique('quotations_quotation_number_unique');
                }
            } elseif ($driver === 'sqlite') {
                $rows = $connection->select("PRAGMA index_list(quotations)");
                if (collect($rows)->contains('name', 'quotations_quotation_number_unique')) {
                    $table->dropUnique('quotations_quotation_number_unique');
                }
            } elseif ($driver === 'pgsql') {
                $rows = $connection->select("SELECT indexname FROM pg_indexes WHERE tablename = 'quotations' AND indexname = 'quotations_quotation_number_unique'");
                if (! empty($rows)) {
                    $table->dropUnique('quotations_quotation_number_unique');
                }
            }
        });
    }
}