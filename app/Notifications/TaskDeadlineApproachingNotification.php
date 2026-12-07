<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskDeadlineApproachingNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Task $task,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database', 'broadcast'];

        if ($notifiable instanceof User && $notifiable->effectiveNotificationPreferences()['email_notifications']) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->task->loadMissing(['workspace', 'project']);

        return (new MailMessage)
            ->subject("Deadline approaching: {$this->task->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Task \"{$this->task->title}\" in {$this->task->project->name} is due on {$this->task->due_date?->toFormattedDateString()}.")
            ->action('Open Task', route('workspaces.projects.tasks.show', [
                'workspace' => $this->task->workspace,
                'project' => $this->task->project,
                'task' => $this->task,
            ]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->task->loadMissing('project');

        return [
            'type' => 'task_deadline_approaching',
            'workspace_id' => $this->task->workspace_id,
            'project_id' => $this->task->project_id,
            'task_id' => $this->task->id,
            'task_title' => $this->task->title,
            'due_date' => $this->task->due_date?->toDateString(),
            'message' => "Task \"{$this->task->title}\" is due soon ({$this->task->due_date?->format('M j')}).",
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
