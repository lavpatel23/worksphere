<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user, Project $project): bool
    {
        return $user->can('view', $project);
    }

    public function view(User $user, Task $task): bool
    {
        return $user->can('view', $task->project);
    }

    public function create(User $user, Project $project): bool
    {
        return $user->can('update', $project);
    }

    public function update(User $user, Task $task): bool
    {
        return $user->can('update', $task->project);
    }

    /**
     * Allow project managers/admins/owners or assigned workspace members to update task status.
     */
    public function updateStatus(User $user, Task $task): bool
    {
        if (! $user->can('view', $task->project) || ! $task->project->workspace->isActive()) {
            return false;
        }

        return $user->can('update', $task->project) || $task->isAssignedTo($user);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->can('update', $task->project);
    }
}
