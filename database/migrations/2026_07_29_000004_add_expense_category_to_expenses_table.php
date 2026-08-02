<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('description')->constrained('expense_categories')->nullOnDelete();
            $table->index('category_id', 'expenses_category_id_index');
        });
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropForeign(['category_id']);
                $table->dropIndex('expenses_category_id_index');
                $table->dropColumn('category_id');
            });
        }
    }
};
