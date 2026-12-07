<?php

namespace App\Livewire\Notification;

use App\Services\Cache\WorkspaceCacheService;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class NotificationBell extends Component
{
    #[Computed]
    public function unreadCount(): int
    {
        return app(WorkspaceCacheService::class)->unreadNotificationsCount(Auth::user());
    }

    /**
     * @return Collection<int, DatabaseNotification>
     */
    #[Computed]
    public function recentNotifications(): Collection
    {
        return Auth::user()
            ->notifications()
            ->latest()
            ->limit(5)
            ->get();
    }

    #[On('refresh-notifications')]
    public function refreshNotifications(): void
    {
        app(WorkspaceCacheService::class)->forgetUnreadNotifications((int) Auth::id());
        unset($this->unreadCount, $this->recentNotifications);
    }

    public function markAsRead(string $notificationId, WorkspaceCacheService $cacheService): void
    {
        $notification = Auth::user()
            ->notifications()
            ->where('id', $notificationId)
            ->first();

        if ($notification !== null) {
            $notification->markAsRead();
            $cacheService->forgetUnreadNotifications((int) Auth::id());
        }

        unset($this->unreadCount, $this->recentNotifications);
    }

    public function markAllAsRead(WorkspaceCacheService $cacheService): void
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);
        $cacheService->forgetUnreadNotifications((int) Auth::id());

        unset($this->unreadCount, $this->recentNotifications);
        $this->dispatch('toast', type: 'success', message: __('All notifications marked as read.'));
    }

    public function render(): View
    {
        return view('livewire.notification.notification-bell');
    }
}
