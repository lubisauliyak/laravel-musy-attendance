<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_actions', function (Blueprint $table): void {
            $table->id();
            $table->char('client_uuid', 36)->unique();
            $table->foreignId('meeting_id')->constrained('meetings')->cascadeOnDelete();
            $table->string('result', 30);
            $table->timestamp('processed_at');
            $table->timestamp('created_at')->nullable();

            $table->index('meeting_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_actions');
    }
};
