<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskCommentMentionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Comment $comment,
        private readonly Task $task,
        private readonly User $mentionedBy,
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
            ->subject("{$this->mentionedBy->name} mentioned you in {$this->task->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$this->mentionedBy->name} mentioned you in a comment on \"{$this->task->title}\":")
            ->line("\"{$this->comment->body}\"")
            ->action('View Discussion', route('workspaces.projects.tasks.show', [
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
        return [
            'type' => 'task_mention',
            'workspace_id' => $this->task->workspace_id,
            'task_id' => $this->task->id,
            'comment_id' => $this->comment->id,
            'mentioned_by' => $this->mentionedBy->name,
            'message' => "{$this->mentionedBy->name} mentioned you on \"{$this->task->title}\".",
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
