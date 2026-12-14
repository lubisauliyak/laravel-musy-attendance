<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table): void {
            $table->boolean('is_calendar_public')->default(true)->after('is_active');
            $table->string('calendar_preview_password')->nullable()->after('is_calendar_public');
        });
    }

    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table): void {
            $table->dropColumn(['is_calendar_public', 'calendar_preview_password']);
        });
    }
};
