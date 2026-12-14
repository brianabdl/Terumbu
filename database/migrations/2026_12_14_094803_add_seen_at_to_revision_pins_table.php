<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When a team member first opened a client's pin. Until then it is new
     * on the dashboard (DSH-001, F11 §4).
     */
    public function up(): void
    {
        Schema::table('revision_pins', function (Blueprint $table) {
            $table->timestamp('seen_at')->nullable()->after('additional_work_outcome');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('revision_pins', function (Blueprint $table) {
            $table->dropColumn('seen_at');
        });
    }
};
