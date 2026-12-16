<?php

use App\Enums\UserRole;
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
        Schema::table('users', function (Blueprint $table): void {
            $table->char('uid', 26)->unique()->after('id');
            $table->foreignId('group_id')->nullable()->after('uid')->constrained('groups')->restrictOnDelete();
            $table->string('name', 150)->change();
            $table->string('email', 190)->change();
            $table->string('role', 30)->default(UserRole::Scanner->value)->after('password');
            $table->boolean('is_active')->default(true)->after('role');

            $table->index('group_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['group_id']);
            $table->dropIndex(['group_id']);
            $table->dropColumn(['uid', 'group_id', 'role', 'is_active']);
            $table->string('name', 255)->change();
            $table->string('email', 255)->change();
        });
    }
};
