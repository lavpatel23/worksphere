<x-app-layout>
    <x-slot:title>Manage Workspaces — Platform Admin</x-slot:title>
    <x-slot:header>Platform Admin &middot; Workspaces</x-slot:header>

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button href="{{ route('admin.dashboard') }}" variant="ghost" size="sm">&larr; Admin Dashboard</x-button>

            <form method="GET" action="{{ route('admin.workspaces.index') }}" class="flex gap-2">
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search workspace name or slug..."
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm"
                >
                <x-button type="submit" variant="secondary" size="sm">Filter</x-button>
            </form>
        </div>

        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">Workspace</th>
                    <th class="px-4 py-3">Owner</th>
                    <th class="px-4 py-3">Plan</th>
                    <th class="px-4 py-3">Members</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </x-slot:head>
            @foreach ($workspaces as $ws)
                <tr>
                    <td class="px-4 py-3">
                        <p class="font-medium text-slate-900">{{ $ws->name }}</p>
                        <p class="text-xs font-mono text-slate-400">/{{ $ws->slug }}</p>
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-600">{{ $ws->owner?->email }}</td>
                    <td class="px-4 py-3">
                        <x-badge variant="brand" size="sm">{{ $ws->effectivePlan()->name }}</x-badge>
                    </td>
                    <td class="px-4 py-3">{{ $ws->members_count }}</td>
                    <td class="px-4 py-3">
                        <x-badge :variant="$ws->status->badgeVariant()" size="sm">{{ $ws->status->label() }}</x-badge>
                    </td>
                    <td class="px-4 py-3 text-right">
                        @if ($ws->isSuspended())
                            <form method="POST" action="{{ route('admin.workspaces.reactivate', $ws) }}">
                                @csrf
                                <x-button type="submit" variant="secondary" size="sm">Reactivate</x-button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.workspaces.suspend', $ws) }}">
                                @csrf
                                <x-button type="submit" variant="danger" size="sm">Suspend</x-button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>

        <x-pagination :paginator="$workspaces" />
    </div>
</x-app-layout>
