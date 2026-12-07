<?php

namespace App\Services\Task;

use App\Enums\ProjectVisibility;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskLabel;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\TaskAssignedNotification;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Create a new task inside a project with validated assignees, milestone, labels, and dependencies.
     *
     * @param  array{
     *     title: string,
     *     description?: ?string,
     *     status?: string,
     *     priority?: string,
     *     milestone_id?: ?int,
     *     due_date?: ?string,
     *     assignee_ids?: array<int, int|string>,
     *     label_ids?: array<int, int|string>,
     *     dependency_ids?: array<int, int|string>
     * }  $data
     */
    public function createTask(Project $project, User $actor, array $data): Task
    {
        $project->loadMissing('workspace');
        Gate::forUser($actor)->authorize('create', [Task::class, $project]);

        $milestoneId = isset($data['milestone_id']) && $data['milestone_id'] !== '' ? (int) $data['milestone_id'] : null;
        $this->validateMilestone($project, $milestoneId);

        $assigneeIds = $this->validateAssignees($project, $data['assignee_ids'] ?? []);
        $labelIds = $this->validateLabels($project->workspace, $data['label_ids'] ?? []);
        $dependencyIds = $this->validateDependencies($project, null, $data['dependency_ids'] ?? []);

        $status = TaskStatus::from($data['status'] ?? TaskStatus::Todo->value);
        $priority = TaskPriority::from($data['priority'] ?? TaskPriority::Medium->value);

        $task = DB::transaction(function () use (
            $project,
            $actor,
            $data,
            $milestoneId,
            $status,
            $priority,
            $assigneeIds,
            $labelIds,
            $dependencyIds,
        ): Task {
            $nextNumber = ((int) Task::withTrashed()
                ->where('project_id', $project->id)
                ->lockForUpdate()
                ->max('task_number')) + 1;

            $nextOrder = ((int) Task::query()
                ->where('project_id', $project->id)
                ->where('status', $status)
                ->max('sort_order')) + 1;

            $task = new Task([
                'milestone_id' => $milestoneId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'status' => $status,
                'priority' => $priority,
                'due_date' => $data['due_date'] ?? null,
                'sort_order' => $nextOrder,
            ]);

            $task->forceFill([
                'uuid' => (string) Str::uuid(),
                'workspace_id' => $project->workspace_id,
                'project_id' => $project->id,
                'created_by' => $actor->id,
                'task_number' => $nextNumber,
                'completed_at' => $status === TaskStatus::Completed ? now() : null,
            ])->save();

            if ($assigneeIds !== []) {
                $pivotData = [];
                foreach ($assigneeIds as $userId) {
                    $pivotData[$userId] = [
                        'workspace_id' => $project->workspace_id,
                        'assigned_by' => $actor->id,
                    ];
                }
                $task->assignees()->attach($pivotData);
            }

            if ($labelIds !== []) {
                $task->labels()->attach($labelIds);
            }

            if ($dependencyIds !== []) {
                $depPivot = [];
                foreach ($dependencyIds as $depId) {
                    $depPivot[$depId] = ['workspace_id' => $project->workspace_id];
                }
                $task->dependencies()->attach($depPivot);
            }

            return $task->load(['project.workspace', 'assignees', 'labels', 'milestone']);
        });

        $this->notifyAssignees($task, $actor, $assigneeIds);

        return $task;
    }

    /**
     * Update an existing task's fields, assignees, labels, and dependencies.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateTask(Task $task, User $actor, array $data): Task
    {
        $task->loadMissing(['project.workspace', 'assignees']);
        Gate::forUser($actor)->authorize('update', $task);

        $project = $task->project;
        $milestoneId = isset($data['milestone_id']) && $data['milestone_id'] !== '' ? (int) $data['milestone_id'] : null;
        $this->validateMilestone($project, $milestoneId);

        $assigneeIds = $this->validateAssignees($project, $data['assignee_ids'] ?? []);
        $labelIds = $this->validateLabels($project->workspace, $data['label_ids'] ?? []);
        $dependencyIds = $this->validateDependencies($project, $task, $data['dependency_ids'] ?? []);

        $newStatus = TaskStatus::from($data['status'] ?? $task->status->value);

        if ($newStatus === TaskStatus::Completed && $this->hasOpenInIds($dependencyIds)) {
            throw ValidationException::withMessages([
                'status' => __('Complete all blocking dependency tasks before marking this task as Completed.'),
            ]);
        }

        $previousAssigneeIds = $task->assignees->pluck('id')->all();

        $updated = DB::transaction(function () use (
            $task,
            $project,
            $actor,
            $data,
            $milestoneId,
            $newStatus,
            $assigneeIds,
            $labelIds,
            $dependencyIds,
        ): Task {
            $task->fill([
                'milestone_id' => $milestoneId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'status' => $newStatus,
                'priority' => TaskPriority::from($data['priority'] ?? $task->priority->value),
                'due_date' => $data['due_date'] ?? null,
            ]);

            $task->forceFill([
                'completed_at' => $newStatus === TaskStatus::Completed
                    ? ($task->completed_at ?? now())
                    : null,
            ])->save();

            $pivotData = [];
            foreach ($assigneeIds as $userId) {
                $pivotData[$userId] = [
                    'workspace_id' => $project->workspace_id,
                    'assigned_by' => $actor->id,
                ];
            }
            $task->assignees()->sync($pivotData);
            $task->labels()->sync($labelIds);

            $depPivot = [];
            foreach ($dependencyIds as $depId) {
                $depPivot[$depId] = ['workspace_id' => $project->workspace_id];
            }
            $task->dependencies()->sync($depPivot);

            return $task->refresh()->load(['project.workspace', 'assignees', 'labels', 'milestone']);
        });

        $newlyAssignedIds = array_values(array_diff($assigneeIds, $previousAssigneeIds));
        if ($newlyAssignedIds !== []) {
            $this->activityLogger->log(
                workspaceId: $task->workspace_id,
                actor: $actor,
                subject: $updated,
                event: 'task.assigned',
                description: "Assigned members to task \"{$updated->title}\"",
                properties: ['assignee_ids' => $newlyAssignedIds],
            );
            $this->notifyAssignees($updated, $actor, $newlyAssignedIds);
        }

        return $updated;
    }

    /**
     * Move a task across Kanban status columns safely with dependency enforcement.
     *
     * @throws ValidationException
     */
    public function moveTask(Task $task, User $actor, TaskStatus $newStatus, int $sortOrder = 0): Task
    {
        $task->loadMissing(['project.workspace', 'dependencies']);
        Gate::forUser($actor)->authorize('updateStatus', $task);

        if ($newStatus === TaskStatus::Completed && $task->hasOpenDependencies()) {
            throw ValidationException::withMessages([
                'status' => __('Complete all blocking dependency tasks before moving this task to Completed.'),
            ]);
        }

        $task->forceFill([
            'status' => $newStatus,
            'sort_order' => max(0, $sortOrder),
            'completed_at' => $newStatus === TaskStatus::Completed
                ? ($task->completed_at ?? now())
                : null,
        ])->save();

        return $task->refresh();
    }

    public function deleteTask(Task $task, User $actor): void
    {
        $task->loadMissing('project.workspace');
        Gate::forUser($actor)->authorize('delete', $task);

        $this->activityLogger->log(
            workspaceId: $task->workspace_id,
            actor: $actor,
            subject: $task,
            event: 'task.deleted',
            description: "Deleted task \"{$task->title}\"",
        );

        $task->delete();
    }

    public function createLabel(Workspace $workspace, string $name, string $color = 'indigo'): TaskLabel
    {
        $normalized = trim($name);

        $existing = TaskLabel::query()
            ->forWorkspace($workspace)
            ->where('name', $normalized)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $label = new TaskLabel([
            'name' => $normalized,
            'color' => $color,
        ]);
        $label->forceFill(['workspace_id' => $workspace->id])->save();

        return $label;
    }

    private function validateMilestone(Project $project, ?int $milestoneId): void
    {
        if ($milestoneId === null) {
            return;
        }

        $exists = Milestone::query()
            ->where('id', $milestoneId)
            ->where('project_id', $project->id)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'milestone_id' => __('Selected milestone does not belong to this project.'),
            ]);
        }
    }

    /**
     * @param  array<int, int|string>  $rawIds
     * @return array<int, int>
     */
    private function validateAssignees(Project $project, array $rawIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $rawIds))));

        if ($ids === []) {
            return [];
        }

        $workspace = $project->workspace;
        $users = User::query()->whereIn('id', $ids)->get();

        if ($users->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'assignee_ids' => __('One or more selected assignees do not exist.'),
            ]);
        }

        foreach ($users as $user) {
            $role = $user->workspaceRole($workspace);
            if ($role === null) {
                throw ValidationException::withMessages([
                    'assignee_ids' => __(':name is not a member of this workspace.', ['name' => $user->name]),
                ]);
            }

            if ($project->visibility === ProjectVisibility::Private
                && ! in_array($role, [WorkspaceRole::Owner, WorkspaceRole::Admin], true)
                && ! $project->hasMember($user)
                && (int) $project->project_manager_id !== (int) $user->id
            ) {
                throw ValidationException::withMessages([
                    'assignee_ids' => __(':name must be added to this private project before task assignment.', ['name' => $user->name]),
                ]);
            }
        }

        return $ids;
    }

    /**
     * @param  array<int, int|string>  $rawIds
     * @return array<int, int>
     */
    private function validateLabels(Workspace $workspace, array $rawIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $rawIds))));

        if ($ids === []) {
            return [];
        }

        $validCount = TaskLabel::query()
            ->forWorkspace($workspace)
            ->whereIn('id', $ids)
            ->count();

        if ($validCount !== count($ids)) {
            throw ValidationException::withMessages([
                'label_ids' => __('One or more labels do not belong to this workspace.'),
            ]);
        }

        return $ids;
    }

    /**
     * @param  array<int, int|string>  $rawIds
     * @return array<int, int>
     */
    private function validateDependencies(Project $project, ?Task $currentTask, array $rawIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $rawIds))));

        if ($ids === []) {
            return [];
        }

        if ($currentTask !== null && in_array($currentTask->id, $ids, true)) {
            throw ValidationException::withMessages([
                'dependency_ids' => __('A task cannot depend on itself.'),
            ]);
        }

        $validTasks = Task::query()
            ->where('project_id', $project->id)
            ->whereIn('id', $ids)
            ->get();

        if ($validTasks->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'dependency_ids' => __('Dependencies must belong to the same project.'),
            ]);
        }

        if ($currentTask !== null) {
            foreach ($validTasks as $depTask) {
                if ($depTask->dependencies()->where('depends_on_task_id', $currentTask->id)->exists()) {
                    throw ValidationException::withMessages([
                        'dependency_ids' => __('Circular dependency detected with ":title".', ['title' => $depTask->title]),
                    ]);
                }
            }
        }

        return $ids;
    }

    /**
     * @param  array<int, int>  $dependencyIds
     */
    private function hasOpenInIds(array $dependencyIds): bool
    {
        if ($dependencyIds === []) {
            return false;
        }

        return Task::query()
            ->whereIn('id', $dependencyIds)
            ->where('status', '!=', TaskStatus::Completed)
            ->exists();
    }

    /**
     * @param  array<int, int>  $assigneeIds
     */
    private function notifyAssignees(Task $task, User $actor, array $assigneeIds): void
    {
        if ($assigneeIds === []) {
            return;
        }

        $assignees = User::query()
            ->whereIn('id', $assigneeIds)
            ->where('id', '!=', $actor->id)
            ->get();

        foreach ($assignees as $assignee) {
            $assignee->notify(new TaskAssignedNotification($task, $actor));
        }
    }
}
