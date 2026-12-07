<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\DestroyWorkspaceRequest;
use App\Http\Requests\Workspace\StoreWorkspaceRequest;
use App\Http\Requests\Workspace\TransferWorkspaceOwnershipRequest;
use App\Http\Requests\Workspace\UpdateWorkspaceRequest;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Workspace\WorkspaceService;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function __construct(
        private readonly WorkspaceService $workspaceService,
    ) {}

    /**
     * Display a listing of all workspaces the authenticated user belongs to.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $workspaces = $user->workspaces()
            ->withCount('members')
            ->orderBy('workspaces.name')
            ->get();

        return view('workspaces.index', [
            'workspaces' => $workspaces,
            'currentWorkspaceId' => $user->current_workspace_id,
        ]);
    }

    /**
     * Show the form for creating a new workspace.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Workspace::class);

        return view('workspaces.create', [
            'timezones' => DateTimeZone::listIdentifiers(),
            'defaultTimezone' => $request->user()->timezone ?: 'UTC',
        ]);
    }

    /**
     * Store a newly created workspace and switch active context to it.
     */
    public function store(StoreWorkspaceRequest $request): RedirectResponse
    {
        $workspace = $this->workspaceService->createWorkspace(
            $request->user(),
            $request->safe()->except('logo'),
            $request->file('logo'),
        );

        return redirect()
            ->route('workspaces.show', $workspace)
            ->with('status', __('Workspace ":name" created successfully.', ['name' => $workspace->name]));
    }

    /**
     * Display the workspace-scoped dashboard.
     */
    public function show(Request $request, Workspace $workspace): View
    {
        Gate::authorize('view', $workspace);

        $workspace->load(['owner', 'members' => fn ($query) => $query->orderBy('users.name')->limit(6)]);
        $workspace->loadCount(['members', 'projects']);

        return view('workspaces.show', [
            'workspace' => $workspace,
            'role' => $request->user()->workspaceRole($workspace),
            'settings' => $workspace->effectiveSettings(),
        ]);
    }

    /**
     * Show the workspace settings and danger-zone management screen.
     */
    public function edit(Request $request, Workspace $workspace): View
    {
        Gate::authorize('update', $workspace);

        $workspace->load('members');

        $transferCandidates = $workspace->members
            ->filter(fn (User $member): bool => (int) $member->id !== (int) $workspace->owner_id)
            ->values();

        return view('workspaces.edit', [
            'workspace' => $workspace,
            'role' => $request->user()->workspaceRole($workspace),
            'settings' => $workspace->effectiveSettings(),
            'timezones' => DateTimeZone::listIdentifiers(),
            'transferCandidates' => $transferCandidates,
        ]);
    }

    /**
     * Update workspace profile and settings.
     */
    public function update(UpdateWorkspaceRequest $request, Workspace $workspace): RedirectResponse
    {
        $this->workspaceService->updateWorkspace(
            $workspace,
            [
                ...$request->safe()->except(['logo', 'allow_pm_invitations']),
                'allow_pm_invitations' => $request->boolean('allow_pm_invitations'),
            ],
            $request->file('logo'),
        );

        return redirect()
            ->route('workspaces.edit', $workspace)
            ->with('status', __('Workspace settings updated successfully.'));
    }

    /**
     * Remove the workspace logo.
     */
    public function destroyLogo(Workspace $workspace): RedirectResponse
    {
        Gate::authorize('update', $workspace);

        $this->workspaceService->removeLogo($workspace);

        return redirect()
            ->route('workspaces.edit', $workspace)
            ->with('status', __('Workspace logo removed.'));
    }

    /**
     * Switch the authenticated user's active workspace context.
     */
    public function switch(Request $request, Workspace $workspace): RedirectResponse
    {
        Gate::authorize('view', $workspace);

        $this->workspaceService->switchWorkspace($request->user(), $workspace);

        return redirect()
            ->route('workspaces.show', $workspace)
            ->with('status', __('Switched active workspace to ":name".', ['name' => $workspace->name]));
    }

    /**
     * Transfer workspace ownership to another existing workspace member.
     */
    public function transferOwnership(TransferWorkspaceOwnershipRequest $request, Workspace $workspace): RedirectResponse
    {
        $newOwner = User::query()->findOrFail($request->integer('new_owner_id'));

        $this->workspaceService->transferOwnership($workspace, $request->user(), $newOwner);

        return redirect()
            ->route('workspaces.show', $workspace)
            ->with('status', __('Workspace ownership transferred to :name.', ['name' => $newOwner->name]));
    }

    /**
     * Delete the specified workspace after exact-name confirmation.
     */
    public function destroy(DestroyWorkspaceRequest $request, Workspace $workspace): RedirectResponse
    {
        $name = $workspace->name;

        $this->workspaceService->deleteWorkspace($workspace, $request->user());

        return redirect()
            ->route('workspaces.index')
            ->with('status', __('Workspace ":name" has been deleted.', ['name' => $name]));
    }
}
