<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Cache\WorkspaceCacheService;
use Illuminate\Notifications\Events\NotificationSent;

class InvalidateUnreadNotificationsCache
{
    public function __construct(
        private readonly WorkspaceCacheService $cacheService,
    ) {}

    public function handle(NotificationSent $event): void
    {
        if ($event->notifiable instanceof User) {
            $this->cacheService->forgetUnreadNotifications($event->notifiable->id);
        }
    }
}
