<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('meeting_participants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings')->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('participants')->restrictOnDelete();
            $table->unsignedBigInteger('group_id');
            $table->string('level', 30);
            $table->string('member_code', 8);
            $table->string('name', 150);
            $table->string('position_name', 100);
            $table->string('group_name', 150);
            $table->timestamps();

            $table->unique(['meeting_id', 'participant_id']);
            $table->index(['meeting_id', 'member_code']);
            $table->index(['meeting_id', 'name']);
            $table->index(['meeting_id', 'group_id', 'position_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meeting_participants');
    }
};
