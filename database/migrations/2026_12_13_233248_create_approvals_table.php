<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The client's recorded decision to accept a stage (STG-012). Rows are
     * never changed or removed, and a stage holds at most one, so a double
     * tap cannot write a second approval (invariant 1). Design versions join
     * in S12.
     */
    public function up(): void
    {
        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->text('statement');
            $table->string('ip_address', 45);
            $table->text('user_agent')->nullable();
            $table->timestamp('decided_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approvals');
    }
};
