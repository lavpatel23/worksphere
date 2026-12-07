<?php

namespace App\Livewire\Workspace;

use App\Enums\InvitationStatus;
use App\Enums\WorkspaceRole;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Services\Workspace\WorkspaceInvitationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class WorkspaceInvitationsPanel extends Component
{
    use WithPagination;

    #[Locked]
    public int $workspaceId;

    public string $email = '';

    public string $role = 'member';

    public int $expiresInDays = 7;

    public string $statusFilter = '';

    public function mount(Workspace $workspace): void
    {
        Gate::authorize('viewAny', [WorkspaceInvitation::class, $workspace]);
        $this->workspaceId = $workspace->id;
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function workspace(): Workspace
    {
        return Workspace::query()->findOrFail($this->workspaceId);
    }

    /**
     * @return array<int, WorkspaceRole>
     */
    #[Computed]
    public function invitableRoles(): array
    {
        $actorRole = Auth::user()->workspaceRole($this->workspace);

        return match ($actorRole) {
            WorkspaceRole::Owner => [
                WorkspaceRole::Admin,
                WorkspaceRole::ProjectManager,
                WorkspaceRole::Member,
            ],
            WorkspaceRole::Admin => [
                WorkspaceRole::ProjectManager,
                WorkspaceRole::Member,
            ],
            WorkspaceRole::ProjectManager => [
                WorkspaceRole::Member,
            ],
            default => [],
        };
    }

    #[Computed]
    public function invitations(): LengthAwarePaginator
    {
        return $this->workspace
            ->invitations()
            ->with(['inviter', 'workspace'])
            ->when($this->statusFilter !== '', function ($query): void {
                $query->where('status', $this->statusFilter);
            })
            ->orderByDesc('created_at')
            ->paginate(8, pageName: 'invitationsPage');
    }

    public function sendInvitation(WorkspaceInvitationService $invitationService): void
    {
        $allowedValues = array_map(
            fn (WorkspaceRole $role): string => $role->value,
            $this->invitableRoles,
        );

        $validated = $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'role' => ['required', 'string', Rule::in($allowedValues)],
            'expiresInDays' => ['required', 'integer', 'min:1', 'max:30'],
        ]);

        $invitationService->sendInvitation(
            $this->workspace,
            Auth::user(),
            $validated['email'],
            WorkspaceRole::from($validated['role']),
            (int) $validated['expiresInDays'],
        );

        $this->reset(['email']);
        $this->role = WorkspaceRole::Member->value;
        $this->expiresInDays = 7;
        unset($this->invitations);

        $this->dispatch('toast', type: 'success', message: __('Invitation sent to :email.', [
            'email' => strtolower(trim($validated['email'])),
        ]));
    }

    public function resend(int $invitationId, WorkspaceInvitationService $invitationService): void
    {
        $invitation = WorkspaceInvitation::query()
            ->forWorkspace($this->workspace)
            ->findOrFail($invitationId);

        $invitationService->resendInvitation($invitation, Auth::user());

        unset($this->invitations);

        $this->dispatch('toast', type: 'success', message: __('Invitation resent to :email.', [
            'email' => $invitation->email,
        ]));
    }

    public function revoke(int $invitationId, WorkspaceInvitationService $invitationService): void
    {
        $invitation = WorkspaceInvitation::query()
            ->forWorkspace($this->workspace)
            ->findOrFail($invitationId);

        $invitationService->revokeInvitation($invitation, Auth::user());

        unset($this->invitations);

        $this->dispatch('toast', type: 'success', message: __('Invitation revoked for :email.', [
            'email' => $invitation->email,
        ]));
    }

    public function render(): View
    {
        return view('livewire.workspace.workspace-invitations-panel', [
            'statuses' => InvitationStatus::cases(),
        ]);
    }
}
