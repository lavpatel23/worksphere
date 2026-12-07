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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('password')->nullable()->change();
            $table->string('avatar_path')->nullable()->after('password');
            $table->string('job_title', 100)->nullable()->after('avatar_path');
            $table->string('timezone', 64)->default('UTC')->after('job_title');
            $table->boolean('is_platform_admin')->default(false)->index()->after('timezone');
            $table->boolean('is_active')->default(true)->index()->after('is_platform_admin');
            $table->string('google_id')->nullable()->unique()->after('is_active');
            $table->json('notification_preferences')->nullable()->after('google_id');
            $table->timestamp('last_login_at')->nullable()->after('notification_preferences');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['google_id']);
            $table->dropIndex(['is_platform_admin']);
            $table->dropIndex(['is_active']);

            $table->dropColumn([
                'avatar_path',
                'job_title',
                'timezone',
                'is_platform_admin',
                'is_active',
                'google_id',
                'notification_preferences',
                'last_login_at',
                'last_login_ip',
            ]);

            $table->string('password')->nullable(false)->change();
        });
    }
};
