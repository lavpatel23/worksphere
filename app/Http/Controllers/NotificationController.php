<?php

namespace App\Http\Controllers;

use App\Services\Cache\WorkspaceCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        private readonly WorkspaceCacheService $cacheService,
    ) {}

    /**
     * Display the authenticated user's notification center.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $request->string('filter')->toString();

        $notifications = $user->notifications()
            ->when($filter === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('notifications.index', [
            'notifications' => $notifications,
            'filter' => $filter,
            'unreadCount' => $this->cacheService->unreadNotificationsCount($user),
        ]);
    }

    /**
     * Mark a single notification owned by the user as read.
     */
    public function markAsRead(Request $request, string $notificationId): RedirectResponse
    {
        /** @var DatabaseNotification $notification */
        $notification = $request->user()
            ->notifications()
            ->where('id', $notificationId)
            ->firstOrFail();

        $notification->markAsRead();
        $this->cacheService->forgetUnreadNotifications($request->user()->id);

        return back()->with('status', __('Notification marked as read.'));
    }

    /**
     * Mark all unread notifications for the authenticated user as read.
     */
    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        $this->cacheService->forgetUnreadNotifications($request->user()->id);

        return back()->with('status', __('All notifications marked as read.'));
    }
}
