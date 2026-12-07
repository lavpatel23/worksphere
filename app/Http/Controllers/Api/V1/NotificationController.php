<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\NotificationResource;
use App\Services\Cache\WorkspaceCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function index(Request $request, WorkspaceCacheService $cache): AnonymousResourceCollection
    {
        $user = $request->user();
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);

        $notifications = $user->notifications()
            ->when($request->boolean('unread_only'), fn ($q) => $q->whereNull('read_at'))
            ->latest()
            ->paginate($perPage);

        return NotificationResource::collection($notifications)->additional([
            'meta' => [
                'unread_count' => $cache->unreadNotificationsCount($user),
            ],
        ]);
    }

    public function markAsRead(
        Request $request,
        string $notificationId,
        WorkspaceCacheService $cache,
    ): JsonResponse {
        $user = $request->user();

        /** @var DatabaseNotification $notification */
        $notification = $user->notifications()->whereKey($notificationId)->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
            $cache->forgetUnreadNotifications($user->id);
        }

        return response()->json([
            'message' => 'Notification marked as read.',
            'data' => NotificationResource::make($notification->refresh()),
        ]);
    }

    public function markAllAsRead(Request $request, WorkspaceCacheService $cache): JsonResponse
    {
        $user = $request->user();
        $user->unreadNotifications()->update(['read_at' => now()]);
        $cache->forgetUnreadNotifications($user->id);

        return response()->json([
            'message' => 'All notifications marked as read.',
        ]);
    }
}
