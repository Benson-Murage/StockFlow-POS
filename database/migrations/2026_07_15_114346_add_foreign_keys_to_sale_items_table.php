<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Non-MySQL drivers (e.g. sqlite used in tests) build the schema fresh and
        // do not expose information_schema; skip the MySQL-specific FK reconciliation.
        if (\Illuminate\Support\Facades\DB::getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('sale_items', function (Blueprint $table) {
            if (Schema::hasTable('sales')) {
                \Illuminate\Support\Facades\DB::table('sale_items')->whereNotNull('sale_id')->whereNotExists(function ($q) {
                    $q->select(\Illuminate\Support\Facades\DB::raw(1))->from('sales')->whereColumn('sales.id', 'sale_items.sale_id');
                })->update(['sale_id' => null]);

                $existing = \Illuminate\Support\Facades\DB::select("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND COLUMN_NAME = 'sale_id' AND REFERENCED_TABLE_NAME IS NOT NULL");
                if (empty($existing)) {
                    $table->foreign('sale_id')->references('id')->on('sales')->onDelete('set null');
                }
            }

            if (Schema::hasTable('products')) {
                $existing = \Illuminate\Support\Facades\DB::select("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND COLUMN_NAME = 'product_id' AND REFERENCED_TABLE_NAME IS NOT NULL");
                if (empty($existing)) {
                    $table->foreign('product_id')->references('id')->on('products')->onDelete('set null');
                }
            }

            if (Schema::hasTable('product_batches')) {
                $existing = \Illuminate\Support\Facades\DB::select("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND COLUMN_NAME = 'batch_id' AND REFERENCED_TABLE_NAME IS NOT NULL");
                if (empty($existing)) {
                    $table->foreign('batch_id')->references('id')->on('product_batches')->onDelete('set null');
                }
            }

            if (Schema::hasTable('charges')) {
                $existing = \Illuminate\Support\Facades\DB::select("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND COLUMN_NAME = 'charge_id' AND REFERENCED_TABLE_NAME IS NOT NULL");
                if (empty($existing)) {
                    $table->foreign('charge_id')->references('id')->on('charges')->onDelete('set null');
                }
            }
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('sale_items', function (Blueprint $table) {
            $foreignKeys = \Illuminate\Support\Facades\DB::select("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND REFERENCED_TABLE_NAME IS NOT NULL");
            foreach ($foreignKeys as $fk) {
                $table->dropForeign($fk->CONSTRAINT_NAME);
            }
        });
    }
};
