<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_entry_jobs', function (Blueprint $table) {
            // Saved at the time of the call, so later price or model changes don't rewrite history
            $table->string('model', 40)->nullable()->after('output_tokens');
            $table->decimal('cost_usd', 10, 5)->nullable()->after('model');
        });
    }

    public function down(): void
    {
        Schema::table('data_entry_jobs', function (Blueprint $table) {
            $table->dropColumn(['model', 'cost_usd']);
        });
    }
};
