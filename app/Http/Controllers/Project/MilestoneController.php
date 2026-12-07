<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreMilestoneRequest;
use App\Http\Requests\Project\UpdateMilestoneRequest;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Workspace;
use App\Services\Project\MilestoneService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class MilestoneController extends Controller
{
    public function __construct(
        private readonly MilestoneService $milestoneService,
    ) {}

    public function store(StoreMilestoneRequest $request, Workspace $workspace, Project $project): RedirectResponse
    {
        $milestone = $this->milestoneService->createMilestone(
            $project,
            $request->user(),
            [
                ...$request->validated(),
                'allow_date_override' => $request->boolean('allow_date_override'),
            ],
        );

        return redirect()
            ->route('workspaces.projects.show', [$workspace, $project])
            ->with('status', __('Milestone ":title" created.', ['title' => $milestone->title]));
    }

    public function update(UpdateMilestoneRequest $request, Workspace $workspace, Project $project, Milestone $milestone): RedirectResponse
    {
        $this->milestoneService->updateMilestone(
            $milestone,
            [
                ...$request->validated(),
                'allow_date_override' => $request->boolean('allow_date_override'),
            ],
        );

        return redirect()
            ->route('workspaces.projects.show', [$workspace, $project])
            ->with('status', __('Milestone ":title" updated.', ['title' => $milestone->title]));
    }

    public function toggle(Workspace $workspace, Project $project, Milestone $milestone): RedirectResponse
    {
        Gate::authorize('update', $milestone);

        $this->milestoneService->toggleCompletion($milestone);

        return redirect()
            ->route('workspaces.projects.show', [$workspace, $project])
            ->with('status', __('Milestone status updated.'));
    }

    public function destroy(Workspace $workspace, Project $project, Milestone $milestone): RedirectResponse
    {
        Gate::authorize('delete', $milestone);

        $this->milestoneService->deleteMilestone($milestone);

        return redirect()
            ->route('workspaces.projects.show', [$workspace, $project])
            ->with('status', __('Milestone deleted.'));
    }
}
