<?php

namespace App\Livewire\Workspace;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Workspace\WorkspaceService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class WorkspaceMembersTable extends Component
{
    use WithPagination;

    #[Locked]
    public int $workspaceId;

    public string $search = '';

    public string $roleFilter = '';

    public function mount(Workspace $workspace): void
    {
        Gate::authorize('view', $workspace);
        $this->workspaceId = $workspace->id;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function workspace(): Workspace
    {
        return Workspace::query()->findOrFail($this->workspaceId);
    }

    #[Computed]
    public function actorRole(): ?WorkspaceRole
    {
        return Auth::user()->workspaceRole($this->workspace);
    }

    #[Computed]
    public function members(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return $this->workspace
            ->members()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('users.name', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%")
                        ->orWhere('users.job_title', 'like', "%{$search}%");
                });
            })
            ->when($this->roleFilter !== '', function ($query): void {
                $query->where('workspace_user.role', $this->roleFilter);
            })
            ->orderByRaw("CASE workspace_user.role WHEN 'owner' THEN 1 WHEN 'admin' THEN 2 WHEN 'project_manager' THEN 3 ELSE 4 END")
            ->orderBy('users.name')
            ->paginate(10);
    }

    public function updateRole(int $memberId, string $roleValue, WorkspaceService $workspaceService): void
    {
        $workspace = $this->workspace;
        Gate::authorize('manageMembers', $workspace);

        $member = User::query()->findOrFail($memberId);
        $newRole = WorkspaceRole::from($roleValue);

        $workspaceService->updateMemberRole($workspace, Auth::user(), $member, $newRole);

        unset($this->members);

        $this->dispatch('toast', type: 'success', message: __('Updated :name to :role.', [
            'name' => $member->name,
            'role' => $newRole->label(),
        ]));
    }

    public function removeMember(int $memberId, WorkspaceService $workspaceService): void
    {
        $workspace = $this->workspace;
        Gate::authorize('manageMembers', $workspace);

        $member = User::query()->findOrFail($memberId);

        $workspaceService->removeMember($workspace, Auth::user(), $member);

        unset($this->members);

        $this->dispatch('toast', type: 'success', message: __(':name removed from workspace.', [
            'name' => $member->name,
        ]));
    }

    public function render(): View
    {
        return view('livewire.workspace.workspace-members-table', [
            'assignableRoles' => WorkspaceRole::assignableRoles(),
        ]);
    }
}
