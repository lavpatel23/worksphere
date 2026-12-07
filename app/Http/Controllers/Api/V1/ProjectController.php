<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\Api\ProjectResource;
use App\Models\Project;
use App\Models\Workspace;
use App\Services\Project\ProjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    public function index(Request $request, Workspace $workspace): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', [Project::class, $workspace]);

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $archived = $request->boolean('archived', false);

        $query = Project::query()
            ->forWorkspace($workspace)
            ->visibleTo($request->user(), $workspace)
            ->when($archived, fn ($q) => $q->archived(), fn ($q) => $q->notArchived())
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->input('status')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', (string) $request->input('priority')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $search = '%'.trim((string) $request->input('search')).'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $search)->orWhere('code', 'like', $search));
            })
            ->with(['projectManager'])
            ->withProgressCounts()
            ->withCount('members')
            ->latest('created_at');

        return ProjectResource::collection($query->paginate($perPage));
    }

    public function store(
        StoreProjectRequest $request,
        Workspace $workspace,
        ProjectService $projectService,
    ): JsonResponse {
        $project = $projectService->createProject(
            workspace: $workspace,
            actor: $request->user(),
            data: $request->validated(),
        );

        $project->load(['projectManager', 'milestones', 'tasks'])->loadCount(['tasks', 'members']);

        return response()->json([
            'message' => 'Project created successfully.',
            'data' => ProjectResource::make($project),
        ], 201);
    }

    public function show(Workspace $workspace, Project $project): JsonResponse
    {
        $project->setRelation('workspace', $workspace);
        Gate::authorize('view', $project);

        $project->load(['projectManager', 'milestones', 'tasks'])->loadCount(['tasks', 'members']);

        return response()->json([
            'data' => ProjectResource::make($project),
        ]);
    }

    public function update(
        UpdateProjectRequest $request,
        Workspace $workspace,
        Project $project,
        ProjectService $projectService,
    ): JsonResponse {
        $project->setRelation('workspace', $workspace);

        $updated = $projectService->updateProject(
            project: $project,
            actor: $request->user(),
            data: $request->validated(),
        );

        $updated->load(['projectManager', 'milestones', 'tasks'])->loadCount(['tasks', 'members']);

        return response()->json([
            'message' => 'Project updated successfully.',
            'data' => ProjectResource::make($updated),
        ]);
    }

    public function destroy(Workspace $workspace, Project $project, ProjectService $projectService): JsonResponse
    {
        $project->setRelation('workspace', $workspace);
        Gate::authorize('delete', $project);

        $projectService->deleteProject($project);

        return response()->json([
            'message' => 'Project deleted successfully.',
        ]);
    }

    public function archive(Workspace $workspace, Project $project, ProjectService $projectService): JsonResponse
    {
        $project->setRelation('workspace', $workspace);
        Gate::authorize('archive', $project);

        $archived = $projectService->archiveProject($project);
        $archived->load(['projectManager', 'milestones', 'tasks'])->loadCount(['tasks', 'members']);

        return response()->json([
            'message' => 'Project archived successfully.',
            'data' => ProjectResource::make($archived),
        ]);
    }

    public function restore(Workspace $workspace, Project $project, ProjectService $projectService): JsonResponse
    {
        $project->setRelation('workspace', $workspace);
        Gate::authorize('restore', $project);

        $restored = $projectService->restoreProject($project);
        $restored->load(['projectManager', 'milestones', 'tasks'])->loadCount(['tasks', 'members']);

        return response()->json([
            'message' => 'Project restored successfully.',
            'data' => ProjectResource::make($restored),
        ]);
    }
}
