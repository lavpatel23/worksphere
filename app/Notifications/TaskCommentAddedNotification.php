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

class TaskCommentAddedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Comment $comment,
        private readonly Task $task,
        private readonly User $author,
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
            ->subject("New comment on {$this->task->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$this->author->name} commented on \"{$this->task->title}\":")
            ->line("\"{$this->comment->body}\"")
            ->action('Open Discussion', route('workspaces.projects.tasks.show', [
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
            'type' => 'task_comment_added',
            'workspace_id' => $this->task->workspace_id,
            'task_id' => $this->task->id,
            'comment_id' => $this->comment->id,
            'author_name' => $this->author->name,
            'message' => "{$this->author->name} commented on \"{$this->task->title}\".",
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
