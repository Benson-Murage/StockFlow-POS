<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class FixCascadingDeletes extends Migration
{
    public function up(): void
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            return;
        }

        if ($driver === 'mysql') {
            Schema::table('sale_items', function (Blueprint $table) use ($connection) {
                $rows = $connection->select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND COLUMN_NAME = 'sale_id' AND REFERENCED_TABLE_NAME IS NOT NULL"
                );
                if (! empty($rows)) {
                    foreach ($rows as $row) {
                        $connection->statement('ALTER TABLE sale_items DROP FOREIGN KEY '.$row->CONSTRAINT_NAME);
                    }
                }
            });
        } elseif ($driver === 'pgsql') {
            Schema::table('sale_items', function (Blueprint $table) use ($connection) {
                $rows = $connection->select(
                    "SELECT conname FROM pg_constraint WHERE conrelid = 'sale_items'::regclass AND confrelid = 'sales'::regclass"
                );
                if (! empty($rows)) {
                    foreach ($rows as $row) {
                        $connection->statement('ALTER TABLE sale_items DROP CONSTRAINT '.$row->conname);
                    }
                }
            });
        }

        Schema::table('sale_items', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            $exists = false;

            if ($driver === 'mysql') {
                $rows = $connection->select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND COLUMN_NAME = 'sale_id' AND REFERENCED_TABLE_NAME IS NOT NULL"
                );
                $exists = ! empty($rows);
            } elseif ($driver === 'sqlite') {
                $rows = $connection->select("PRAGMA foreign_key_list(sale_items)");
                $exists = collect($rows)->contains('from', 'sale_id');
            } elseif ($driver === 'pgsql') {
                $rows = $connection->select("SELECT conname FROM pg_constraint WHERE conrelid = 'sale_items'::regclass AND confrelid = 'sales'::regclass");
                $exists = ! empty($rows);
            }

            if (! $exists) {
                $table->foreign('sale_id')->references('id')->on('sales')->onDelete('cascade');
            }
        });
    }

    public function down(): void
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            return;
        }

        if ($driver === 'mysql') {
            Schema::table('sale_items', function (Blueprint $table) use ($connection) {
                $rows = $connection->select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND COLUMN_NAME = 'sale_id' AND REFERENCED_TABLE_NAME IS NOT NULL"
                );
                if (! empty($rows)) {
                    foreach ($rows as $row) {
                        $connection->statement('ALTER TABLE sale_items DROP FOREIGN KEY '.$row->CONSTRAINT_NAME);
                    }
                }
            });
        } elseif ($driver === 'pgsql') {
            Schema::table('sale_items', function (Blueprint $table) use ($connection) {
                $rows = $connection->select(
                    "SELECT conname FROM pg_constraint WHERE conrelid = 'sale_items'::regclass AND confrelid = 'sales'::regclass"
                );
                if (! empty($rows)) {
                    foreach ($rows as $row) {
                        $connection->statement('ALTER TABLE sale_items DROP CONSTRAINT '.$row->conname);
                    }
                }
            });
        }

        Schema::table('sale_items', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $driver = $connection->getDriverName();
            $exists = false;

            if ($driver === 'mysql') {
                $rows = $connection->select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND COLUMN_NAME = 'sale_id' AND REFERENCED_TABLE_NAME IS NOT NULL"
                );
                $exists = ! empty($rows);
            } elseif ($driver === 'sqlite') {
                $rows = $connection->select("PRAGMA foreign_key_list(sale_items)");
                $exists = collect($rows)->contains('from', 'sale_id');
            } elseif ($driver === 'pgsql') {
                $rows = $connection->select("SELECT conname FROM pg_constraint WHERE conrelid = 'sale_items'::regclass AND confrelid = 'sales'::regclass");
                $exists = ! empty($rows);
            }

            if (! $exists) {
                $table->foreign('sale_id')->references('id')->on('sales')->onDelete('set null');
            }
        });
    }
}