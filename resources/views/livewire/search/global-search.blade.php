<div
    class="relative w-full max-w-xs sm:max-w-sm"
    x-data="{ open: false }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
    @keydown.window="if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); open = true; $refs.searchInput.focus(); }"
>
    <div class="relative">
        <input
            x-ref="searchInput"
            type="search"
            wire:model.live.debounce.250ms="query"
            @focus="open = true"
            @input="open = true"
            placeholder="Search workspace... (Ctrl+K)"
            class="block w-full rounded-lg border border-slate-200 bg-slate-50/80 pl-9 pr-3 py-1.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        >
        <svg class="pointer-events-none absolute left-2.5 top-2 h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
    </div>

    @if (strlen(trim($query)) >= 2 && $this->activeWorkspace)
        <div
            x-show="open"
            x-cloak
            class="absolute left-0 right-0 z-50 mt-2 max-h-96 overflow-y-auto rounded-xl bg-white shadow-xl ring-1 ring-slate-200 divide-y divide-slate-100"
        >
            @php
                $results = $this->results;
                $hasAny = $results['projects']->isNotEmpty() || $results['tasks']->isNotEmpty() || $results['members']->isNotEmpty();
            @endphp

            @if (! $hasAny)
                <div class="px-4 py-6 text-center text-xs text-slate-500">
                    No matching items in <strong>{{ $this->activeWorkspace->name }}</strong>.
                </div>
            @else
                @if ($results['projects']->isNotEmpty())
                    <div class="p-2">
                        <p class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Projects</p>
                        @foreach ($results['projects'] as $project)
                            <a
                                href="{{ route('workspaces.projects.show', [$this->activeWorkspace, $project]) }}"
                                class="block rounded-lg px-2.5 py-1.5 text-sm text-slate-800 hover:bg-indigo-50 hover:text-indigo-700"
                            >
                                {{ $project->name }}
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($results['tasks']->isNotEmpty())
                    <div class="p-2">
                        <p class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Tasks</p>
                        @foreach ($results['tasks'] as $task)
                            <a
                                href="{{ route('workspaces.projects.tasks.show', [$this->activeWorkspace, $task->project, $task]) }}"
                                class="flex items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-sm text-slate-800 hover:bg-indigo-50 hover:text-indigo-700"
                            >
                                <span class="truncate">{{ $task->reference() }} {{ $task->title }}</span>
                                <x-badge :variant="$task->status->badgeVariant()" size="sm">{{ $task->status->label() }}</x-badge>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($results['members']->isNotEmpty())
                    <div class="p-2">
                        <p class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Members</p>
                        @foreach ($results['members'] as $member)
                            <a
                                href="{{ route('workspaces.members.index', $this->activeWorkspace) }}"
                                class="block rounded-lg px-2.5 py-1.5 text-sm text-slate-800 hover:bg-indigo-50"
                            >
                                {{ $member->name }} <span class="text-xs text-slate-400">{{ $member->email }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            @endif
        </div>
    @endif
</div>
