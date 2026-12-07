<?php

namespace App\Notifications;

use App\Models\Workspace;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionPaymentFailedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Workspace $workspace,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail', 'broadcast'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->error()
            ->subject("Payment failed for {$this->workspace->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("We could not process the latest subscription invoice for \"{$this->workspace->name}\".")
            ->line('Your workspace has a 7-day grace period before paid features revert to the Free tier. Your existing data remains safe.')
            ->action('Update Payment Method', route('workspaces.billing.index', $this->workspace));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'subscription_payment_failed',
            'workspace_id' => $this->workspace->id,
            'message' => "Subscription payment failed for {$this->workspace->name}. Please update your payment method.",
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
