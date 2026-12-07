<x-app-layout>
    <x-slot:title>Webhook Monitor — Platform Admin</x-slot:title>
    <x-slot:header>Platform Admin &middot; Stripe Webhook Failures &amp; Audit</x-slot:header>

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button href="{{ route('admin.dashboard') }}" variant="ghost" size="sm">&larr; Admin Dashboard</x-button>

            <div class="flex gap-2">
                <x-button href="{{ route('admin.webhooks.index') }}" :variant="$statusFilter === '' ? 'primary' : 'secondary'" size="sm">All</x-button>
                <x-button href="{{ route('admin.webhooks.index', ['status' => 'failed']) }}" :variant="$statusFilter === 'failed' ? 'danger' : 'secondary'" size="sm">Failed Only</x-button>
            </div>
        </div>

        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">Event Type</th>
                    <th class="px-4 py-3">Workspace</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Error</th>
                    <th class="px-4 py-3">Processed</th>
                </tr>
            </x-slot:head>
            @forelse ($events as $event)
                <tr>
                    <td class="px-4 py-3 font-mono text-xs text-slate-900">{{ $event->type }}</td>
                    <td class="px-4 py-3 text-xs">{{ $event->workspace?->name ?? 'N/A' }}</td>
                    <td class="px-4 py-3">
                        <x-badge :variant="$event->status === 'processed' ? 'success' : 'danger'" size="sm">
                            {{ $event->status }}
                        </x-badge>
                    </td>
                    <td class="px-4 py-3 text-xs text-rose-600">{{ $event->error_message ?: '—' }}</td>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ $event->created_at->diffForHumans() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">No webhook events found.</td>
                </tr>
            @endforelse
        </x-table>

        <x-pagination :paginator="$events" />
    </div>
</x-app-layout>
