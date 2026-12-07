<?php

namespace App\Notifications;

use App\Models\Project;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProjectAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Project $project,
        private readonly User $assignedBy,
        private readonly string $assignmentRole = 'member',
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
        $roleLabel = $this->assignmentRole === 'manager' ? 'Project Manager' : 'Project Member';

        return (new MailMessage)
            ->subject("Assigned to project {$this->project->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$this->assignedBy->name} assigned you as {$roleLabel} on project \"{$this->project->name}\" in {$this->project->workspace->name}.")
            ->action('Open Project', route('workspaces.projects.show', [
                'workspace' => $this->project->workspace,
                'project' => $this->project,
            ]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'project_assigned',
            'workspace_id' => $this->project->workspace_id,
            'project_id' => $this->project->id,
            'project_name' => $this->project->name,
            'assignment_role' => $this->assignmentRole,
            'assigned_by' => $this->assignedBy->name,
            'message' => "{$this->assignedBy->name} assigned you to {$this->project->name}.",
        ];
    }
}
