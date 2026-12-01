<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One table for all dropdown values (religion, caste, education, state...).
 * parent_id links caste -> religion, district -> state, city -> district.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lookups', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40);
            $table->string('value', 150);
            $table->foreignId('parent_id')->nullable()->constrained('lookups')->nullOnDelete();
            $table->json('aliases')->nullable();
            $table->json('meta')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['type', 'is_active']);
            $table->unique(['type', 'value', 'parent_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lookups');
    }
};
