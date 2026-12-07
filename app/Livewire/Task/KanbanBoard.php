<?php

namespace App\Livewire\Task;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Services\Task\TaskService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class KanbanBoard extends Component
{
    #[Locked]
    public int $projectId;

    #[Locked]
    public int $workspaceId;

    public string $search = '';

    public string $priorityFilter = '';

    public string $assigneeFilter = '';

    public bool $showQuickCreate = false;

    public string $quickTitle = '';

    public string $quickStatus = 'todo';

    public string $quickPriority = 'medium';

    public string $quickDueDate = '';

    public function mount(Project $project): void
    {
        $project->loadMissing('workspace');
        Gate::authorize('view', $project);
        $this->projectId = $project->id;
        $this->workspaceId = $project->workspace_id;
    }

    #[On('echo-private:workspace.{workspaceId},TaskStatusBroadcasted')]
    public function handleBroadcastedTaskStatus(): void
    {
        unset($this->columns, $this->project);
    }

    #[Computed]
    public function project(): Project
    {
        return Project::query()
            ->with([
                'workspace.memberships' => fn ($q) => $q->where('user_id', Auth::id()),
                'milestones',
            ])
            ->findOrFail($this->projectId);
    }

    #[Computed]
    public function canManageTasks(): bool
    {
        return Gate::allows('update', $this->project);
    }

    /**
     * @return Collection<string, Collection<int, Task>>
     */
    #[Computed]
    public function columns(): Collection
    {
        $tasks = Task::query()
            ->forWorkspace($this->project->workspace_id)
            ->where('project_id', $this->projectId)
            ->with(['project.workspace', 'assignees', 'labels', 'milestone', 'dependencies'])
            ->withCount(['comments', 'attachments'])
            ->search($this->search)
            ->when($this->priorityFilter !== '', fn ($q) => $q->where('priority', $this->priorityFilter))
            ->when($this->assigneeFilter !== '', fn ($q) => $q->assignedTo((int) $this->assigneeFilter))
            ->orderBy('sort_order')
            ->orderBy('task_number')
            ->get()
            ->groupBy(fn (Task $task): string => $task->status->value);

        return collect(TaskStatus::cases())
            ->mapWithKeys(fn (TaskStatus $status): array => [
                $status->value => $tasks->get($status->value, collect()),
            ]);
    }

    #[Computed]
    public function workspaceMembers(): Collection
    {
        return $this->project->workspace->members()->orderBy('users.name')->get();
    }

    /**
     * Persist drag-and-drop or quick-select task status changes safely.
     */
    public function moveTask(int $taskId, string $targetStatus, int $sortOrder, TaskService $taskService): void
    {
        $task = Task::query()
            ->forWorkspace($this->project->workspace_id)
            ->where('project_id', $this->projectId)
            ->findOrFail($taskId);

        $status = TaskStatus::from($targetStatus);

        try {
            $taskService->moveTask($task, Auth::user(), $status, $sortOrder);
            unset($this->columns, $this->project);
            $this->dispatch('toast', type: 'success', message: __('Moved ":title" to :status.', [
                'title' => $task->title,
                'status' => $status->label(),
            ]));
        } catch (ValidationException $exception) {
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function quickCreateTask(TaskService $taskService): void
    {
        $project = $this->project;
        Gate::authorize('create', [Task::class, $project]);

        $validated = $this->validate([
            'quickTitle' => ['required', 'string', 'min:2', 'max:200'],
            'quickStatus' => ['required', Rule::enum(TaskStatus::class)],
            'quickPriority' => ['required', Rule::enum(TaskPriority::class)],
            'quickDueDate' => ['nullable', 'date'],
        ]);

        $taskService->createTask($project, Auth::user(), [
            'title' => $validated['quickTitle'],
            'status' => $validated['quickStatus'],
            'priority' => $validated['quickPriority'],
            'due_date' => $validated['quickDueDate'] ?: null,
        ]);

        $this->reset(['quickTitle', 'quickDueDate', 'showQuickCreate']);
        $this->quickStatus = TaskStatus::Todo->value;
        $this->quickPriority = TaskPriority::Medium->value;
        unset($this->columns, $this->project);

        $this->dispatch('toast', type: 'success', message: __('Task created.'));
    }

    public function createWorkspaceLabel(string $name, string $color, TaskService $taskService): void
    {
        $taskService->createLabel($this->project->workspace, $name, $color);
    }

    public function render(): View
    {
        return view('livewire.task.kanban-board', [
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
        ]);
    }
}
