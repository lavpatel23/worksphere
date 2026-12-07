<?php

namespace App\Services\Analytics;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\Workspace;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class WorkspaceAnalyticsService
{
    /**
     * Compute and cache aggregated workspace analytics metrics (zero N+1 queries).
     *
     * Metric definitions:
     * - active_projects: non-archived projects in Planning, InProgress, or OnHold status.
     * - pending_tasks: tasks whose status is not Completed.
     * - overdue_tasks: non-completed tasks with due_date strictly before today().
     *
     * @return array{
     *     total_projects: int,
     *     active_projects: int,
     *     completed_projects: int,
     *     total_tasks: int,
     *     pending_tasks: int,
     *     overdue_tasks: int,
     *     completed_tasks: int,
     *     team_members_count: int,
     *     task_distribution: array<string, array{label: string, count: int}>,
     *     project_progress: array<int, array{name: string, progress: int, status: string}>
     * }
     */
    public function metrics(Workspace $workspace): array
    {
        return Cache::remember(
            $this->cacheKey($workspace->id),
            now()->addMinutes(5),
            function () use ($workspace): array {
                $projectStats = Project::query()
                    ->forWorkspace($workspace)
                    ->selectRaw('COUNT(*) as total')
                    ->selectRaw('SUM(CASE WHEN archived_at IS NULL AND status IN (?, ?, ?) THEN 1 ELSE 0 END) as active_count', [
                        ProjectStatus::Planning->value,
                        ProjectStatus::InProgress->value,
                        ProjectStatus::OnHold->value,
                    ])
                    ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed_count', [
                        ProjectStatus::Completed->value,
                    ])
                    ->first();

                $taskStatusCounts = Task::query()
                    ->forWorkspace($workspace)
                    ->selectRaw('status, COUNT(*) as aggregate')
                    ->groupBy('status')
                    ->pluck('aggregate', 'status');

                $totalTasks = (int) $taskStatusCounts->sum();
                $completedTasks = (int) ($taskStatusCounts[TaskStatus::Completed->value] ?? 0);
                $pendingTasks = $totalTasks - $completedTasks;
                $overdueTasks = Task::query()->forWorkspace($workspace)->overdue()->count();
                $teamMembersCount = $workspace->members()->count();

                $distribution = [];
                foreach (TaskStatus::cases() as $status) {
                    $distribution[$status->value] = [
                        'label' => $status->label(),
                        'count' => (int) ($taskStatusCounts[$status->value] ?? 0),
                    ];
                }

                $projects = Project::query()
                    ->forWorkspace($workspace)
                    ->notArchived()
                    ->with(['milestones', 'tasks'])
                    ->orderByDesc('updated_at')
                    ->limit(8)
                    ->get();

                $projectProgress = $projects->map(fn (Project $project): array => [
                    'name' => $project->name,
                    'progress' => $project->progress,
                    'status' => $project->status->label(),
                ])->values()->all();

                return [
                    'total_projects' => (int) ($projectStats?->total ?? 0),
                    'active_projects' => (int) ($projectStats?->active_count ?? 0),
                    'completed_projects' => (int) ($projectStats?->completed_count ?? 0),
                    'total_tasks' => $totalTasks,
                    'pending_tasks' => $pendingTasks,
                    'overdue_tasks' => $overdueTasks,
                    'completed_tasks' => $completedTasks,
                    'team_members_count' => $teamMembersCount,
                    'task_distribution' => $distribution,
                    'project_progress' => $projectProgress,
                ];
            },
        );
    }

    /**
     * Fetch upcoming open tasks and milestones due within the next $days days.
     *
     * @return array{tasks: Collection<int, Task>, milestones: Collection<int, Milestone>}
     */
    public function upcomingDeadlines(Workspace $workspace, int $days = 7): array
    {
        $endDate = today()->addDays($days)->toDateString();

        $tasks = Task::query()
            ->forWorkspace($workspace)
            ->with(['project', 'assignees'])
            ->where('status', '!=', TaskStatus::Completed)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', today()->toDateString())
            ->whereDate('due_date', '<=', $endDate)
            ->orderBy('due_date')
            ->limit(10)
            ->get();

        $milestones = Milestone::query()
            ->forWorkspace($workspace)
            ->with(['project', 'tasks'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', today()->toDateString())
            ->whereDate('due_date', '<=', $endDate)
            ->orderBy('due_date')
            ->limit(6)
            ->get();

        return [
            'tasks' => $tasks,
            'milestones' => $milestones,
        ];
    }

    /**
     * @return Collection<int, ActivityLog>
     */
    public function recentActivity(Workspace $workspace, int $limit = 12): Collection
    {
        return ActivityLog::query()
            ->forWorkspace($workspace)
            ->with('actor')
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }

    public function forgetCache(int $workspaceId): void
    {
        Cache::forget($this->cacheKey($workspaceId));
    }

    private function cacheKey(int $workspaceId): string
    {
        return "workspace:{$workspaceId}:analytics_metrics";
    }
}
