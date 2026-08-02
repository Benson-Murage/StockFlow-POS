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
        if (! Schema::hasColumn('sale_items', 'created_by')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->unsignedBigInteger('created_by')->nullable()->after('id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('sale_items', 'created_by') && Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->dropColumn('created_by');
            });
        }
    }
};
