<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropDuplicateIndexes extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            $indexName = 'sales_contact_id_index';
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

            if ($exists) {
                $table->dropIndex($indexName);
            }
        });

        Schema::table('transactions', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            $indexName = 'transactions_sales_id_index';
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

        Schema::table('transactions', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            $indexName = 'transactions_contact_id_index';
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

        Schema::table('transactions', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            $indexName = 'transactions_store_id_index';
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
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            $indexName = 'sales_contact_id_index';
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
                $table->index('contact_id', $indexName);
            }
        });

        Schema::table('transactions', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            $indexName = 'transactions_sales_id_index';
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
                $table->index('sales_id', $indexName);
            }
        });

        Schema::table('transactions', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            $indexName = 'transactions_contact_id_index';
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
                $table->index('contact_id', $indexName);
            }
        });

        Schema::table('transactions', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            $indexName = 'transactions_store_id_index';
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
                $table->index('store_id', $indexName);
            }
        });
    }
}