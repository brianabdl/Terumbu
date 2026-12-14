<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Revision pins on design versions and their discussions (F04, 02 §3.4).
     * A pin stores where it points (a surface point, an image x/y, or none
     * for a general note) and the camera it was placed from.
     */
    public function up(): void
    {
        Schema::create('revision_pins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_id')->constrained()->restrictOnDelete();
            $table->foreignId('design_version_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('author_type', 10);
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author_name');
            $table->boolean('is_internal')->default(false);
            $table->json('point')->nullable();
            $table->json('camera')->nullable();
            $table->text('note');
            $table->string('reference_photo_path')->nullable();
            $table->string('reference_thumbnail_path')->nullable();
            $table->string('status', 20)->default('open');
            $table->text('decline_reason')->nullable();
            $table->foreignId('answered_in_version_id')->nullable()->constrained('design_versions')->nullOnDelete();
            $table->boolean('is_additional_work')->default(false);
            $table->string('additional_work_outcome', 20)->nullable();
            $table->timestamps();

            $table->unique(['stage_id', 'number']);
            $table->index(['design_version_id', 'status']);
        });

        Schema::create('pin_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revision_pin_id')->constrained()->cascadeOnDelete();
            $table->string('author_type', 10);
            $table->unsignedBigInteger('author_id')->nullable();
            $table->string('author_name');
            $table->text('body');
            $table->string('image_path')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->timestamp('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pin_messages');
        Schema::dropIfExists('revision_pins');
    }
};
