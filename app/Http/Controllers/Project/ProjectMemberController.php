<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\AddProjectMemberRequest;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Project\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ProjectMemberController extends Controller
{
    public function __construct(
        private readonly ProjectService $projectService,
    ) {}

    public function store(AddProjectMemberRequest $request, Workspace $workspace, Project $project): RedirectResponse
    {
        $member = User::query()->findOrFail($request->integer('user_id'));

        $this->projectService->addMember($project, $request->user(), $member);

        return redirect()
            ->route('workspaces.projects.show', [$workspace, $project])
            ->with('status', __(':name added to project.', ['name' => $member->name]));
    }

    public function destroy(Workspace $workspace, Project $project, User $member): RedirectResponse
    {
        Gate::authorize('manageMembers', $project);

        $this->projectService->removeMember($project, $member);

        return redirect()
            ->route('workspaces.projects.show', [$workspace, $project])
            ->with('status', __(':name removed from project.', ['name' => $member->name]));
    }
}
