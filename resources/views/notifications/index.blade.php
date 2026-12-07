<x-app-layout>
    <x-slot:title>Notifications</x-slot:title>
    <x-slot:header>Notifications</x-slot:header>

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-2">
                <x-button
                    href="{{ route('notifications.index') }}"
                    :variant="$filter !== 'unread' ? 'primary' : 'secondary'"
                    size="sm"
                >
                    All
                </x-button>
                <x-button
                    href="{{ route('notifications.index', ['filter' => 'unread']) }}"
                    :variant="$filter === 'unread' ? 'primary' : 'secondary'"
                    size="sm"
                >
                    Unread ({{ $unreadCount }})
                </x-button>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <x-button type="submit" variant="secondary" size="sm">
                        Mark All as Read
                    </x-button>
                </form>
            @endif
        </div>

        <x-card :padding="false">
            <div class="divide-y divide-slate-100">
                @forelse ($notifications as $notification)
                    <div @class([
                        'flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-6 py-4',
                        'bg-indigo-50/35' => $notification->read_at === null,
                    ])>
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                @if ($notification->read_at === null)
                                    <span class="h-2 w-2 rounded-full bg-indigo-600"></span>
                                @endif
                                <p class="text-sm font-medium text-slate-900">
                                    {{ $notification->data['message'] ?? 'Notification' }}
                                </p>
                            </div>
                            <p class="text-xs text-slate-400">
                                {{ $notification->created_at->diffForHumans() }}
                                @if ($notification->read_at)
                                    &middot; Read {{ $notification->read_at->diffForHumans() }}
                                @endif
                            </p>
                        </div>

                        @if ($notification->read_at === null)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <x-button type="submit" variant="secondary" size="sm">
                                    Mark as Read
                                </x-button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="px-6 py-12 text-center text-sm text-slate-500">
                        No notifications to display.
                    </div>
                @endforelse
            </div>
        </x-card>

        <x-pagination :paginator="$notifications" />
    </div>
</x-app-layout>
