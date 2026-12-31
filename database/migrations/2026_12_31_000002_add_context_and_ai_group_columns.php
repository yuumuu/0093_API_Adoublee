<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('analyses', function (Blueprint $table) {
            $table->text('context')->nullable()->after('label');
        });

        Schema::table('report_groups', function (Blueprint $table) {
            $table->string('match_type', 32)->default('exact')->after('row_count');
            $table->text('reason')->nullable()->after('match_type');
        });
    }

    public function down(): void
    {
        Schema::table('analyses', function (Blueprint $table) {
            $table->dropColumn('context');
        });

        Schema::table('report_groups', function (Blueprint $table) {
            $table->dropColumn(['match_type', 'reason']);
        });
    }
};
