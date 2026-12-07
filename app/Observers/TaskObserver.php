<?php

namespace App\Observers;

use App\Events\TaskStatusBroadcasted;
use App\Models\Task;
use App\Services\Activity\ActivityLogger;
use App\Services\Analytics\WorkspaceAnalyticsService;
use App\Services\Cache\WorkspaceCacheService;
use Illuminate\Support\Facades\Auth;

class TaskObserver
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly WorkspaceCacheService $cacheService,
        private readonly WorkspaceAnalyticsService $analyticsService,
    ) {}

    public function created(Task $task): void
    {
        $this->cacheService->forgetWorkspaceSummary($task->workspace_id);
        $this->analyticsService->forgetCache($task->workspace_id);

        $this->activityLogger->log(
            workspaceId: $task->workspace_id,
            actor: Auth::user(),
            subject: $task,
            event: 'task.created',
            description: "Created task \"{$task->title}\"",
            properties: [
                'status' => $task->status->value,
                'priority' => $task->priority->value,
            ],
        );
    }

    public function updated(Task $task): void
    {
        $this->cacheService->forgetWorkspaceSummary($task->workspace_id);
        $this->analyticsService->forgetCache($task->workspace_id);

        if ($task->wasChanged('status')) {
            $oldStatus = $task->getOriginal('status');
            $oldValue = $oldStatus instanceof \BackedEnum ? $oldStatus->value : (string) $oldStatus;

            $this->activityLogger->log(
                workspaceId: $task->workspace_id,
                actor: Auth::user(),
                subject: $task,
                event: 'task.status_changed',
                description: "Moved task \"{$task->title}\" from {$oldValue} to {$task->status->value}",
                properties: [
                    'old_status' => $oldValue,
                    'new_status' => $task->status->value,
                ],
            );

            event(TaskStatusBroadcasted::fromTask($task));

            return;
        }

        if ($task->wasChanged(['title', 'priority', 'due_date', 'milestone_id'])) {
            $this->activityLogger->log(
                workspaceId: $task->workspace_id,
                actor: Auth::user(),
                subject: $task,
                event: 'task.updated',
                description: "Updated task \"{$task->title}\"",
                properties: [
                    'changed' => array_keys($task->getChanges()),
                ],
            );
        }
    }
}
