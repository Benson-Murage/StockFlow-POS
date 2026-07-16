<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Non-MySQL drivers (e.g. sqlite used in tests) build the schema fresh and
        // do not expose information_schema; skip the MySQL-specific FK reconciliation.
        if (\Illuminate\Support\Facades\DB::getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('sales', function (Blueprint $table) {
            if (! Schema::hasColumn('sales', 'created_by')) {
                return;
            }

            $existingForeignKeys = \Illuminate\Support\Facades\DB::select(
                "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sales' AND COLUMN_NAME = 'created_by' AND REFERENCED_TABLE_NAME IS NOT NULL"
            );

            if (empty($existingForeignKeys)) {
                if (Schema::hasTable('users')) {
                    \Illuminate\Support\Facades\DB::table('sales')->whereNotIn('created_by', function ($q) {
                        $q->select('id')->from('users');
                    })->update(['created_by' => null]);

                    $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('sales', function (Blueprint $table) {
            $existingForeignKeys = \Illuminate\Support\Facades\DB::select(
                "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sales' AND COLUMN_NAME = 'created_by' AND REFERENCED_TABLE_NAME IS NOT NULL"
            );

            if (! empty($existingForeignKeys)) {
                $table->dropForeign(['created_by']);
            }
        });
    }
};
