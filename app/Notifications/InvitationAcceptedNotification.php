<?php

namespace App\Notifications;

use App\Models\User;
use App\Models\WorkspaceInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvitationAcceptedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly WorkspaceInvitation $invitation,
        private readonly User $acceptedUser,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $workspace = $this->invitation->workspace;

        return (new MailMessage)
            ->subject("{$this->acceptedUser->name} joined {$workspace->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$this->acceptedUser->name} ({$this->acceptedUser->email}) accepted your invitation to join {$workspace->name} as {$this->invitation->role->label()}.")
            ->action('View Team Members', route('workspaces.members.index', $workspace));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'invitation_accepted',
            'invitation_id' => $this->invitation->id,
            'workspace_id' => $this->invitation->workspace_id,
            'workspace_name' => $this->invitation->workspace->name,
            'accepted_user_id' => $this->acceptedUser->id,
            'accepted_user_name' => $this->acceptedUser->name,
            'role' => $this->invitation->role->label(),
            'message' => "{$this->acceptedUser->name} accepted your invitation to join {$this->invitation->workspace->name}.",
        ];
    }
}
