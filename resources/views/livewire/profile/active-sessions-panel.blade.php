<div>
    <x-card title="Active Browser Sessions" description="Manage and sign out active sessions across other browsers and devices.">
        <x-slot:header>
            @if ($this->sessions->count() > 1)
                <x-button
                    type="button"
                    variant="secondary"
                    size="sm"
                    wire:click="confirmLogoutOtherSessions"
                >
                    Sign Out Other Devices
                </x-button>
            @endif
        </x-slot:header>

        @if ($this->sessions->isEmpty())
            <div class="rounded-lg border border-dashed border-slate-200 p-6 text-center text-sm text-slate-500">
                Session tracking is active when using the <code class="font-mono text-xs text-slate-700">database</code> session driver.
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3">Device &amp; Browser</th>
                        <th class="px-4 py-3">IP Address</th>
                        <th class="px-4 py-3">Last Active</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </x-slot:head>

                @foreach ($this->sessions as $session)
                    <tr wire:key="session-{{ $session['id'] }}">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2.5">
                                <span class="font-medium text-slate-900">{{ $session['platform'] }} &middot; {{ $session['browser'] }}</span>
                                @if ($session['is_current_device'])
                                    <x-badge variant="success" size="sm">This device</x-badge>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">
                            {{ $session['ip_address'] }}
                        </td>
                        <td class="px-4 py-3 text-slate-500">
                            {{ $session['last_active'] }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if (! $session['is_current_device'])
                                <x-button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    wire:click="revokeSession('{{ $session['id'] }}')"
                                >
                                    Revoke
                                </x-button>
                            @else
                                <span class="text-xs text-slate-400">Active</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-card>

    @if ($confirmingLogoutOthers)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 px-4 backdrop-blur-xs" role="dialog" aria-modal="true">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl ring-1 ring-slate-200">
                <h3 class="text-lg font-semibold text-slate-900">Sign out other browser sessions</h3>
                <p class="mt-1.5 text-sm text-slate-500">
                    @if (auth()->user()->hasPassword())
                        Please enter your password to confirm signing out of all other sessions across your devices.
                    @else
                        Confirm signing out of all other browser sessions across your devices.
                    @endif
                </p>

                <form wire:submit="logoutOtherSessions" class="mt-4 space-y-4">
                    @if (auth()->user()->hasPassword())
                        <div>
                            <label for="session_current_password" class="block text-sm font-medium text-slate-700">
                                Current Password
                            </label>
                            <input
                                id="session_current_password"
                                type="password"
                                wire:model="currentPassword"
                                class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                placeholder="••••••••"
                            >
                            @error('currentPassword')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <x-button type="button" variant="secondary" wire:click="$set('confirmingLogoutOthers', false)">
                            Cancel
                        </x-button>
                        <x-button type="submit" variant="danger">
                            Sign Out Other Sessions
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
