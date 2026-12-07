<?php

namespace App\Policies;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;

class WorkspacePolicy
{
    /**
     * Determine whether the user can view the workspace directory.
     */
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    /**
     * Determine whether the user can view the workspace.
     */
    public function view(User $user, Workspace $workspace): bool
    {
        return $user->belongsToWorkspace($workspace);
    }

    /**
     * Determine whether the user can create a new workspace.
     */
    public function create(User $user): bool
    {
        return $user->isActive() && $user->hasVerifiedEmail();
    }

    /**
     * Determine whether the user can update workspace details or settings.
     */
    public function update(User $user, Workspace $workspace): bool
    {
        return $workspace->isActive()
            && $user->hasWorkspaceRole($workspace, WorkspaceRole::Owner, WorkspaceRole::Admin);
    }

    /**
     * Determine whether the user can manage workspace members.
     */
    public function manageMembers(User $user, Workspace $workspace): bool
    {
        return $workspace->isActive()
            && $user->hasWorkspaceRole($workspace, WorkspaceRole::Owner, WorkspaceRole::Admin);
    }

    /**
     * Determine whether the user can assign a specific workspace role.
     * Only owners can assign Admin roles; Admins can assign ProjectManager or Member.
     */
    public function assignRole(User $user, Workspace $workspace, WorkspaceRole $targetRole): bool
    {
        if (! $workspace->isActive()) {
            return false;
        }

        $actorRole = $user->workspaceRole($workspace);

        if ($actorRole === WorkspaceRole::Owner) {
            return $targetRole !== WorkspaceRole::Owner;
        }

        if ($actorRole === WorkspaceRole::Admin) {
            return in_array($targetRole, [WorkspaceRole::ProjectManager, WorkspaceRole::Member], true);
        }

        return false;
    }

    /**
     * Determine whether the user can manage billing and subscriptions.
     */
    public function manageBilling(User $user, Workspace $workspace): bool
    {
        return $user->ownsWorkspace($workspace)
            && $user->hasWorkspaceRole($workspace, WorkspaceRole::Owner);
    }

    /**
     * Determine whether the user can transfer workspace ownership.
     */
    public function transferOwnership(User $user, Workspace $workspace): bool
    {
        return $workspace->isActive()
            && $user->ownsWorkspace($workspace)
            && $user->hasWorkspaceRole($workspace, WorkspaceRole::Owner);
    }

    /**
     * Determine whether the user can delete the workspace.
     */
    public function delete(User $user, Workspace $workspace): bool
    {
        return $user->ownsWorkspace($workspace)
            && $user->hasWorkspaceRole($workspace, WorkspaceRole::Owner);
    }
}
