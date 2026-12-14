<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The WIB day the client last opened the tracker on this device, so
     * `tracker.opened` is written once per session per day (F09 §7).
     */
    public function up(): void
    {
        Schema::table('tracker_sessions', function (Blueprint $table) {
            $table->date('last_opened_on')->nullable()->after('last_seen_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tracker_sessions', function (Blueprint $table) {
            $table->dropColumn('last_opened_on');
        });
    }
};
