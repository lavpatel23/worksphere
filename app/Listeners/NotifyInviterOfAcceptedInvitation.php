<?php

namespace App\Listeners;

use App\Events\WorkspaceInvitationAccepted;
use App\Notifications\InvitationAcceptedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyInviterOfAcceptedInvitation implements ShouldQueue
{
    /**
     * Notify the inviter when their workspace invitation is accepted.
     */
    public function handle(WorkspaceInvitationAccepted $event): void
    {
        $invitation = $event->invitation->loadMissing(['workspace', 'inviter']);
        $inviter = $invitation->inviter;

        if ($inviter === null || ! $inviter->isActive()) {
            return;
        }

        $inviter->notify(new InvitationAcceptedNotification($invitation, $event->acceptedUser));
    }
}
