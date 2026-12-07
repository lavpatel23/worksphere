<?php

namespace App\Events;

use App\Models\User;
use App\Models\WorkspaceInvitation;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WorkspaceInvitationAccepted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly WorkspaceInvitation $invitation,
        public readonly User $acceptedUser,
    ) {}
}
