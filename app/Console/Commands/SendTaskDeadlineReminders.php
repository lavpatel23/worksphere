<?php

namespace App\Console\Commands;

use App\Enums\TaskStatus;
use App\Jobs\NotifyTaskAssigneesOfDeadline;
use App\Models\Task;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;

class SendTaskDeadlineReminders extends Command
{
    protected $signature = 'worksphere:send-task-reminders';

    protected $description = 'Queue batched deadline-approaching and overdue task reminder notifications';

    public function handle(): int
    {
        $todayKey = today()->toDateString();
        $jobs = [];

        $approachingTasks = Task::query()
            ->where('status', '!=', TaskStatus::Completed)
            ->whereDate('due_date', today()->addDay())
            ->whereHas('assignees')
            ->get(['id']);

        foreach ($approachingTasks as $task) {
            if (Cache::add("task-reminder:approaching:{$task->id}:{$todayKey}", true, now()->endOfDay())) {
                $jobs[] = new NotifyTaskAssigneesOfDeadline($task->id, 'approaching');
            }
        }

        $overdueTasks = Task::query()
            ->overdue()
            ->whereHas('assignees')
            ->get(['id']);

        foreach ($overdueTasks as $task) {
            if (Cache::add("task-reminder:overdue:{$task->id}:{$todayKey}", true, now()->endOfDay())) {
                $jobs[] = new NotifyTaskAssigneesOfDeadline($task->id, 'overdue');
            }
        }

        if ($jobs !== []) {
            Bus::batch($jobs)
                ->name('Task Deadline Reminders')
                ->allowFailures()
                ->dispatch();
        }

        $count = count($jobs);
        $this->info("Dispatched {$count} task deadline reminder job(s).");

        return self::SUCCESS;
    }
}
