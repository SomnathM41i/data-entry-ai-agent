<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_entry_jobs', function (Blueprint $table) {
            // Same file uploaded again reuses the earlier result instead of calling the AI
            $table->char('file_hash', 64)->nullable()->after('file_size')->index();
            $table->unsignedInteger('input_tokens')->nullable()->after('error');
            $table->unsignedInteger('output_tokens')->nullable()->after('input_tokens');
            $table->boolean('reused')->default(false)->after('output_tokens');
        });

        Schema::table('users', function (Blueprint $table) {
            // null = use AGENT_DAILY_LIMIT from .env
            $table->unsignedSmallInteger('daily_limit')->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('data_entry_jobs', function (Blueprint $table) {
            $table->dropColumn(['file_hash', 'input_tokens', 'output_tokens', 'reused']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('daily_limit');
        });
    }
};
