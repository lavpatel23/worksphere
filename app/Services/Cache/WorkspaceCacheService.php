<?php

namespace App\Services\Cache;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Cache;

class WorkspaceCacheService
{
    /**
     * Get cached unread notification count for a user.
     */
    public function unreadNotificationsCount(User $user): int
    {
        return (int) Cache::remember(
            $this->unreadNotificationsKey($user->id),
            now()->addMinutes(5),
            fn (): int => $user->unreadNotifications()->count(),
        );
    }

    public function forgetUnreadNotifications(int $userId): void
    {
        Cache::forget($this->unreadNotificationsKey($userId));
    }

    /**
     * Get cached workspace summary metrics (projects, active/completed/overdue tasks, members).
     *
     * @return array{
     *     projects_count: int,
     *     tasks_total: int,
     *     tasks_completed: int,
     *     tasks_overdue: int,
     *     members_count: int
     * }
     */
    public function workspaceSummary(Workspace $workspace): array
    {
        return Cache::remember(
            $this->workspaceSummaryKey($workspace->id),
            now()->addMinutes(10),
            function () use ($workspace): array {
                return [
                    'projects_count' => Project::query()->forWorkspace($workspace)->notArchived()->count(),
                    'tasks_total' => Task::query()->forWorkspace($workspace)->count(),
                    'tasks_completed' => Task::query()->forWorkspace($workspace)->where('status', TaskStatus::Completed)->count(),
                    'tasks_overdue' => Task::query()->forWorkspace($workspace)->overdue()->count(),
                    'members_count' => $workspace->members()->count(),
                ];
            },
        );
    }

    public function forgetWorkspaceSummary(int $workspaceId): void
    {
        Cache::forget($this->workspaceSummaryKey($workspaceId));
    }

    private function unreadNotificationsKey(int $userId): string
    {
        return "user:{$userId}:unread_notifications_count";
    }

    private function workspaceSummaryKey(int $workspaceId): string
    {
        return "workspace:{$workspaceId}:summary";
    }
}
