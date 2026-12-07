<?php

namespace App\Http\Controllers\Project;

use App\Enums\ProjectPriority;
use App\Enums\ProjectProgressMethod;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Models\Project;
use App\Models\Workspace;
use App\Services\Project\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectService $projectService,
    ) {}

    public function index(Workspace $workspace): View
    {
        Gate::authorize('viewAny', [Project::class, $workspace]);

        return view('projects.index', [
            'workspace' => $workspace,
        ]);
    }

    public function create(Request $request, Workspace $workspace): View
    {
        Gate::authorize('create', [Project::class, $workspace]);

        return view('projects.create', [
            'workspace' => $workspace,
            'members' => $workspace->members()->orderBy('users.name')->get(),
            'statuses' => ProjectStatus::cases(),
            'priorities' => ProjectPriority::cases(),
            'visibilities' => ProjectVisibility::cases(),
            'progressMethods' => ProjectProgressMethod::cases(),
            'defaultVisibility' => $workspace->effectiveSettings()['default_project_visibility'],
            'canAssignManager' => $request->user()->can('assignManager', [Project::class, $workspace]),
        ]);
    }

    public function store(StoreProjectRequest $request, Workspace $workspace): RedirectResponse
    {
        $project = $this->projectService->createProject(
            $workspace,
            $request->user(),
            $request->validated(),
        );

        return redirect()
            ->route('workspaces.projects.show', [$workspace, $project])
            ->with('status', __('Project ":name" created successfully.', ['name' => $project->name]));
    }

    public function show(Workspace $workspace, Project $project): View
    {
        $project->load([
            'workspace',
            'creator',
            'projectManager',
            'members' => fn ($q) => $q->orderBy('users.name'),
            'milestones.tasks',
            'tasks',
            'attachments' => fn ($q) => $q->with(['uploader', 'workspace', 'attachable.workspace'])->latest(),
        ]);

        Gate::authorize('view', $project);

        $memberIds = $project->members->pluck('id')->all();
        $availableWorkspaceMembers = $workspace->members()
            ->whereNotIn('users.id', $memberIds)
            ->orderBy('users.name')
            ->get();

        return view('projects.show', [
            'workspace' => $workspace,
            'project' => $project,
            'availableWorkspaceMembers' => $availableWorkspaceMembers,
        ]);
    }

    public function edit(Request $request, Workspace $workspace, Project $project): View
    {
        $project->load(['workspace', 'projectManager']);
        Gate::authorize('update', $project);

        return view('projects.edit', [
            'workspace' => $workspace,
            'project' => $project,
            'members' => $workspace->members()->orderBy('users.name')->get(),
            'statuses' => ProjectStatus::cases(),
            'priorities' => ProjectPriority::cases(),
            'visibilities' => ProjectVisibility::cases(),
            'progressMethods' => ProjectProgressMethod::cases(),
            'canAssignManager' => $request->user()->can('assignManager', [Project::class, $workspace]),
        ]);
    }

    public function update(UpdateProjectRequest $request, Workspace $workspace, Project $project): RedirectResponse
    {
        $this->projectService->updateProject($project, $request->user(), $request->validated());

        return redirect()
            ->route('workspaces.projects.show', [$workspace, $project])
            ->with('status', __('Project ":name" updated.', ['name' => $project->name]));
    }

    public function archive(Workspace $workspace, Project $project): RedirectResponse
    {
        Gate::authorize('archive', $project);

        $this->projectService->archiveProject($project);

        return redirect()
            ->route('workspaces.projects.show', [$workspace, $project])
            ->with('status', __('Project ":name" has been archived.', ['name' => $project->name]));
    }

    public function restore(Workspace $workspace, Project $project): RedirectResponse
    {
        Gate::authorize('restore', $project);

        $this->projectService->restoreProject($project);

        return redirect()
            ->route('workspaces.projects.show', [$workspace, $project])
            ->with('status', __('Project ":name" has been restored.', ['name' => $project->name]));
    }

    public function destroy(Workspace $workspace, Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $name = $project->name;
        $this->projectService->deleteProject($project);

        return redirect()
            ->route('workspaces.projects.index', $workspace)
            ->with('status', __('Project ":name" deleted.', ['name' => $name]));
    }
}
