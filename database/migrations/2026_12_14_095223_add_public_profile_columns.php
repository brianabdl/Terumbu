<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The opt-in public track record (F12, D-010): whether and since when a
     * studio publishes it, its headline, whether it is a demo studio (F15),
     * and an optional public title and cover per project.
     */
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->timestamp('profile_published_at')->nullable()->after('logo_path');
            $table->string('profile_headline', 160)->nullable()->after('profile_published_at');
            $table->boolean('is_demo')->default(false)->after('profile_headline');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->string('public_title', 100)->nullable()->after('cost_visibility');
            $table->string('public_cover_path')->nullable()->after('public_title');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['public_title', 'public_cover_path']);
        });
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn(['profile_published_at', 'profile_headline', 'is_demo']);
        });
    }
};
