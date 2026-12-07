<div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button
        type="button"
        @click="open = ! open"
        class="flex w-full items-center justify-between gap-2.5 rounded-xl border border-slate-200 bg-slate-50/80 p-2.5 text-left hover:bg-slate-100/80 transition cursor-pointer"
    >
        @if ($this->activeWorkspace)
            <div class="flex items-center gap-2.5 min-w-0">
                <x-workspace-logo :workspace="$this->activeWorkspace" size="sm" />
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $this->activeWorkspace->name }}</p>
                    <p class="text-[11px] font-medium text-slate-500">
                        {{ $this->activeRole?->label() ?? 'Member' }}
                    </p>
                </div>
            </div>
        @else
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Workspace</p>
                <p class="truncate text-sm font-semibold text-slate-800">No workspace selected</p>
            </div>
        @endif

        <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M10 3a.75.75 0 01.55.24l3.25 3.5a.75.75 0 11-1.1 1.02L10 4.852 7.3 7.76a.75.75 0 01-1.1-1.02l3.25-3.5A.75.75 0 0110 3zm-3.76 9.2a.75.75 0 011.06.04l2.7 2.908 2.7-2.908a.75.75 0 111.1 1.02l-3.25 3.5a.75.75 0 01-1.1 0l-3.25-3.5a.75.75 0 01.04-1.06z" clip-rule="evenodd" />
        </svg>
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition
        class="absolute left-0 right-0 z-40 mt-2 rounded-xl bg-white py-1.5 shadow-lg ring-1 ring-slate-200"
    >
        <div class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
            Your Workspaces
        </div>

        <div class="max-h-56 overflow-y-auto divide-y divide-slate-100">
            @forelse ($this->workspaces as $ws)
                <button
                    type="button"
                    wire:key="switcher-ws-{{ $ws->id }}"
                    wire:click="selectWorkspace({{ $ws->id }})"
                    @click="open = false"
                    class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left text-sm hover:bg-slate-50 transition cursor-pointer"
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <x-workspace-logo :workspace="$ws" size="sm" />
                        <div class="min-w-0">
                            <p class="truncate font-medium text-slate-800">{{ $ws->name }}</p>
                            <p class="text-[11px] text-slate-500">{{ $ws->membership->role->label() }}</p>
                        </div>
                    </div>

                    @if ($this->activeWorkspace && $this->activeWorkspace->id === $ws->id)
                        <svg class="h-4 w-4 shrink-0 text-indigo-600" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                        </svg>
                    @endif
                </button>
            @empty
                <div class="px-3 py-3 text-xs text-slate-500">
                    You do not belong to any workspace yet.
                </div>
            @endforelse
        </div>

        <div class="border-t border-slate-100 mt-1 pt-1 px-2 space-y-1">
            <a
                href="{{ route('workspaces.create') }}"
                class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-xs font-semibold text-indigo-600 hover:bg-indigo-50 transition"
            >
                <span>+ Create Workspace</span>
            </a>
            <a
                href="{{ route('workspaces.index') }}"
                class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50 transition"
            >
                <span>All Workspaces</span>
            </a>
        </div>
    </div>
</div>
