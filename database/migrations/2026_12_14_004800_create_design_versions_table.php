<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Design versions of a design stage (F04, 02 §3.3): one GLB model or a
     * set of images. Drafts have no number; publishing gives the next one.
     * Approvals of design stages point at the version that was approved.
     */
    public function up(): void
    {
        Schema::create('design_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('number')->nullable();
            $table->string('kind', 10);
            $table->string('status', 20)->default('draft');
            $table->text('change_note')->nullable();
            $table->string('model_path')->nullable();
            $table->unsignedInteger('model_size')->nullable();
            $table->string('poster_path')->nullable();
            $table->json('saved_views')->nullable();
            $table->boolean('counts_as_round')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author_name');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['stage_id', 'number']);
            $table->index(['stage_id', 'status']);
        });

        Schema::create('design_version_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('design_version_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('path');
            $table->string('thumbnail_path');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
        });

        Schema::table('approvals', function (Blueprint $table) {
            $table->foreignId('design_version_id')->nullable()->after('stage_id')->constrained()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approvals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('design_version_id');
        });
        Schema::dropIfExists('design_version_images');
        Schema::dropIfExists('design_versions');
    }
};
