<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Notes and photos the team posts on a stage for the client to see
     * (STG-016, STG-017). Site progress (F08) builds on these in S18.
     */
    public function up(): void
    {
        Schema::create('stage_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author_name');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['stage_id', 'created_at']);
        });

        Schema::create('stage_update_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_update_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('path');
            $table->string('thumbnail_path');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->timestamp('taken_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stage_update_photos');
        Schema::dropIfExists('stage_updates');
    }
};
