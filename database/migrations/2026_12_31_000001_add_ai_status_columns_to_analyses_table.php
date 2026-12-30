<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('analyses', function (Blueprint $table) {
            $table->enum('ai_status', ['pending', 'ok', 'failed', 'quota_exceeded'])->default('pending')->after('status');
            $table->text('ai_error')->nullable()->after('ai_status');
            $table->timestamp('ai_retry_after_at')->nullable()->after('ai_error');
        });
    }

    public function down(): void
    {
        Schema::table('analyses', function (Blueprint $table) {
            $table->dropColumn(['ai_status', 'ai_error', 'ai_retry_after_at']);
        });
    }
};
