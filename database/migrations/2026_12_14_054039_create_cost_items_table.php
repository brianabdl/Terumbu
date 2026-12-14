<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The cost estimate (RAB) of a project, one row per work item, with an
     * optional actual amount (F07). Amounts are whole rupiah.
     */
    public function up(): void
    {
        Schema::create('cost_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('category', 20);
            $table->string('description', 200);
            $table->unsignedBigInteger('estimated_amount');
            $table->unsignedBigInteger('actual_amount')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cost_items');
    }
};
