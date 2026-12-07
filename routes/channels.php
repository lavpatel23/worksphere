<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function (User $user, int|string $id): bool {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('workspace.{workspaceId}', function (User $user, int|string $workspaceId): bool {
    return $user->workspaces()
        ->where('workspaces.id', (int) $workspaceId)
        ->exists();
});
