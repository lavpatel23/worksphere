<?php

namespace App\Http\Controllers\Task;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskLabel;
use App\Models\Workspace;
use App\Services\Task\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
        private readonly TaskService $taskService,
    ) {}

    public function index(Workspace $workspace, Project $project): View
    {
        $project->load('workspace');
        Gate::authorize('view', $project);

        return view('tasks.index', [
            'workspace' => $workspace,
            'project' => $project,
        ]);
    }

    public function create(Workspace $workspace, Project $project): View
    {
        $project->load(['workspace', 'milestones', 'tasks']);
        Gate::authorize('create', [Task::class, $project]);

        return view('tasks.create', [
            'workspace' => $workspace,
            'project' => $project,
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
            'members' => $workspace->members()->orderBy('users.name')->get(),
            'labels' => TaskLabel::query()->forWorkspace($workspace)->orderBy('name')->get(),
            'milestones' => $project->milestones()->orderBy('due_date')->get(),
            'existingTasks' => $project->tasks()->orderBy('task_number')->get(),
        ]);
    }

    public function store(StoreTaskRequest $request, Workspace $workspace, Project $project): RedirectResponse
    {
        $task = $this->taskService->createTask($project, $request->user(), $request->validated());

        return redirect()
            ->route('workspaces.projects.tasks.show', [$workspace, $project, $task])
            ->with('status', __('Task ":title" created.', ['title' => $task->title]));
    }

    public function show(Workspace $workspace, Project $project, Task $task): View
    {
        $task->load([
            'project.workspace',
            'milestone',
            'creator',
            'assignees',
            'labels',
            'dependencies.project',
            'activityLogs' => fn ($q) => $q->with('actor')->latest('created_at')->limit(20),
        ]);

        Gate::authorize('view', $task);

        return view('tasks.show', [
            'workspace' => $workspace,
            'project' => $project,
            'task' => $task,
            'statuses' => TaskStatus::cases(),
        ]);
    }

    public function edit(Workspace $workspace, Project $project, Task $task): View
    {
        $task->load(['project.workspace', 'assignees', 'labels', 'dependencies']);
        Gate::authorize('update', $task);

        return view('tasks.edit', [
            'workspace' => $workspace,
            'project' => $project,
            'task' => $task,
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
            'members' => $workspace->members()->orderBy('users.name')->get(),
            'labels' => TaskLabel::query()->forWorkspace($workspace)->orderBy('name')->get(),
            'milestones' => $project->milestones()->orderBy('due_date')->get(),
            'existingTasks' => $project->tasks()->where('id', '!=', $task->id)->orderBy('task_number')->get(),
        ]);
    }

    public function update(UpdateTaskRequest $request, Workspace $workspace, Project $project, Task $task): RedirectResponse
    {
        $this->taskService->updateTask($task, $request->user(), $request->validated());

        return redirect()
            ->route('workspaces.projects.tasks.show', [$workspace, $project, $task])
            ->with('status', __('Task ":title" updated.', ['title' => $task->title]));
    }

    public function updateStatus(Request $request, Workspace $workspace, Project $project, Task $task): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(TaskStatus::class)],
        ]);

        $this->taskService->moveTask(
            $task,
            $request->user(),
            TaskStatus::from($validated['status']),
        );

        return redirect()
            ->route('workspaces.projects.tasks.show', [$workspace, $project, $task])
            ->with('status', __('Task status updated.'));
    }

    public function destroy(Request $request, Workspace $workspace, Project $project, Task $task): RedirectResponse
    {
        $this->taskService->deleteTask($task, $request->user());

        return redirect()
            ->route('workspaces.projects.tasks.index', [$workspace, $project])
            ->with('status', __('Task deleted.'));
    }
}
