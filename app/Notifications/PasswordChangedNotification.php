<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $ipAddress,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your WorkSphere password was changed')
            ->greeting("Hello {$notifiable->name},")
            ->line('Your WorkSphere account password was recently updated.')
            ->line("Originating IP address: {$this->ipAddress}")
            ->line('If you made this change, no further action is required.')
            ->line('If you did not authorize this change, please reset your password immediately.');
    }
}
