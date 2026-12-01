<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('last_name', 80)->nullable();
            $table->string('gender', 10);
            $table->date('dob')->nullable();
            $table->string('mobile', 20)->nullable()->index();
            $table->string('email')->nullable()->index();

            $table->string('religion', 60)->nullable();
            $table->string('caste', 100)->nullable();
            $table->string('marital_status', 30)->nullable();
            $table->unsignedSmallInteger('height_cm')->nullable();
            $table->string('education', 150)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('income', 60)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('district', 80)->nullable();
            $table->string('state', 80)->nullable();

            // Everything else from the biodata (family, horoscope, expectations...)
            $table->json('details')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['first_name', 'last_name', 'dob']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
