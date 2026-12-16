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
        Schema::create('groups', function (Blueprint $table): void {
            $table->id();
            $table->char('uid', 26)->unique();
            $table->foreignId('parent_id')->nullable()->constrained('groups')->restrictOnDelete();
            $table->string('level', 30);
            $table->string('name', 150);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_calendar_public')->default(true);
            $table->string('calendar_preview_password')->nullable();
            $table->timestamps();

            $table->index('parent_id');
            $table->index('level');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
