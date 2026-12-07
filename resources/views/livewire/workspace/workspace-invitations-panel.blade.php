<div class="space-y-6">
    @can('create', [\App\Models\WorkspaceInvitation::class, $this->workspace])
        <x-card title="Invite Team Member" description="Send a secure, expiring workspace invitation link via email.">
            <form wire:submit="sendInvitation" class="grid gap-4 sm:grid-cols-12 items-start">
                <div class="sm:col-span-5">
                    <label for="invite_email" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Email address <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="invite_email"
                        type="email"
                        wire:model="email"
                        placeholder="colleague@company.com"
                        required
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-xs placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                    @error('email')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-3">
                    <label for="invite_role" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Role
                    </label>
                    <select
                        id="invite_role"
                        wire:model="role"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                        @foreach ($this->invitableRoles as $invitableRole)
                            <option value="{{ $invitableRole->value }}">{{ $invitableRole->label() }}</option>
                        @endforeach
                    </select>
                    @error('role')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="invite_expiry" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Expires (days)
                    </label>
                    <input
                        id="invite_expiry"
                        type="number"
                        min="1"
                        max="30"
                        wire:model="expiresInDays"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                    @error('expiresInDays')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2 sm:pt-7">
                    <x-button type="submit" class="w-full">
                        Send Invite
                    </x-button>
                </div>
            </form>
        </x-card>
    @endcan

    <x-card title="Workspace Invitations" description="Track pending, accepted, declined, expired, and revoked invitations.">
        <x-slot:header>
            <select
                wire:model.live="statusFilter"
                class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>
        </x-slot:header>

        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">Invitee Email</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Invited By</th>
                    <th class="px-4 py-3">Expires</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </x-slot:head>

            @forelse ($this->invitations as $invitation)
                @php
                    $effectiveStatus = ($invitation->isPending() && $invitation->isExpired())
                        ? \App\Enums\InvitationStatus::Expired
                        : $invitation->status;
                @endphp
                <tr wire:key="invitation-row-{{ $invitation->id }}">
                    <td class="px-4 py-3 font-medium text-slate-900">
                        {{ $invitation->email }}
                    </td>
                    <td class="px-4 py-3">
                        <x-badge :variant="$invitation->role->badgeVariant()" size="sm">
                            {{ $invitation->role->label() }}
                        </x-badge>
                    </td>
                    <td class="px-4 py-3">
                        <x-badge :variant="$effectiveStatus->badgeVariant()" size="sm">
                            {{ $effectiveStatus->label() }}
                        </x-badge>
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-600">
                        {{ $invitation->inviter->name }}
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-500">
                        {{ $invitation->expires_at->diffForHumans() }}
                    </td>
                    <td class="px-4 py-3 text-right">
                        @if ($effectiveStatus === \App\Enums\InvitationStatus::Pending)
                            <div class="inline-flex items-center gap-1.5">
                                @can('resend', $invitation)
                                    <x-button
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        wire:click="resend({{ $invitation->id }})"
                                    >
                                        Resend
                                    </x-button>
                                @endcan

                                @can('revoke', $invitation)
                                    <x-button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                        wire:click="revoke({{ $invitation->id }})"
                                        wire:confirm="Revoke the pending invitation for {{ $invitation->email }}?"
                                    >
                                        Revoke
                                    </x-button>
                                @endcan
                            </div>
                        @else
                            <span class="text-xs text-slate-400">&mdash;</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">
                        No invitations found for this workspace.
                    </td>
                </tr>
            @endforelse
        </x-table>

        <x-pagination :paginator="$this->invitations" />
    </x-card>
</div>
