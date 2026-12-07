<x-app-layout>
    <x-slot:title>Members — {{ $workspace->name }}</x-slot:title>
    <x-slot:header>{{ $workspace->name }} &middot; Team &amp; Invitations</x-slot:header>

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <x-button href="{{ route('workspaces.show', $workspace) }}" variant="ghost" size="sm">
                    &larr; Workspace Dashboard
                </x-button>
                <x-badge :variant="$role->badgeVariant()">Your Role: {{ $role->label() }}</x-badge>
            </div>

            @if ((int) $workspace->owner_id !== (int) auth()->id())
                <form method="POST" action="{{ route('workspaces.leave', $workspace) }}">
                    @csrf
                    <x-button type="submit" variant="secondary" size="sm">
                        Leave Workspace
                    </x-button>
                </form>
            @endif
        </div>

        <x-card title="Workspace Members" description="View and manage members scoped exclusively to {{ $workspace->name }}.">
            <livewire:workspace.workspace-members-table :workspace="$workspace" />
        </x-card>

        @can('viewAny', [\App\Models\WorkspaceInvitation::class, $workspace])
            <livewire:workspace.workspace-invitations-panel :workspace="$workspace" />
        @endcan
    </div>
</x-app-layout>
