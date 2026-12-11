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
        Schema::create('meeting_type_participant', function (Blueprint $table): void {
            $table->foreignId('meeting_type_id')->constrained('meeting_types')->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('participants')->restrictOnDelete();

            $table->unique(['meeting_type_id', 'participant_id']);
            $table->index('participant_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meeting_type_participant');
    }
};
