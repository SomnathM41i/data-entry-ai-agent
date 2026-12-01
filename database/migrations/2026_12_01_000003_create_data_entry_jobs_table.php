<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_entry_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 100);
            $table->unsignedInteger('file_size');

            // uploaded -> processing -> matching -> extracted -> confirmed | failed | duplicate
            $table->string('status', 20)->default('uploaded')->index();

            $table->json('extracted_data')->nullable(); // raw AI output
            $table->json('mapped_data')->nullable();    // after matching with lookups
            $table->json('final_data')->nullable();     // what the user confirmed
            $table->foreignId('profile_id')->nullable()->constrained()->nullOnDelete();

            $table->text('error')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_entry_jobs');
    }
};
