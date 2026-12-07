<?php

namespace App\Jobs;

use App\Enums\InvitationStatus;
use App\Mail\WorkspaceInvitationMail;
use App\Models\WorkspaceInvitation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class SendWorkspaceInvitationEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 60];

    public function __construct(
        public readonly WorkspaceInvitation $invitation,
        public readonly string $plainToken,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $invitation = $this->invitation->fresh(['workspace', 'inviter']);

        if ($invitation === null || $invitation->status !== InvitationStatus::Pending || $invitation->isExpired()) {
            return;
        }

        $signedUrl = URL::temporarySignedRoute(
            'invitations.show',
            $invitation->expires_at,
            ['token' => $this->plainToken],
        );

        Mail::to($invitation->email)->send(new WorkspaceInvitationMail($invitation, $signedUrl));
    }
}
