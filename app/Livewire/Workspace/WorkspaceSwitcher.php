<?php

namespace App\Livewire\Workspace;

use App\Enums\WorkspaceRole;
use App\Models\Workspace;
use App\Services\Workspace\WorkspaceService;
use App\Support\WorkspaceContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class WorkspaceSwitcher extends Component
{
    /**
     * @return Collection<int, Workspace>
     */
    #[Computed]
    public function workspaces(): Collection
    {
        return Auth::user()
            ->workspaces()
            ->active()
            ->orderBy('workspaces.name')
            ->get();
    }

    #[Computed]
    public function activeWorkspace(): ?Workspace
    {
        $context = app(WorkspaceContext::class);

        if ($context->hasWorkspace()) {
            return $context->get();
        }

        $currentId = session('current_workspace_id') ?? Auth::user()->current_workspace_id;

        if ($currentId !== null) {
            return $this->workspaces->firstWhere('id', $currentId);
        }

        return $this->workspaces->first();
    }

    #[Computed]
    public function activeRole(): ?WorkspaceRole
    {
        $context = app(WorkspaceContext::class);

        if ($context->hasWorkspace() && $context->role() !== null) {
            return $context->role();
        }

        $workspace = $this->activeWorkspace;

        if ($workspace === null) {
            return null;
        }

        return $this->workspaces->firstWhere('id', $workspace->id)?->membership?->role
            ?? Auth::user()->workspaceRole($workspace);
    }

    /**
     * Switch the user's active workspace and redirect to that workspace's dashboard.
     */
    public function selectWorkspace(int $workspaceId, WorkspaceService $workspaceService): void
    {
        $workspace = Workspace::query()->findOrFail($workspaceId);

        $workspaceService->switchWorkspace(Auth::user(), $workspace);

        $this->redirectRoute('workspaces.show', ['workspace' => $workspace]);
    }

    public function render(): View
    {
        return view('livewire.workspace.workspace-switcher');
    }
}
