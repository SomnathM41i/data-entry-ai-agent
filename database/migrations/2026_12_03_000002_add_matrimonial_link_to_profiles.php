<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            // The member this profile became on the matrimonial website
            $table->string('matri_id', 15)->nullable()->after('details')->index();
            $table->unsignedInteger('register_id')->nullable()->after('matri_id');
            $table->boolean('matched_existing')->default(false)->after('register_id');
            $table->timestamp('synced_at')->nullable()->after('matched_existing');
            $table->string('sync_error', 300)->nullable()->after('synced_at');
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn(['matri_id', 'register_id', 'matched_existing', 'synced_at', 'sync_error']);
        });
    }
};
