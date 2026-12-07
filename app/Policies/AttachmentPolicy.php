<?php

namespace App\Policies;

use App\Enums\WorkspaceRole;
use App\Models\Attachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AttachmentPolicy
{
    public function view(User $user, Attachment $attachment): bool
    {
        $attachment->loadMissing('attachable');

        if ($attachment->attachable === null) {
            return false;
        }

        return $user->can('view', $attachment->attachable);
    }

    public function create(User $user, Model $attachable): bool
    {
        return $user->can('view', $attachable);
    }

    public function delete(User $user, Attachment $attachment): bool
    {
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
