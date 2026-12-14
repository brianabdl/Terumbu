<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What site progress adds to stage updates (F08): the day it happened,
     * an edit trail, and hiding with a reason. Edits keep the earlier note.
     */
    public function up(): void
    {
        Schema::table('stage_updates', function (Blueprint $table) {
            $table->date('happened_on')->nullable()->after('note');
            $table->timestamp('edited_at')->nullable()->after('happened_on');
            $table->timestamp('hidden_at')->nullable()->after('edited_at');
            $table->string('hidden_by_name')->nullable()->after('hidden_at');
            $table->text('hidden_reason')->nullable()->after('hidden_by_name');
        });

        DB::table('stage_updates')->update(['happened_on' => DB::raw('DATE(created_at)')]);

        Schema::create('stage_update_edits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_update_id')->constrained()->cascadeOnDelete();
            $table->string('editor_name');
            $table->text('previous_note')->nullable();
            $table->date('previous_happened_on')->nullable();
            $table->unsignedTinyInteger('photos_removed')->default(0);
            $table->timestamp('edited_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stage_update_edits');
        Schema::table('stage_updates', function (Blueprint $table) {
            $table->dropColumn(['happened_on', 'edited_at', 'hidden_at', 'hidden_by_name', 'hidden_reason']);
        });
    }
};
