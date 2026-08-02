<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class FixNullableProblems extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'unit')) {
                $table->string('unit')->nullable(false)->change();
            }
            if (Schema::hasColumn('products', 'product_type')) {
                $table->string('product_type')->nullable(false)->change();
            }
        });

        Schema::table('sale_items', function (Blueprint $table) {
            if (Schema::hasColumn('sale_items', 'sale_id')) {
                $table->unsignedBigInteger('sale_id')->nullable(false)->change();
            }
            if (Schema::hasColumn('sale_items', 'product_id')) {
                $table->unsignedBigInteger('product_id')->nullable(false)->change();
            }
            if (Schema::hasColumn('sale_items', 'sale_date')) {
                $table->date('sale_date')->nullable(false)->change();
            }
        });

        Schema::table('expenses', function (Blueprint $table) {
            if (Schema::hasColumn('expenses', 'description')) {
                $table->text('description')->nullable(false)->change();
            }
        });

        Schema::table('cheques', function (Blueprint $table) {
            if (Schema::hasColumn('cheques', 'bank')) {
                $table->string('bank')->nullable(false)->change();
            }
        });
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'unit')) {
                $table->string('unit')->nullable()->change();
            }
            if (Schema::hasColumn('products', 'product_type')) {
                $table->string('product_type')->nullable()->change();
            }
        });

        Schema::table('sale_items', function (Blueprint $table) {
            if (Schema::hasColumn('sale_items', 'sale_id')) {
                $table->unsignedBigInteger('sale_id')->nullable()->change();
            }
            if (Schema::hasColumn('sale_items', 'product_id')) {
                $table->unsignedBigInteger('product_id')->nullable()->change();
            }
            if (Schema::hasColumn('sale_items', 'sale_date')) {
                $table->date('sale_date')->nullable()->change();
            }
        });

        Schema::table('expenses', function (Blueprint $table) {
            if (Schema::hasColumn('expenses', 'description')) {
                $table->text('description')->nullable()->change();
            }
        });

        Schema::table('cheques', function (Blueprint $table) {
            if (Schema::hasColumn('cheques', 'bank')) {
                $table->string('bank')->nullable()->change();
            }
        });
    }
}