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
        Schema::create('attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings')->cascadeOnDelete();
            $table->foreignId('meeting_participant_id')->unique()->constrained('meeting_participants')->restrictOnDelete();
            $table->string('status', 30);
            $table->string('source', 30);
            $table->char('client_uuid', 36)->unique();
            $table->dateTime('scanned_at')->nullable();
            $table->string('represented_by', 255)->nullable();
            $table->foreignId('represented_participant_id')->nullable()->constrained('meeting_participants')->nullOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('meeting_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
