<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What a published version was for (D-007): `round` answered client
     * pins and uses a revision round, `additional` answered only
     * additional-work pins, `studio` answered none (*Perbaikan dari studio*).
     * Version 1 has none.
     */
    public function up(): void
    {
        Schema::table('design_versions', function (Blueprint $table) {
            $table->string('round_type', 12)->nullable()->after('counts_as_round');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('design_versions', function (Blueprint $table) {
            $table->dropColumn('round_type');
        });
    }
};
