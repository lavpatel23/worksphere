<div
    class="space-y-5"
    x-data="{
        draggingTaskId: null,
        dragOverStatus: null,
        onDragStart(taskId, event) {
            this.draggingTaskId = taskId;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', String(taskId));
        },
        onDrop(targetStatus, sortOrder) {
            if (this.draggingTaskId !== null) {
                $wire.moveTask(this.draggingTaskId, targetStatus, sortOrder);
            }
            this.draggingTaskId = null;
            this.dragOverStatus = null;
        }
    }"
>
    <!-- Kanban Filter & Action Bar -->
    <div class="flex flex-col lg:flex-row gap-3 justify-between">
        <div class="flex flex-wrap items-center gap-2.5 flex-1">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search tasks..."
                class="w-full sm:w-64 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-xs placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >

            <select
                wire:model.live="priorityFilter"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
                <option value="">All priorities</option>
                @foreach ($priorities as $priority)
                    <option value="{{ $priority->value }}">{{ $priority->label() }}</option>
                @endforeach
            </select>

            <select
                wire:model.live="assigneeFilter"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
                <option value="">All assignees</option>
                @foreach ($this->workspaceMembers as $member)
                    <option value="{{ $member->id }}">{{ $member->name }}</option>
                @endforeach
            </select>
        </div>

        @can('create', [\App\Models\Task::class, $this->project])
            <div class="flex items-center gap-2">
                <x-button type="button" variant="secondary" wire:click="$toggle('showQuickCreate')">
                    {{ $showQuickCreate ? 'Close Quick Add' : '+ Quick Task' }}
                </x-button>
                <x-button href="{{ route('workspaces.projects.tasks.create', [$this->project->workspace, $this->project]) }}">
                    + Full Task Form
                </x-button>
            </div>
        @endcan
    </div>

    @if ($showQuickCreate)
        <x-card title="Quick Create Task">
            <form wire:submit="quickCreateTask" class="grid gap-4 sm:grid-cols-12 items-start">
                <div class="sm:col-span-5">
                    <label for="quick_title" class="block text-xs font-medium text-slate-700 mb-1">Title *</label>
                    <input
                        id="quick_title"
                        type="text"
                        wire:model="quickTitle"
                        required
                        placeholder="Implement billing webhook handler"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                    @error('quickTitle')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="quick_status" class="block text-xs font-medium text-slate-700 mb-1">Status</label>
                    <select
                        id="quick_status"
                        wire:model="quickStatus"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                        @foreach ($statuses as $statusOption)
                            <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="quick_priority" class="block text-xs font-medium text-slate-700 mb-1">Priority</label>
                    <select
                        id="quick_priority"
                        wire:model="quickPriority"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                        @foreach ($priorities as $priorityOption)
                            <option value="{{ $priorityOption->value }}">{{ $priorityOption->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="quick_due" class="block text-xs font-medium text-slate-700 mb-1">Due date</label>
                    <input
                        id="quick_due"
                        type="date"
                        wire:model="quickDueDate"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                </div>

                <div class="sm:col-span-1 sm:pt-5">
                    <x-button type="submit" class="w-full">Add</x-button>
                </div>
            </form>
        </x-card>
    @endif

    <!-- 6-Column Responsive Kanban Board -->
    <div class="flex gap-4 overflow-x-auto pb-4">
        @foreach ($statuses as $columnStatus)
            @php
                $columnTasks = $this->columns->get($columnStatus->value, collect());
            @endphp
            <div
                wire:key="kanban-col-{{ $columnStatus->value }}"
                @dragover.prevent="dragOverStatus = '{{ $columnStatus->value }}'"
                @dragleave="if (dragOverStatus === '{{ $columnStatus->value }}') dragOverStatus = null"
                @drop.prevent="onDrop('{{ $columnStatus->value }}', {{ $columnTasks->count() + 1 }})"
                :class="dragOverStatus === '{{ $columnStatus->value }}' ? 'ring-2 ring-indigo-500 bg-indigo-50/40' : 'bg-slate-100/80'"
                class="flex w-76 shrink-0 flex-col rounded-xl border border-slate-200 border-t-4 {{ $columnStatus->columnAccent() }} transition-colors"
            >
                <div class="flex items-center justify-between px-3.5 py-3 border-b border-slate-200/70">
                    <h3 class="text-sm font-semibold text-slate-800">{{ $columnStatus->label() }}</h3>
                    <x-badge variant="neutral" size="sm">{{ $columnTasks->count() }}</x-badge>
                </div>

                <div class="flex-1 space-y-3 p-3 min-h-[16rem]">
                    @forelse ($columnTasks as $task)
                        <div
                            wire:key="kanban-task-{{ $task->id }}"
                            draggable="true"
                            @dragstart="onDragStart({{ $task->id }}, $event)"
                            @dragend="draggingTaskId = null; dragOverStatus = null"
                            class="group rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs hover:border-indigo-300 hover:shadow-sm transition cursor-grab active:cursor-grabbing space-y-2.5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] font-semibold text-slate-400">
                                    {{ $task->reference() }}
                                </span>
                                <x-badge :variant="$task->priority->badgeVariant()" size="sm">
                                    {{ $task->priority->label() }}
                                </x-badge>
                            </div>

                            <a
                                href="{{ route('workspaces.projects.tasks.show', [$this->project->workspace, $this->project, $task]) }}"
                                class="block text-sm font-semibold text-slate-900 hover:text-indigo-600 transition"
                            >
                                {{ $task->title }}
                            </a>

                            @if ($task->labels->isNotEmpty())
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($task->labels as $label)
                                        <x-badge :variant="$label->badgeVariant()" size="sm">{{ $label->name }}</x-badge>
                                    @endforeach
                                </div>
                            @endif

                            @if ($task->hasOpenDependencies())
                                <p class="text-[11px] font-medium text-rose-600">Blocked by dependency</p>
                            @endif

                            <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-100">
                                <div class="flex -space-x-1.5">
                                    @foreach ($task->assignees->take(3) as $assignee)
                                        <x-user-avatar :user="$assignee" size="sm" class="h-6 w-6 text-[10px]" />
                                    @endforeach
                                </div>

                                <div class="flex items-center gap-2 text-[11px] text-slate-400">
                                    @if ($task->comments_count > 0)
                                        <span>{{ $task->comments_count }}c</span>
                                    @endif
                                    @if ($task->attachments_count > 0)
                                        <span>{{ $task->attachments_count }}f</span>
                                    @endif
                                    @if ($task->due_date)
                                        <span @class(['font-medium', 'text-rose-600' => $task->isOverdue()])>
                                            {{ $task->due_date->format('M j') }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if ($this->canManageTasks || ($this->project->workspace->isActive() && $task->isAssignedTo(auth()->user())))
                                <div class="pt-1">
                                    <select
                                        aria-label="Move {{ $task->title }} status"
                                        wire:change="moveTask({{ $task->id }}, $event.target.value, {{ $task->sort_order }})"
                                        class="w-full rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-medium text-slate-600 focus:border-indigo-500 focus:outline-none"
                                    >
                                        @foreach ($statuses as $moveOption)
                                            <option value="{{ $moveOption->value }}" @selected($task->status === $moveOption)>
                                                Move to: {{ $moveOption->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-lg border border-dashed border-slate-200 py-8 text-center text-xs text-slate-400">
                            Drop tasks here
                        </div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>
