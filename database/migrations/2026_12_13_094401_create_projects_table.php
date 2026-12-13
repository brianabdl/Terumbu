<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One building job for one client (02 §2, F02). Projects are never hard
     * deleted (D-018), so nothing cascades from them.
     */
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('code', 12)->unique();
            $table->string('title');
            $table->string('type');
            $table->string('address');
            $table->string('city', 100);
            $table->unsignedBigInteger('value');
            $table->date('start_date');
            $table->date('target_date');
            $table->string('status')->default('active');
            $table->text('status_reason')->nullable();
            $table->string('cost_visibility')->default('estimate');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
