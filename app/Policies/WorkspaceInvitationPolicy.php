<?php

namespace App\Policies;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;

class WorkspaceInvitationPolicy
{
    /**
     * Determine whether the user can view workspace invitations.
     */
    public function viewAny(User $user, Workspace $workspace): bool
    {
        $role = $user->workspaceRole($workspace);

        if ($role === null || ! $workspace->isActive()) {
            return false;
        }

        if ($role->canManageMembers()) {
            return true;
        }

        return $role === WorkspaceRole::ProjectManager
            && $workspace->effectiveSettings()['allow_pm_invitations'];
    }

    /**
     * Determine whether the user can send an invitation for the target role.
     */
    public function create(User $user, Workspace $workspace, ?WorkspaceRole $targetRole = null): bool
    {
        if (! $workspace->isActive()) {
            return false;
        }

        $actorRole = $user->workspaceRole($workspace);

        if ($actorRole === null) {
            return false;
        }

        if ($targetRole === WorkspaceRole::Owner) {
            return false;
        }

        if ($actorRole === WorkspaceRole::Owner) {
            return true;
        }

        if ($actorRole === WorkspaceRole::Admin) {
            return $targetRole === null || in_array($targetRole, [
                WorkspaceRole::ProjectManager,
                WorkspaceRole::Member,
            ], true);
        }

        if ($actorRole === WorkspaceRole::ProjectManager && $workspace->effectiveSettings()['allow_pm_invitations']) {
            return $targetRole === null || $targetRole === WorkspaceRole::Member;
        }

        return false;
    }

    /**
     * Determine whether the user can resend an invitation.
     */
    public function resend(User $user, WorkspaceInvitation $invitation): bool
    {
        return $invitation->isPending()
            && $this->create($user, $invitation->workspace, $invitation->role);
    }

    /**
     * Determine whether the user can revoke a pending invitation.
     */
    public function revoke(User $user, WorkspaceInvitation $invitation): bool
    {
        return $invitation->isPending()
            && $this->viewAny($user, $invitation->workspace);
    }

    /**
     * Determine whether the authenticated user can accept the invitation.
     */
    public function accept(User $user, WorkspaceInvitation $invitation): bool
    {
        return strtolower($user->email) === strtolower($invitation->email);
    }

    /**
     * Determine whether the authenticated user can reject the invitation.
     */
    public function reject(User $user, WorkspaceInvitation $invitation): bool
    {
        return strtolower($user->email) === strtolower($invitation->email);
    }
}
