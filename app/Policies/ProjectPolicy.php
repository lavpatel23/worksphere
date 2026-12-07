<?php

namespace App\Policies;

use App\Enums\ProjectVisibility;
use App\Enums\WorkspaceRole;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;

class ProjectPolicy
{
    /**
     * Determine whether the user can view the workspace project listing.
     */
    public function viewAny(User $user, Workspace $workspace): bool
    {
        return $user->belongsToWorkspace($workspace);
    }

    /**
     * Determine whether the user can view a specific project.
     */
    public function view(User $user, Project $project): bool
    {
        $role = $user->workspaceRole($project->workspace);

        if ($role === null) {
            return false;
        }

        if (in_array($role, [WorkspaceRole::Owner, WorkspaceRole::Admin], true)) {
            return true;
        }

        if ($project->visibility === ProjectVisibility::Workspace) {
            return true;
        }

        return (int) $project->project_manager_id === (int) $user->id
            || (int) $project->created_by === (int) $user->id
            || $project->hasMember($user);
    }

    /**
     * Determine whether the user can create projects inside the workspace.
     */
    public function create(User $user, Workspace $workspace): bool
    {
        return $workspace->isActive()
            && $user->hasWorkspaceRole(
                $workspace,
                WorkspaceRole::Owner,
                WorkspaceRole::Admin,
                WorkspaceRole::ProjectManager,
            );
    }

    /**
     * Determine whether the user can update project details, archive, or manage members.
     */
    public function update(User $user, Project $project): bool
    {
        if (! $project->workspace->isActive()) {
            return false;
        }

        $role = $user->workspaceRole($project->workspace);

        if (in_array($role, [WorkspaceRole::Owner, WorkspaceRole::Admin], true)) {
            return true;
        }

        if ($role === WorkspaceRole::ProjectManager) {
            return (int) $project->project_manager_id === (int) $user->id
                || (int) $project->created_by === (int) $user->id;
        }

        return false;
    }

    public function manageMembers(User $user, Project $project): bool
    {
        return $this->update($user, $project);
    }

    public function archive(User $user, Project $project): bool
    {
        return $this->update($user, $project);
    }

    public function restore(User $user, Project $project): bool
    {
        return $this->update($user, $project);
    }

    /**
     * Determine whether the user can assign or change a project's Project Manager.
     */
    public function assignManager(User $user, Workspace $workspace): bool
    {
        return $workspace->isActive()
            && $user->hasWorkspaceRole($workspace, WorkspaceRole::Owner, WorkspaceRole::Admin);
    }

    /**
     * Determine whether the user can permanently delete a project.
     */
    public function delete(User $user, Project $project): bool
    {
        return $project->workspace->isActive()
            && $user->hasWorkspaceRole($project->workspace, WorkspaceRole::Owner, WorkspaceRole::Admin);
    }
}
