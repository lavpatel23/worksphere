<?php

namespace App\Jobs;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Notifications\TaskDeadlineApproachingNotification;
use App\Notifications\TaskOverdueNotification;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NotifyTaskAssigneesOfDeadline implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [30, 120];

    public function __construct(
        public readonly int $taskId,
        public readonly string $reminderType,
    ) {}

    /**
     * Execute the queued deadline reminder job.
     */
    public function handle(): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $task = Task::query()
            ->with(['assignees', 'workspace', 'project'])
            ->find($this->taskId);

        if ($task === null || $task->status === TaskStatus::Completed || $task->assignees->isEmpty()) {
            return;
        }

        $notification = $this->reminderType === 'overdue'
            ? new TaskOverdueNotification($task)
            : new TaskDeadlineApproachingNotification($task);

        foreach ($task->assignees as $assignee) {
            if ($assignee->isActive()) {
                $assignee->notify($notification);
            }
        }
    }
}
