<x-app-layout>
    <x-slot:title>{{ $project->name }} — {{ $workspace->name }}</x-slot:title>
    <x-slot:header>{{ $workspace->name }} &middot; {{ $project->name }}</x-slot:header>

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button href="{{ route('workspaces.projects.index', $workspace) }}" variant="ghost" size="sm">
                &larr; All Projects
            </x-button>

            <div class="flex flex-wrap items-center gap-2">
                <x-button href="{{ route('workspaces.projects.tasks.index', [$workspace, $project]) }}">
                    Kanban Board ({{ $project->tasks->count() }})
                </x-button>

                @can('update', $project)
                    <x-button href="{{ route('workspaces.projects.edit', [$workspace, $project]) }}" variant="secondary" size="sm">
                        Edit Project
                    </x-button>
                @endcan

                @can('archive', $project)
                    @if ($project->isArchived())
                        <form method="POST" action="{{ route('workspaces.projects.restore', [$workspace, $project]) }}">
                            @csrf
                            <x-button type="submit" variant="secondary" size="sm">Restore Project</x-button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('workspaces.projects.archive', [$workspace, $project]) }}">
                            @csrf
                            <x-button type="submit" variant="secondary" size="sm">Archive</x-button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>

        @if ($project->isArchived())
            <x-alert type="warning" :dismissible="false">
                This project was archived {{ $project->archived_at->diffForHumans() }}. Restore it to mark it active again.
            </x-alert>
        @endif

        <!-- Project Summary Header -->
        <x-card>
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2 max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($project->code)
                            <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-700">{{ $project->code }}</span>
                        @endif
                        <h1 class="text-2xl font-bold text-slate-900">{{ $project->name }}</h1>
                        <x-badge :variant="$project->status->badgeVariant()">{{ $project->status->label() }}</x-badge>
                        <x-badge :variant="$project->priority->badgeVariant()">{{ $project->priority->label() }}</x-badge>
                        <x-badge variant="neutral">{{ $project->visibility->label() }}</x-badge>
                    </div>

                    <p class="text-sm leading-relaxed text-slate-600">
                        {{ $project->description ?: 'No project description provided.' }}
                    </p>

                    <p class="text-xs text-slate-400">
                        Manager: <strong class="text-slate-600">{{ $project->projectManager?->name ?? 'Unassigned' }}</strong>
                        &middot; Schedule: {{ $project->start_date?->format('M j, Y') ?? 'TBD' }} &rarr; {{ $project->end_date?->format('M j, Y') ?? 'TBD' }}
                    </p>
                </div>

                <div class="w-full lg:w-64 rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold uppercase tracking-wider text-slate-500">Progress</span>
                        <span class="text-base font-bold text-indigo-600">{{ $project->progress }}%</span>
                    </div>
                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-200">
                        <div class="h-full rounded-full bg-indigo-600 transition-all" style="width: {{ $project->progress }}%"></div>
                    </div>
                    <p class="text-[11px] text-slate-500">Method: {{ $project->progress_method->label() }}</p>
                </div>
            </div>
        </x-card>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Milestones Panel & Project Documents -->
            <div class="lg:col-span-2 space-y-6">
                <livewire:project.project-milestones-panel :project="$project" />

                <x-card title="Project Documents" description="Confidential project files stored on private disk with workspace-authorized downloads.">
                    <div class="space-y-3">
                        @forelse ($project->attachments as $document)
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-3.5 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-900">{{ $document->original_name }}</p>
                                    <p class="text-xs text-slate-500">{{ $document->humanSize() }} &middot; by {{ $document->uploader->name }}</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <x-button href="{{ route('workspaces.attachments.download', [$workspace, $document]) }}" variant="secondary" size="sm">
                                        Download
                                    </x-button>
                                    @can('delete', $document)
                                        <form method="POST" action="{{ route('workspaces.attachments.destroy', [$workspace, $document]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="ghost" size="sm" class="text-rose-600">Delete</x-button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">No project documents uploaded yet.</p>
                        @endforelse
                    </div>

                    @can('create', [\App\Models\Attachment::class, $project])
                        <form method="POST" action="{{ route('workspaces.projects.documents.store', [$workspace, $project]) }}" enctype="multipart/form-data" class="mt-4 border-t border-slate-100 pt-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            @csrf
                            <input
                                type="file"
                                name="file"
                                required
                                class="block text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700"
                            >
                            <x-button type="submit" size="sm">Upload Document</x-button>
                        </form>
                    @endcan
                </x-card>
            </div>

            <!-- Project Members -->
            <div class="space-y-6">
                <x-card title="Project Team" description="Workspace members assigned to this project.">
                    <div class="divide-y divide-slate-100">
                        @forelse ($project->members as $member)
                            <div class="flex items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <x-user-avatar :user="$member" size="sm" />
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-slate-900">{{ $member->name }}</p>
                                        <p class="truncate text-xs text-slate-500">
                                            {{ (int) $project->project_manager_id === (int) $member->id ? 'Project Manager' : 'Member' }}
                                        </p>
                                    </div>
                                </div>

                                @can('manageMembers', $project)
                                    @if ((int) $project->project_manager_id !== (int) $member->id)
                                        <form method="POST" action="{{ route('workspaces.projects.members.destroy', [$workspace, $project, $member]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-500 cursor-pointer">
                                                Remove
                                            </button>
                                        </form>
                                    @endif
                                @endcan
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">No members assigned yet.</p>
                        @endforelse
                    </div>

                    @can('manageMembers', $project)
                        @if ($availableWorkspaceMembers->isNotEmpty())
                            <form method="POST" action="{{ route('workspaces.projects.members.store', [$workspace, $project]) }}" class="mt-4 border-t border-slate-100 pt-4 space-y-3">
                                @csrf
                                <x-select label="Add workspace member" name="user_id" placeholder="Select member..." required>
                                    @foreach ($availableWorkspaceMembers as $candidate)
                                        <option value="{{ $candidate->id }}">{{ $candidate->name }} ({{ $candidate->email }})</option>
                                    @endforeach
                                </x-select>
                                <x-button type="submit" size="sm" class="w-full">Add to Project</x-button>
                            </form>
                        @endif
                    @endcan
                </x-card>
            </div>
        </div>
    </div>
</x-app-layout>
