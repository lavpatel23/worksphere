<?php

use App\Enums\ProjectPriority;
use App\Enums\ProjectProgressMethod;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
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
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('project_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 160);
            $table->string('code', 20)->nullable();
            $table->string('slug', 180);
            $table->text('description')->nullable();
            $table->string('status', 32)->default(ProjectStatus::Planning->value)->index();
            $table->string('priority', 32)->default(ProjectPriority::Medium->value)->index();
            $table->string('visibility', 32)->default(ProjectVisibility::Workspace->value)->index();
            $table->string('progress_method', 32)->default(ProjectProgressMethod::Tasks->value);
            $table->unsignedTinyInteger('manual_progress')->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['workspace_id', 'slug']);
            $table->index(['workspace_id', 'status', 'archived_at']);
            $table->index(['workspace_id', 'priority']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
