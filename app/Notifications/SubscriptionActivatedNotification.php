<?php

namespace App\Notifications;

use App\Models\Plan;
use App\Models\Workspace;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionActivatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Workspace $workspace,
        private readonly Plan $plan,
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
            ->subject("{$this->workspace->name} is now on WorkSphere {$this->plan->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your workspace \"{$this->workspace->name}\" subscription to the {$this->plan->name} plan is now active.")
            ->action('View Billing Dashboard', route('workspaces.billing.index', $this->workspace));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'subscription_activated',
            'workspace_id' => $this->workspace->id,
            'plan_slug' => $this->plan->slug,
            'message' => "{$this->workspace->name} upgraded to {$this->plan->name}.",
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
