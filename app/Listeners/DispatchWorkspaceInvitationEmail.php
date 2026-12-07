<?php

namespace App\Listeners;

use App\Events\WorkspaceInvitationSent;
use App\Jobs\SendWorkspaceInvitationEmail;

class DispatchWorkspaceInvitationEmail
{
    /**
     * Handle the invitation sent event by queueing the invitation email job.
     */
    public function handle(WorkspaceInvitationSent $event): void
    {
        SendWorkspaceInvitationEmail::dispatch($event->invitation, $event->plainToken);
    }
}
