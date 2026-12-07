<?php

namespace App\Models;

use App\Enums\MilestoneStatus;
use App\Enums\ProjectPriority;
use App\Enums\ProjectProgressMethod;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
    'code',
    'slug',
    'description',
    'project_manager_id',
    'status',
    'priority',
    'visibility',
    'progress_method',
    'manual_progress',
    'start_date',
    'end_date',
])]
class Project extends Model
{
    use BelongsToWorkspace;

    /** @use HasFactory<ProjectFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Use slug for route model binding (always paired with scopeBindings in workspace routes).
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'priority' => ProjectPriority::class,
            'visibility' => ProjectVisibility::class,
            'progress_method' => ProjectProgressMethod::class,
            'manual_progress' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function projectManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'project_manager_id');
    }

    /**
     * @return BelongsToMany<User, $this, ProjectMember, 'projectMembership'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')
            ->using(ProjectMember::class)
            ->as('projectMembership')
            ->withPivot(['id', 'workspace_id', 'role', 'added_by'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<Milestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class);
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * @return MorphMany<Comment, $this>
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Scope query to non-archived projects.
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Scope query to archived projects.
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    /**
     * Scope query to projects visible to a specific user inside a workspace.
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeVisibleTo(Builder $query, User $user, Workspace $workspace): Builder
    {
        $role = $user->workspaceRole($workspace);

        if ($role === null) {
            return $query->whereRaw('1 = 0');
        }

        if (in_array($role, [WorkspaceRole::Owner, WorkspaceRole::Admin], true)) {
            return $query;
        }

        return $query->where(function (Builder $visibilityQuery) use ($user): void {
            $visibilityQuery->where('visibility', ProjectVisibility::Workspace)
                ->orWhere('project_manager_id', $user->id)
                ->orWhere('created_by', $user->id)
                ->orWhereHas('members', function (Builder $memberQuery) use ($user): void {
                    $memberQuery->where('users.id', $user->id);
                });
        });
    }

    /**
     * Scope query by project search term across name, code, and description.
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $trimmed = trim($term);

        if ($trimmed === '') {
            return $query;
        }

        return $query->where(function (Builder $searchQuery) use ($trimmed): void {
            $searchQuery->where('name', 'like', "%{$trimmed}%")
                ->orWhere('code', 'like', "%{$trimmed}%")
                ->orWhere('description', 'like', "%{$trimmed}%");
        });
    }

    /**
     * Eagerly aggregate task and milestone counts for zero-hydration progress calculation.
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeWithProgressCounts(Builder $query): Builder
    {
        return $query->withCount([
            'tasks',
            'tasks as completed_tasks_count' => fn (Builder $taskQuery): Builder => $taskQuery->where('status', TaskStatus::Completed),
            'milestones',
            'milestones as completed_milestones_count' => fn (Builder $milestoneQuery): Builder => $milestoneQuery->where('status', MilestoneStatus::Completed),
        ]);
    }

    /**
     * Compute project progress percentage (0-100) based on the configured progress_method.
     *
     * - Manual: uses manual_progress directly (0..100).
     * - Milestones: percentage of completed milestones out of total milestones.
     * - Tasks: defaults to milestone/status progress until Phase 5 task items are attached.
     *
     * @return Attribute<int, never>
     */
    protected function progress(): Attribute
    {
        return Attribute::make(
            get: fn (): int => $this->calculateProgress(),
        );
    }

    public function calculateProgress(): int
    {
        if ($this->progress_method === ProjectProgressMethod::Manual) {
            return max(0, min(100, (int) $this->manual_progress));
        }

        if ($this->progress_method === ProjectProgressMethod::Milestones) {
            [$total, $completed] = $this->resolveMilestoneCounts();

            if ($total === 0) {
                return $this->status === ProjectStatus::Completed ? 100 : 0;
            }

            return (int) round(($completed / $total) * 100);
        }

        // Tasks progress method: compute percentage of completed tasks;
        // if no tasks exist yet, fall back to Completed status or milestone completion.
        [$totalTasks, $completedTasks] = $this->resolveTaskCounts();

        if ($totalTasks > 0) {
            return (int) round(($completedTasks / $totalTasks) * 100);
        }

        if ($this->status === ProjectStatus::Completed) {
            return 100;
        }

        [$totalMilestones, $completedMilestones] = $this->resolveMilestoneCounts();

        if ($totalMilestones > 0) {
            return (int) round(($completedMilestones / $totalMilestones) * 100);
        }

        return max(0, min(100, (int) $this->manual_progress));
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function resolveTaskCounts(): array
    {
        if (array_key_exists('tasks_count', $this->attributes) && array_key_exists('completed_tasks_count', $this->attributes)) {
            return [(int) $this->attributes['tasks_count'], (int) $this->attributes['completed_tasks_count']];
        }

        if ($this->relationLoaded('tasks')) {
            return [
                $this->tasks->count(),
                $this->tasks->where('status', TaskStatus::Completed)->count(),
            ];
        }

        return [
            $this->tasks()->count(),
            $this->tasks()->where('status', TaskStatus::Completed)->count(),
        ];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function resolveMilestoneCounts(): array
    {
        if (array_key_exists('milestones_count', $this->attributes) && array_key_exists('completed_milestones_count', $this->attributes)) {
            return [(int) $this->attributes['milestones_count'], (int) $this->attributes['completed_milestones_count']];
        }

        if ($this->relationLoaded('milestones')) {
            return [
                $this->milestones->count(),
                $this->milestones->where('status', MilestoneStatus::Completed)->count(),
            ];
        }

        return [
            $this->milestones()->count(),
            $this->milestones()->where('status', MilestoneStatus::Completed)->count(),
        ];
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function hasMember(User $user): bool
    {
        if ($this->relationLoaded('members')) {
            return $this->members->contains('id', $user->id);
        }

        return $this->members()->where('users.id', $user->id)->exists();
    }
}
