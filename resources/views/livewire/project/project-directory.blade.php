<div class="space-y-5">
    <!-- Search & Filter Bar -->
    <div class="flex flex-col lg:flex-row gap-3 justify-between">
        <div class="flex-1 max-w-md">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search projects by name, code, or description..."
                class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-xs placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <select
                wire:model.live="statusFilter"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>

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
                wire:model.live="archiveFilter"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
                <option value="active">Active projects</option>
                <option value="archived">Archived projects</option>
                <option value="all">All projects</option>
            </select>

            <select
                wire:model.live="sortBy"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
                <option value="updated_at">Recently updated</option>
                <option value="created_at">Newest created</option>
                <option value="name">Name (A–Z)</option>
                <option value="end_date">Target end date</option>
            </select>
        </div>
    </div>

    <!-- Project Grid -->
    @if ($this->projects->isEmpty())
        <x-card>
            <div class="py-12 text-center space-y-3">
                <h3 class="text-base font-semibold text-slate-900">No projects found</h3>
                <p class="text-sm text-slate-500 max-w-md mx-auto">
                    @if ($search !== '' || $statusFilter !== '' || $priorityFilter !== '' || $archiveFilter === 'archived')
                        Try adjusting your search or filter criteria.
                    @else
                        Create your first project to organize milestones, assign team members, and track delivery.
                    @endif
                </p>
                @can('create', [\App\Models\Project::class, $this->workspace])
                    <div class="pt-1">
                        <x-button href="{{ route('workspaces.projects.create', $this->workspace) }}">
                            + New Project
                        </x-button>
                    </div>
                @endcan
            </div>
        </x-card>
    @else
        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->projects as $project)
                <x-card class="flex flex-col justify-between" wire:key="project-card-{{ $project->id }}">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                @if ($project->code)
                                    <span class="inline-block rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-600 mb-1">
                                        {{ $project->code }}
                                    </span>
                                @endif
                                <h3 class="truncate text-base font-semibold text-slate-900">
                                    <a href="{{ route('workspaces.projects.show', [$this->workspace, $project]) }}" class="hover:text-indigo-600 transition">
                                        {{ $project->name }}
                                    </a>
                                </h3>
                            </div>

                            @if ($project->isArchived())
                                <x-badge variant="neutral" size="sm">Archived</x-badge>
                            @endif
                        </div>

                        <p class="mt-2 text-sm text-slate-600 line-clamp-2 min-h-[2.5rem]">
                            {{ $project->description ?: 'No project description provided.' }}
                        </p>

                        <div class="mt-4 flex flex-wrap items-center gap-1.5">
                            <x-badge :variant="$project->status->badgeVariant()" size="sm">{{ $project->status->label() }}</x-badge>
                            <x-badge :variant="$project->priority->badgeVariant()" size="sm">{{ $project->priority->label() }}</x-badge>
                            @if ($project->visibility === \App\Enums\ProjectVisibility::Private)
                                <x-badge variant="neutral" size="sm">Private</x-badge>
                            @endif
                        </div>

                        <!-- Progress Bar -->
                        <div class="mt-4 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-500">Progress ({{ $project->progress_method->label() }})</span>
                                <span class="font-semibold text-slate-800">{{ $project->progress }}%</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full bg-indigo-600 transition-all"
                                    style="width: {{ $project->progress }}%"
                                ></div>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between text-xs text-slate-500">
                            <span>
                                PM: <strong class="font-medium text-slate-700">{{ $project->projectManager?->name ?? 'Unassigned' }}</strong>
                            </span>
                            <span>
                                {{ $project->members_count }} {{ Str::plural('member', $project->members_count) }} &middot; {{ $project->milestones_count }} {{ Str::plural('milestone', $project->milestones_count) }}
                            </span>
                        </div>
                    </div>

                    <x-slot:footer>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-slate-400">
                                {{ $project->end_date ? 'Due '.$project->end_date->format('M j, Y') : 'No target date' }}
                            </span>
                            <x-button href="{{ route('workspaces.projects.show', [$this->workspace, $project]) }}" variant="secondary" size="sm">
                                Open
                            </x-button>
                        </div>
                    </x-slot:footer>
                </x-card>
            @endforeach
        </div>

        <x-pagination :paginator="$this->projects" />
    @endif
</div>
