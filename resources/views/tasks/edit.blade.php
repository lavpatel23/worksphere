<x-app-layout>
    <x-slot:title>Edit {{ $task->reference() }}</x-slot:title>
    <x-slot:header>{{ $project->name }} &middot; Edit {{ $task->reference() }}</x-slot:header>

    <div class="max-w-3xl">
        <x-card title="Update Task">
            <form method="POST" action="{{ route('workspaces.projects.tasks.update', [$workspace, $project, $task]) }}" class="space-y-5">
                @csrf
                @method('PATCH')

                <x-input label="Task title" name="title" :value="old('title', $task->title)" required />

                <x-textarea label="Description" name="description" rows="4">{{ old('description', $task->description) }}</x-textarea>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-select label="Status" name="status" required>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $task->status->value) === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Priority" name="priority" required>
                        @foreach ($priorities as $priority)
                            <option value="{{ $priority->value }}" @selected(old('priority', $task->priority->value) === $priority->value)>{{ $priority->label() }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Milestone" name="milestone_id" placeholder="No milestone">
                        @foreach ($milestones as $milestone)
                            <option value="{{ $milestone->id }}" @selected((string) old('milestone_id', $task->milestone_id) === (string) $milestone->id)>
                                {{ $milestone->title }}
                            </option>
                        @endforeach
                    </x-select>

                    <x-input label="Due date" name="due_date" type="date" :value="old('due_date', $task->due_date?->toDateString())" />
                </div>

                @php
                    $selectedAssignees = (array) old('assignee_ids', $task->assignees->pluck('id')->all());
                    $selectedDependencies = (array) old('dependency_ids', $task->dependencies->pluck('id')->all());
                    $selectedLabels = (array) old('label_ids', $task->labels->pluck('id')->all());
                @endphp

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Assignees</label>
                        <div class="max-h-40 overflow-y-auto rounded-lg border border-slate-200 p-2.5 space-y-1.5 bg-white">
                            @foreach ($members as $member)
                                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="assignee_ids[]"
                                        value="{{ $member->id }}"
                                        @checked(in_array($member->id, $selectedAssignees))
                                        class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                    >
                                    <span>{{ $member->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Blocked by (Dependencies)</label>
                        <div class="max-h-40 overflow-y-auto rounded-lg border border-slate-200 p-2.5 space-y-1.5 bg-white">
                            @forelse ($existingTasks as $existingTask)
                                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="dependency_ids[]"
                                        value="{{ $existingTask->id }}"
                                        @checked(in_array($existingTask->id, $selectedDependencies))
                                        class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                    >
                                    <span class="truncate">{{ $existingTask->reference() }} {{ $existingTask->title }}</span>
                                </label>
                            @empty
                                <p class="text-xs text-slate-400">No other tasks in project.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                @if ($labels->isNotEmpty())
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Labels</label>
                        <div class="flex flex-wrap gap-3">
                            @foreach ($labels as $label)
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="label_ids[]"
                                        value="{{ $label->id }}"
                                        @checked(in_array($label->id, $selectedLabels))
                                        class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                    >
                                    <x-badge :variant="$label->badgeVariant()" size="sm">{{ $label->name }}</x-badge>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                    <x-button href="{{ route('workspaces.projects.tasks.show', [$workspace, $project, $task]) }}" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Save Changes</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
