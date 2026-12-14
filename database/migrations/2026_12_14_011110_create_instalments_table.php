<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The payment plan (F06, 02 §2): ordered instalments in whole rupiah,
     * each tied to the project start (no stage) or to one stage the client
     * approves. Status is derived, not stored (02 §3.5); only the moment
     * the system recorded it as due is kept, so `instalment.due` is written
     * once.
     */
    public function up(): void
    {
        Schema::create('instalments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('label', 100);
            $table->unsignedBigInteger('amount');
            $table->foreignId('stage_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('term_days')->default(7);
            $table->string('kind', 20)->default('planned');
            $table->foreignId('revision_pin_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamp('due_recorded_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('instalments');
    }
};
