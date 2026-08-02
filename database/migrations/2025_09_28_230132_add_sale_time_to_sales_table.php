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
        if (Schema::hasTable('sales') && ! Schema::hasColumn('sales', 'sale_time')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->time('sale_time')->nullable()->after('sale_date')->index();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropColumn('sale_time');
            });
        }
    }
};
