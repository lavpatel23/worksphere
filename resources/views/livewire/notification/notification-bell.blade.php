<div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button
        type="button"
        @click="open = ! open"
        class="relative rounded-full p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-700 transition cursor-pointer"
        aria-label="Notifications"
    >
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>

        @if ($this->unreadCount > 0)
            <span class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-indigo-600 px-1 text-[10px] font-bold text-white">
                {{ $this->unreadCount > 99 ? '99+' : $this->unreadCount }}
            </span>
        @endif
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition
        class="absolute right-0 z-40 mt-2 w-80 sm:w-96 rounded-xl bg-white shadow-xl ring-1 ring-slate-200 overflow-hidden"
    >
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <span class="text-sm font-semibold text-slate-900">Notifications</span>
            @if ($this->unreadCount > 0)
                <button
                    type="button"
                    wire:click="markAllAsRead"
                    class="text-xs font-medium text-indigo-600 hover:text-indigo-500 cursor-pointer"
                >
                    Mark all read
                </button>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
            @forelse ($this->recentNotifications as $notification)
                <div
                    wire:key="bell-notif-{{ $notification->id }}"
                    @class([
                        'px-4 py-3 text-sm transition',
                        'bg-indigo-50/40' => $notification->read_at === null,
                    ])
                >
                    <p class="text-slate-800">{{ $notification->data['message'] ?? 'New notification' }}</p>
                    <div class="mt-1.5 flex items-center justify-between text-xs text-slate-400">
                        <span>{{ $notification->created_at->diffForHumans() }}</span>
                        @if ($notification->read_at === null)
                            <button
                                type="button"
                                wire:click="markAsRead('{{ $notification->id }}')"
                                class="font-medium text-indigo-600 hover:text-indigo-500 cursor-pointer"
                            >
                                Mark read
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-4 py-8 text-center text-sm text-slate-500">
                    You're all caught up.
                </div>
            @endforelse
        </div>

        <div class="border-t border-slate-100 bg-slate-50 px-4 py-2.5 text-center">
            <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-500">
                View all notifications &rarr;
            </a>
        </div>
    </div>
</div>
