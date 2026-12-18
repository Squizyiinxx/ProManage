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
        Schema::table('export_histories', function (Blueprint $table) {
            $table->string('type', 50)->nullable()->index()->after('user_id');
            $table->string('status', 20)->default('completed')->after('file_path');
            $table->text('error_message')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('export_histories', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn(['type', 'status', 'error_message']);
        });
    }
};
