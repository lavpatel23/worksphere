<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add composite indexes on hot multi-tenant query, Kanban, analytics, and notification paths.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->index(['workspace_id', 'archived_at', 'updated_at'], 'projects_workspace_archived_updated_idx');
            $table->index(['workspace_id', 'visibility'], 'projects_workspace_visibility_idx');
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->index(['project_id', 'status', 'sort_order'], 'tasks_project_status_order_idx');
            $table->index(['workspace_id', 'status', 'due_date'], 'tasks_workspace_status_due_idx');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'notifications_notifiable_read_idx');
        });

        Schema::table('billing_events', function (Blueprint $table): void {
            $table->index(['status', 'type'], 'billing_events_status_type_idx');
        });

        Schema::table('comments', function (Blueprint $table): void {
            $table->index(['commentable_type', 'commentable_id', 'deleted_at'], 'comments_commentable_deleted_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table): void {
            $table->dropIndex('comments_commentable_deleted_idx');
        });

        Schema::table('billing_events', function (Blueprint $table): void {
            $table->dropIndex('billing_events_status_type_idx');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex('notifications_notifiable_read_idx');
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropIndex('tasks_workspace_status_due_idx');
            $table->dropIndex('tasks_project_status_order_idx');
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->dropIndex('projects_workspace_visibility_idx');
            $table->dropIndex('projects_workspace_archived_updated_idx');
        });
    }
};
