<x-app-layout>
    <x-slot:title>Manage Users — Platform Admin</x-slot:title>
    <x-slot:header>Platform Admin &middot; Users</x-slot:header>

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button href="{{ route('admin.dashboard') }}" variant="ghost" size="sm">&larr; Admin Dashboard</x-button>

            <form method="GET" action="{{ route('admin.users.index') }}" class="flex gap-2">
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search name or email..."
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm"
                >
                <x-button type="submit" variant="secondary" size="sm">Filter</x-button>
            </form>
        </div>

        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Workspaces</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </x-slot:head>
            @foreach ($users as $managedUser)
                <tr>
                    <td class="px-4 py-3">
                        <p class="font-medium text-slate-900">{{ $managedUser->name }}</p>
                        <p class="text-xs text-slate-500">{{ $managedUser->email }}</p>
                    </td>
                    <td class="px-4 py-3">{{ $managedUser->workspaces_count }}</td>
                    <td class="px-4 py-3">
                        <x-badge :variant="$managedUser->isPlatformAdmin() ? 'brand' : 'neutral'" size="sm">
                            {{ $managedUser->isPlatformAdmin() ? 'Platform Admin' : 'User' }}
                        </x-badge>
                    </td>
                    <td class="px-4 py-3">
                        <x-badge :variant="$managedUser->isActive() ? 'success' : 'danger'" size="sm">
                            {{ $managedUser->isActive() ? 'Active' : 'Suspended' }}
                        </x-badge>
                    </td>
                    <td class="px-4 py-3 text-right">
                        @if ((int) $managedUser->id !== (int) auth()->id())
                            <form method="POST" action="{{ route('admin.users.toggle-active', $managedUser) }}">
                                @csrf
                                <x-button type="submit" variant="secondary" size="sm">
                                    {{ $managedUser->isActive() ? 'Suspend' : 'Reactivate' }}
                                </x-button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>

        <x-pagination :paginator="$users" />
    </div>
</x-app-layout>
