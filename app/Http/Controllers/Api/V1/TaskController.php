<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Resources\Api\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Models\Workspace;
use App\Services\Task\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request, Workspace $workspace, Project $project): AnonymousResourceCollection
    {
        $project->setRelation('workspace', $workspace);
        Gate::authorize('viewAny', [Task::class, $project]);

        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);

        $query = Task::query()
            ->where('workspace_id', $workspace->id)
            ->where('project_id', $project->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->input('status')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', (string) $request->input('priority')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $search = '%'.trim((string) $request->input('search')).'%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $search)->orWhere('description', 'like', $search));
            })
            ->with(['project', 'assignees', 'labels'])
            ->withCount('comments')
            ->orderBy('sort_order')
            ->orderBy('id');

        return TaskResource::collection($query->paginate($perPage));
    }

    public function store(
        StoreTaskRequest $request,
        Workspace $workspace,
        Project $project,
        TaskService $taskService,
    ): JsonResponse {
        $project->setRelation('workspace', $workspace);

        $task = $taskService->createTask(
            project: $project,
            actor: $request->user(),
            data: $request->validated(),
        );

        $task->load(['project', 'assignees', 'labels'])->loadCount('comments');

        return response()->json([
            'message' => 'Task created successfully.',
            'data' => TaskResource::make($task),
        ], 201);
    }

    public function show(Workspace $workspace, Project $project, Task $task): JsonResponse
    {
        $project->setRelation('workspace', $workspace);
        $task->setRelation('project', $project);

        Gate::authorize('view', $task);

        $task->load(['project', 'assignees', 'labels'])->loadCount('comments');

        return response()->json([
            'data' => TaskResource::make($task),
        ]);
    }

    public function update(
        UpdateTaskRequest $request,
        Workspace $workspace,
        Project $project,
        Task $task,
        TaskService $taskService,
    ): JsonResponse {
        $project->setRelation('workspace', $workspace);
        $task->setRelation('project', $project);

        $updated = $taskService->updateTask(
            task: $task,
            actor: $request->user(),
            data: $request->validated(),
        );

        $updated->load(['project', 'assignees', 'labels'])->loadCount('comments');

        return response()->json([
            'message' => 'Task updated successfully.',
            'data' => TaskResource::make($updated),
        ]);
    }

    public function updateStatus(
        Request $request,
        Workspace $workspace,
        Project $project,
        Task $task,
        TaskService $taskService,
    ): JsonResponse {
        $project->setRelation('workspace', $workspace);
        $task->setRelation('project', $project);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $moved = $taskService->moveTask(
            task: $task,
            actor: $request->user(),
            newStatus: TaskStatus::from($validated['status']),
            sortOrder: (int) ($validated['sort_order'] ?? $task->sort_order),
        );

        $moved->load(['project', 'assignees', 'labels'])->loadCount('comments');

        return response()->json([
            'message' => 'Task status updated successfully.',
            'data' => TaskResource::make($moved),
        ]);
    }

    public function destroy(
        Request $request,
        Workspace $workspace,
        Project $project,
        Task $task,
        TaskService $taskService,
    ): JsonResponse {
        $project->setRelation('workspace', $workspace);
        $task->setRelation('project', $project);

        $taskService->deleteTask($task, $request->user());

        return response()->json([
            'message' => 'Task deleted successfully.',
        ]);
    }
}
