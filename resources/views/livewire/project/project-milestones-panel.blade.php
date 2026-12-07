<x-card title="Project Milestones" description="Track key delivery dates and completion checkpoints.">
    <x-slot:header>
        @can('update', $this->project)
            <x-button
                type="button"
                size="sm"
                wire:click="$toggle('showCreateForm')"
            >
                {{ $showCreateForm ? 'Close' : '+ Add Milestone' }}
            </x-button>
        @endcan
    </x-slot:header>

    @if ($showCreateForm)
        <form wire:submit="createMilestone" class="mb-6 rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="ms_title" class="block text-sm font-medium text-slate-700 mb-1">
                        Milestone title <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="ms_title"
                        type="text"
                        wire:model="title"
                        required
                        placeholder="e.g., Beta Release"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                    @error('title')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="ms_status" class="block text-sm font-medium text-slate-700 mb-1">
                        Status
                    </label>
                    <select
                        id="ms_status"
                        wire:model="status"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                        @foreach ($statuses as $statusOption)
                            <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="ms_start_date" class="block text-sm font-medium text-slate-700 mb-1">
                        Start date
                    </label>
                    <input
                        id="ms_start_date"
                        type="date"
                        wire:model="start_date"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                    @error('start_date')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="ms_due_date" class="block text-sm font-medium text-slate-700 mb-1">
                        Due date
                    </label>
                    <input
                        id="ms_due_date"
                        type="date"
                        wire:model="due_date"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                    @error('due_date')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="ms_description" class="block text-sm font-medium text-slate-700 mb-1">
                    Description
                </label>
                <textarea
                    id="ms_description"
                    rows="2"
                    wire:model="description"
                    placeholder="Deliverables included in this milestone..."
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                ></textarea>
            </div>

            <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                <input
                    type="checkbox"
                    wire:model="allow_date_override"
                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                >
                <span>Allow dates outside project schedule window</span>
            </label>

            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" size="sm" wire:click="$set('showCreateForm', false)">
                    Cancel
                </x-button>
                <x-button type="submit" size="sm">
                    Save Milestone
                </x-button>
            </div>
        </form>
    @endif

    @if ($this->milestones->isEmpty())
        <div class="rounded-lg border border-dashed border-slate-200 p-6 text-center text-sm text-slate-500">
            No milestones added yet.
        </div>
    @else
        <div class="divide-y divide-slate-100">
            @foreach ($this->milestones as $milestone)
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 py-3.5 first:pt-0 last:pb-0" wire:key="milestone-{{ $milestone->id }}">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p @class([
                                'text-sm font-semibold',
                                'text-slate-900' => ! $milestone->isCompleted(),
                                'text-slate-400 line-through' => $milestone->isCompleted(),
                            ])>
                                {{ $milestone->title }}
                            </p>
                            <x-badge :variant="$milestone->status->badgeVariant()" size="sm">
                                {{ $milestone->status->label() }}
                            </x-badge>
                            @if ($milestone->allow_date_override)
                                <x-badge variant="warning" size="sm">Date Override</x-badge>
                            @endif
                        </div>

                        @if ($milestone->description)
                            <p class="text-xs text-slate-500">{{ $milestone->description }}</p>
                        @endif

                        <p class="text-xs text-slate-400">
                            @if ($milestone->start_date || $milestone->due_date)
                                {{ $milestone->start_date?->format('M j, Y') ?? 'Flexible start' }}
                                &rarr;
                                {{ $milestone->due_date?->format('M j, Y') ?? 'No due date' }}
                            @else
                                No dates scheduled
                            @endif
                            &middot; Progress: {{ $milestone->progress }}%
                        </p>
                    </div>

                    @can('update', $milestone)
                        <div class="flex items-center gap-2 shrink-0">
                            <x-button
                                type="button"
                                variant="secondary"
                                size="sm"
                                wire:click="toggleCompletion({{ $milestone->id }})"
                            >
                                {{ $milestone->isCompleted() ? 'Reopen' : 'Mark Completed' }}
                            </x-button>
                            <x-button
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                wire:click="deleteMilestone({{ $milestone->id }})"
                                wire:confirm="Delete milestone '{{ $milestone->title }}'?"
                            >
                                Delete
                            </x-button>
                        </div>
                    @endcan
                </div>
            @endforeach
        </div>
    @endif
</x-card>
