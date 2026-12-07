<x-app-layout>
    <x-slot:title>Reports — {{ $workspace->name }}</x-slot:title>
    <x-slot:header>{{ $workspace->name }} &middot; Analytics &amp; Reports</x-slot:header>

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Workspace Analytics</h1>
                <p class="text-sm text-slate-500">
                    Cached real-time aggregations across projects, tasks, deadlines, and team throughput.
                </p>
            </div>

            <div class="flex items-center gap-2.5">
                <x-button href="{{ route('workspaces.reports.export', $workspace) }}" variant="secondary">
                    Export PDF Report
                </x-button>
            </div>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Projects</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $metrics['total_projects'] }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $metrics['active_projects'] }} active &middot; {{ $metrics['completed_projects'] }} completed
                </p>
            </x-card>

            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tasks</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $metrics['total_tasks'] }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $metrics['pending_tasks'] }} pending &middot; {{ $metrics['completed_tasks'] }} completed
                </p>
            </x-card>

            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Overdue Tasks</p>
                <p @class(['mt-2 text-2xl font-bold', 'text-rose-600' => $metrics['overdue_tasks'] > 0, 'text-slate-900' => $metrics['overdue_tasks'] === 0])>
                    {{ $metrics['overdue_tasks'] }}
                </p>
                <p class="mt-1 text-xs text-slate-500">Open tasks past due date.</p>
            </x-card>

            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Team Members</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $metrics['team_members_count'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Active workspace collaborators.</p>
            </x-card>
        </div>

        <!-- Chart.js Visual Reports -->
        <div class="grid gap-6 lg:grid-cols-2">
            <x-card title="Task Distribution by Status" description="Breakdown of all workspace tasks across Kanban stages.">
                <div class="h-72 flex items-center justify-center">
                    <canvas id="taskDistributionChart"></canvas>
                </div>
            </x-card>

            <x-card title="Project Progress (%)" description="Completion percentage calculated per project progress configuration.">
                @if (empty($metrics['project_progress']))
                    <div class="h-72 flex items-center justify-center text-sm text-slate-500">
                        No active projects to chart yet.
                    </div>
                @else
                    <div class="h-72">
                        <canvas id="projectProgressChart"></canvas>
                    </div>
                @endif
            </x-card>
        </div>

        <!-- Upcoming Deadlines & Recent Activity -->
        <div class="grid gap-6 lg:grid-cols-2">
            <x-card title="Upcoming Deadlines (Next 7 Days)" description="Tasks and milestones approaching due dates.">
                <div class="space-y-3">
                    @forelse ($deadlines['tasks'] as $task)
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-3.5 py-2.5">
                            <div class="min-w-0">
                                <a
                                    href="{{ route('workspaces.projects.tasks.show', [$workspace, $task->project, $task]) }}"
                                    class="truncate block text-sm font-semibold text-slate-900 hover:text-indigo-600"
                                >
                                    {{ $task->title }}
                                </a>
                                <p class="text-xs text-slate-500">{{ $task->project->name }}</p>
                            </div>
                            <x-badge variant="warning" size="sm">{{ $task->due_date->format('M j') }}</x-badge>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No tasks due in the next 7 days.</p>
                    @endforelse
                </div>
            </x-card>

            <x-card title="Recent Workspace Activity" description="Latest audited events across projects, tasks, and billing.">
                <div class="space-y-3">
                    @forelse ($recentActivity as $log)
                        <div class="border-l-2 border-indigo-200 pl-3 text-xs space-y-0.5">
                            <p class="font-medium text-slate-800">{{ $log->description }}</p>
                            <p class="text-slate-400">{{ $log->actor?->name ?? 'System' }} &middot; {{ $log->created_at->diffForHumans() }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No activity recorded yet.</p>
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.Chart) return;

            const distData = @js(array_values($metrics['task_distribution']));
            const distCtx = document.getElementById('taskDistributionChart');
            if (distCtx) {
                new window.Chart(distCtx, {
                    type: 'doughnut',
                    data: {
                        labels: distData.map(d => d.label),
                        datasets: [{
                            data: distData.map(d => d.count),
                            backgroundColor: ['#94a3b8', '#0ea5e9', '#4f46e5', '#f59e0b', '#10b981', '#f43f5e'],
                            borderWidth: 0,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' } },
                    },
                });
            }

            const projData = @js($metrics['project_progress']);
            const projCtx = document.getElementById('projectProgressChart');
            if (projCtx && projData.length > 0) {
                new window.Chart(projCtx, {
                    type: 'bar',
                    data: {
                        labels: projData.map(p => p.name),
                        datasets: [{
                            label: 'Progress (%)',
                            data: projData.map(p => p.progress),
                            backgroundColor: '#4f46e5',
                            borderRadius: 6,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: { y: { beginAtZero: true, max: 100 } },
                        plugins: { legend: { display: false } },
                    },
                });
            }
        });
    </script>
</x-app-layout>
