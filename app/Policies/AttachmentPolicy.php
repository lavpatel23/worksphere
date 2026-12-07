<?php

namespace App\Policies;

use App\Enums\WorkspaceRole;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AttachmentPolicy
{
    public function view(User $user, Attachment $attachment): bool
    {
        $attachment->loadMissing('attachable');

        $attachable = $attachment->attachable;
        if ($attachable === null) {
            return false;
        }

        if ($attachable instanceof Task) {
            $attachable->loadMissing('project.workspace');
        } elseif ($attachable instanceof Project) {
            $attachable->loadMissing('workspace');
        }

        return $user->can('view', $attachable);
    }

    public function create(User $user, Model $attachable): bool
    {
        return $user->can('view', $attachable);
    }

    public function delete(User $user, Attachment $attachment): bool
    {
        $attachment->loadMissing('workspace');

        if (! $user->belongsToWorkspace($attachment->workspace)) {
            return false;
        }

        if ((int) $attachment->uploaded_by === (int) $user->id) {
            return true;
        }

        return $user->hasWorkspaceRole(
            $attachment->workspace,
            WorkspaceRole::Owner,
            WorkspaceRole::Admin,
            WorkspaceRole::ProjectManager,
        );
    }
}
