<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_transactions', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_transactions', 'purchase_id')) {
                $table->unsignedBigInteger('purchase_id')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_transactions', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_transactions', 'purchase_id')) {
                $table->unsignedBigInteger('purchase_id')->nullable(false)->change();
            }
        });
    }
};
