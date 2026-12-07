<?php

namespace App\Policies;

use App\Enums\WorkspaceRole;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CommentPolicy
{
    public function create(User $user, Model $commentable): bool
    {
        return $user->can('view', $commentable);
    }

    public function update(User $user, Comment $comment): bool
    {
        return (int) $comment->user_id === (int) $user->id
            && $user->belongsToWorkspace($comment->workspace);
    }

    public function delete(User $user, Comment $comment): bool
    {
        if (! $user->belongsToWorkspace($comment->workspace)) {
            return false;
        }

        if ((int) $comment->user_id === (int) $user->id) {
            return true;
        }

        return $user->hasWorkspaceRole(
            $comment->workspace,
            WorkspaceRole::Owner,
            WorkspaceRole::Admin,
            WorkspaceRole::ProjectManager,
        );
    }
}
