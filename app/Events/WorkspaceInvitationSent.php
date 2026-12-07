<?php

namespace App\Events;

use App\Models\WorkspaceInvitation;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WorkspaceInvitationSent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly WorkspaceInvitation $invitation,
        public readonly string $plainToken,
    ) {}
}
