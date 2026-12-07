<?php

namespace App\Http\Controllers\Workspace;

use App\Enums\WorkspaceRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\UpdateWorkspaceMemberRoleRequest;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Workspace\WorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WorkspaceMemberController extends Controller
{
    public function __construct(
        private readonly WorkspaceService $workspaceService,
    ) {}

    /**
     * Display the workspace members directory and role management screen.
     */
    public function index(Request $request, Workspace $workspace): View
    {
        Gate::authorize('view', $workspace);

        return view('workspaces.members', [
            'workspace' => $workspace,
            'role' => $request->user()->workspaceRole($workspace),
        ]);
    }

    /**
     * Update a member's workspace-scoped role.
     */
    public function update(
        UpdateWorkspaceMemberRoleRequest $request,
        Workspace $workspace,
        User $member,
    ): RedirectResponse {
        $newRole = WorkspaceRole::from($request->validated('role'));

        $this->workspaceService->updateMemberRole($workspace, $request->user(), $member, $newRole);

        return redirect()
            ->route('workspaces.members.index', $workspace)
            ->with('status', __('Updated :name\'s role to :role.', [
                'name' => $member->name,
                'role' => $newRole->label(),
            ]));
    }

    /**
     * Remove a member from the workspace.
     */
    public function destroy(Request $request, Workspace $workspace, User $member): RedirectResponse
    {
        Gate::authorize('manageMembers', $workspace);

        $this->workspaceService->removeMember($workspace, $request->user(), $member);

        return redirect()
            ->route('workspaces.members.index', $workspace)
            ->with('status', __(':name has been removed from the workspace.', ['name' => $member->name]));
    }

    /**
     * Allow the authenticated user to leave the workspace.
     */
    public function leave(Request $request, Workspace $workspace): RedirectResponse
    {
        Gate::authorize('view', $workspace);

        $this->workspaceService->leaveWorkspace($workspace, $request->user());

        return redirect()
            ->route('workspaces.index')
            ->with('status', __('You have left ":name".', ['name' => $workspace->name]));
    }
}
