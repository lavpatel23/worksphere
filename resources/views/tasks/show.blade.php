<x-app-layout>
    <x-slot:title>{{ $task->reference() }} {{ $task->title }}</x-slot:title>
    <x-slot:header>{{ $project->name }} &middot; {{ $task->reference() }}</x-slot:header>

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button href="{{ route('workspaces.projects.tasks.index', [$workspace, $project]) }}" variant="ghost" size="sm">
                &larr; Kanban Board
            </x-button>

            <div class="flex items-center gap-2">
                @can('update', $task)
                    <x-button href="{{ route('workspaces.projects.tasks.edit', [$workspace, $project, $task]) }}" variant="secondary" size="sm">
                        Edit Task
                    </x-button>
                @endcan
                @can('delete', $task)
                    <form method="POST" action="{{ route('workspaces.projects.tasks.destroy', [$workspace, $project, $task]) }}">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="danger" size="sm">Delete</x-button>
                    </form>
                @endcan
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Left 2 Columns: Task Details, Comments, Attachments -->
            <div class="lg:col-span-2 space-y-6">
                <x-card>
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-700">{{ $task->reference() }}</span>
                            <x-badge :variant="$task->status->badgeVariant()">{{ $task->status->label() }}</x-badge>
                            <x-badge :variant="$task->priority->badgeVariant()">{{ $task->priority->label() }}</x-badge>
                            @foreach ($task->labels as $label)
                                <x-badge :variant="$label->badgeVariant()" size="sm">{{ $label->name }}</x-badge>
                            @endforeach
                        </div>

                        <h1 class="text-2xl font-bold text-slate-900">{{ $task->title }}</h1>

                        <p class="text-sm leading-relaxed text-slate-600 whitespace-pre-line">
                            {{ $task->description ?: 'No detailed description provided.' }}
                        </p>
                    </div>
                </x-card>

                <livewire:task.task-comments-panel :task="$task" />

                <livewire:task.task-attachments-panel :task="$task" />
            </div>

            <!-- Right Column: Status Control, Metadata, Dependencies, Activity -->
            <div class="space-y-6">
                @can('updateStatus', $task)
                    <x-card title="Status">
                        <form method="POST" action="{{ route('workspaces.projects.tasks.status', [$workspace, $project, $task]) }}" class="space-y-3">
                            @csrf
                            @method('PATCH')
                            <x-select name="status" required>
                                @foreach ($statuses as $statusOption)
                                    <option value="{{ $statusOption->value }}" @selected($task->status === $statusOption)>
                                        {{ $statusOption->label() }}
                                    </option>
                                @endforeach
                            </x-select>
                            <x-button type="submit" size="sm" class="w-full">Update Status</x-button>
                        </form>
                    </x-card>
                @endcan

                <x-card title="Details">
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Milestone</dt>
                            <dd class="font-medium text-slate-900">{{ $task->milestone?->title ?? 'None' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Due Date</dt>
                            <dd @class(['font-medium', 'text-rose-600' => $task->isOverdue(), 'text-slate-900' => ! $task->isOverdue()])>
                                {{ $task->due_date?->format('M j, Y') ?? 'Unscheduled' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Created By</dt>
                            <dd class="font-medium text-slate-900">{{ $task->creator->name }}</dd>
                        </div>
                        <div class="pt-2 border-t border-slate-100">
                            <dt class="text-slate-500 mb-2">Assignees</dt>
                            <dd class="space-y-2">
                                @forelse ($task->assignees as $assignee)
                                    <div class="flex items-center gap-2">
                                        <x-user-avatar :user="$assignee" size="sm" />
                                        <span class="text-sm font-medium text-slate-800">{{ $assignee->name }}</span>
                                    </div>
                                @empty
                                    <span class="text-xs text-slate-400">Unassigned</span>
                                @endforelse
                            </dd>
                        </div>
                        @if ($task->dependencies->isNotEmpty())
                            <div class="pt-2 border-t border-slate-100">
                                <dt class="text-slate-500 mb-2">Blocked By</dt>
                                <dd class="space-y-1.5">
                                    @foreach ($task->dependencies as $dependency)
                                        <a
                                            href="{{ route('workspaces.projects.tasks.show', [$workspace, $project, $dependency]) }}"
                                            class="flex items-center justify-between text-xs rounded-lg border border-slate-200 px-2.5 py-1.5 hover:bg-slate-50"
                                        >
                                            <span class="truncate font-medium text-slate-700">{{ $dependency->reference() }} {{ $dependency->title }}</span>
                                            <x-badge :variant="$dependency->status->badgeVariant()" size="sm">{{ $dependency->status->label() }}</x-badge>
                                        </a>
                                    @endforeach
                                </dd>
                            </div>
                        @endif
                    </dl>
                </x-card>

                <x-card title="Activity Log">
                    <div class="space-y-3">
                        @forelse ($task->activityLogs as $log)
                            <div class="text-xs space-y-0.5 border-l-2 border-indigo-200 pl-3">
                                <p class="font-medium text-slate-800">{{ $log->description }}</p>
                                <p class="text-slate-400">
                                    {{ $log->actor?->name ?? 'System' }} &middot; {{ $log->created_at->diffForHumans() }}
                                </p>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">No activity recorded yet.</p>
                        @endforelse
                    </div>
                </x-card>
            </div>
        </div>
    </div>
</x-app-layout>
