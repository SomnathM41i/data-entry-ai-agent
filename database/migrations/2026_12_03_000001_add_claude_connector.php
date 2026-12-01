<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Hash of the secret in the admin's Claude connector link; the link itself is never stored
            $table->char('mcp_token_hash', 64)->nullable()->unique()->after('daily_limit');
            $table->timestamp('mcp_token_created_at')->nullable()->after('mcp_token_hash');
        });

        Schema::table('data_entry_jobs', function (Blueprint $table) {
            // upload = read by the app through the API; claude = sent from an admin's Claude chat
            $table->string('source', 10)->default('upload')->after('parent_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['mcp_token_hash']);
            $table->dropColumn(['mcp_token_hash', 'mcp_token_created_at']);
        });
        Schema::table('data_entry_jobs', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
