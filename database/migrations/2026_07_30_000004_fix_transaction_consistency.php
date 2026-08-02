<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class FixTransactionConsistency extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('transactions', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $connection->table('transactions')->whereNull('parent_id')->update(['parent_id' => 0]);
        });

        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'parent_id')) {
                $table->unsignedBigInteger('parent_id')->nullable(false)->default(0)->change();
            }
        });

        Schema::table('purchase_transactions', function (Blueprint $table) {
            $connection = Schema::getConnection();
            $connection->table('purchase_transactions')->whereNull('parent_id')->update(['parent_id' => 0]);
        });

        Schema::table('purchase_transactions', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_transactions', 'parent_id')) {
                $table->unsignedBigInteger('parent_id')->nullable(false)->default(0)->change();
            }
        });
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'parent_id')) {
                $table->unsignedBigInteger('parent_id')->nullable(true)->default(null)->change();
            }
        });

        Schema::table('purchase_transactions', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_transactions', 'parent_id')) {
                $table->unsignedBigInteger('parent_id')->nullable(true)->default(null)->change();
            }
        });
    }
}