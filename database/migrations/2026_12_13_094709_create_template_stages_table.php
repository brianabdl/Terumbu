<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The stages of a template, in order. Projects copy them when created,
     * so editing a template never touches an existing project (STG-003).
     */
    public function up(): void
    {
        Schema::create('template_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_template_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('name', 100);
            $table->string('kind', 20);
            $table->boolean('requires_approval')->default(false);
            $table->unsignedTinyInteger('revision_allowance')->nullable();
            $table->timestamps();

            $table->unique(['stage_template_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('template_stages');
    }
};
