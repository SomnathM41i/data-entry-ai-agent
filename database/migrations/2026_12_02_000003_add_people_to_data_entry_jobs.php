<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One file can hold up to 5 biodatas. The upload is the parent entry and
 * each person found in it becomes a child entry with its own review.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_entry_jobs', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('user_id')->constrained('data_entry_jobs')->cascadeOnDelete();
            $table->string('person_label', 150)->nullable()->after('parent_id');
        });
    }

    public function down(): void
    {
        Schema::table('data_entry_jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn('person_label');
        });
    }
};
