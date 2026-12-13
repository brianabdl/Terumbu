<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Studio identity shown to clients (F01). Nullable because the hidden
     * personal team created at registration is not a studio (D-020).
     */
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->string('category')->nullable()->after('is_personal');
            $table->string('city', 100)->nullable()->after('category');
            $table->string('whatsapp_number', 20)->nullable()->after('city');
            $table->string('logo_path')->nullable()->after('whatsapp_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn(['category', 'city', 'whatsapp_number', 'logo_path']);
        });
    }
};
