<x-app-layout>
    <x-slot:title>Workspaces</x-slot:title>
    <x-slot:header>Workspaces</x-slot:header>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Your Workspaces</h1>
            <p class="text-sm text-slate-500">Switch between isolated company environments or create a new workspace.</p>
        </div>

        <x-button href="{{ route('workspaces.create') }}">
            + Create Workspace
        </x-button>
    </div>

    @if ($workspaces->isEmpty())
        <x-card>
            <div class="py-10 text-center space-y-4">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-900">No workspaces yet</h2>
                    <p class="mt-1 text-sm text-slate-500 max-w-md mx-auto">
                        Create your first workspace to organize projects, invite team members, and manage subscriptions independently.
                    </p>
                </div>
                <div>
                    <x-button href="{{ route('workspaces.create') }}">Create Your First Workspace</x-button>
                </div>
            </div>
        </x-card>
    @else
        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($workspaces as $workspace)
                @php
                    $isCurrent = (int) $currentWorkspaceId === (int) $workspace->id;
                    $role = $workspace->membership->role;
                @endphp
                <x-card class="flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-workspace-logo :workspace="$workspace" size="md" />
                                <div class="min-w-0">
                                    <h3 class="truncate text-base font-semibold text-slate-900">{{ $workspace->name }}</h3>
                                    <p class="truncate text-xs text-slate-400">/{{ $workspace->slug }}</p>
                                </div>
                            </div>

                            @if ($isCurrent)
                                <x-badge variant="success" size="sm">Active</x-badge>
                            @endif
                        </div>

                        <p class="mt-4 text-sm text-slate-600 line-clamp-2 min-h-[2.5rem]">
                            {{ $workspace->description ?: 'No workspace description provided.' }}
                        </p>

                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            <x-badge :variant="$role->badgeVariant()">{{ $role->label() }}</x-badge>
                            <x-badge :variant="$workspace->status->badgeVariant()">{{ $workspace->status->label() }}</x-badge>
                            <span class="text-xs text-slate-500">
                                {{ $workspace->members_count }} {{ Str::plural('member', $workspace->members_count) }}
                            </span>
                        </div>
                    </div>

                    <x-slot:footer>
                        <div class="flex items-center justify-between gap-2">
                            <x-button href="{{ route('workspaces.show', $workspace) }}" variant="secondary" size="sm">
                                Open Dashboard
                            </x-button>

                            @if (! $isCurrent && $workspace->isActive())
                                <form method="POST" action="{{ route('workspaces.switch', $workspace) }}">
                                    @csrf
                                    <x-button type="submit" variant="primary" size="sm">
                                        Switch
                                    </x-button>
                                </form>
                            @elseif ($role->canManageSettings() && $workspace->isActive())
                                <x-button href="{{ route('workspaces.edit', $workspace) }}" variant="ghost" size="sm">
                                    Settings
                                </x-button>
                            @endif
                        </div>
                    </x-slot:footer>
                </x-card>
            @endforeach
        </div>
    @endif
</x-app-layout>
