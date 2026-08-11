<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permission_requests', function (Blueprint $table) {
            $table->string('action')->nullable()->after('permission_name');
            $table->string('resource_type')->nullable()->after('action');
            $table->unsignedBigInteger('resource_id')->nullable()->after('resource_type');
            $table->boolean('used')->default(false)->after('expires_at');
            $table->timestamp('used_at')->nullable()->after('used');
            $table->index(['resource_type', 'resource_id', 'used']);
        });
    }

    public function down(): void
    {
        Schema::table('permission_requests', function (Blueprint $table) {
            $table->dropIndex(['resource_type', 'resource_id', 'used']);
            $table->dropColumn(['action', 'resource_type', 'resource_id', 'used', 'used_at']);
        });
    }
};
