<div class="space-y-4">
    <!-- Filter Bar -->
    <div class="flex flex-col sm:flex-row gap-3 justify-between">
        <div class="flex-1 max-w-sm">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search members by name, email, or title..."
                class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-xs placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
        </div>

        <div class="w-full sm:w-52">
            <select
                wire:model.live="roleFilter"
                class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
                <option value="">All workspace roles</option>
                @foreach (\App\Enums\WorkspaceRole::cases() as $roleCase)
                    <option value="{{ $roleCase->value }}">{{ $roleCase->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Member</th>
                <th class="px-4 py-3">Role</th>
                <th class="px-4 py-3">Joined</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </x-slot:head>

        @forelse ($this->members as $member)
            @php
                $memberRole = $member->membership->role;
                $isOwner = (int) $this->workspace->owner_id === (int) $member->id;
                $isSelf = (int) auth()->id() === (int) $member->id;
                $canManage = $this->actorRole?->canManageMembers() ?? false;
                $canModifyThisMember = $canManage
                    && ! $isOwner
                    && ! ($this->actorRole === \App\Enums\WorkspaceRole::Admin && $memberRole === \App\Enums\WorkspaceRole::Admin);
            @endphp
            <tr wire:key="member-row-{{ $member->id }}">
                <td class="px-4 py-3">
                    <div class="flex items-center gap-3">
                        <x-user-avatar :user="$member" size="sm" />
                        <div class="min-w-0">
                            <p class="font-medium text-slate-900">
                                {{ $member->name }}
                                @if ($isSelf)
                                    <span class="text-xs font-normal text-slate-400">(You)</span>
                                @endif
                            </p>
                            <p class="text-xs text-slate-500">
                                {{ $member->email }}
                                @if ($member->job_title)
                                    &middot; {{ $member->job_title }}
                                @endif
                            </p>
                        </div>
                    </div>
                </td>

                <td class="px-4 py-3">
                    @if ($canModifyThisMember)
                        <select
                            wire:change="updateRole({{ $member->id }}, $event.target.value)"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                            @foreach ($assignableRoles as $assignableRole)
                                @if ($this->actorRole === \App\Enums\WorkspaceRole::Owner || $assignableRole !== \App\Enums\WorkspaceRole::Admin)
                                    <option
                                        value="{{ $assignableRole->value }}"
                                        @selected($memberRole === $assignableRole)
                                    >
                                        {{ $assignableRole->label() }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    @else
                        <x-badge :variant="$memberRole->badgeVariant()">
                            {{ $memberRole->label() }}
                        </x-badge>
                    @endif
                </td>

                <td class="px-4 py-3 text-xs text-slate-500">
                    {{ $member->membership->joined_at?->diffForHumans() ?? 'Recently' }}
                </td>

                <td class="px-4 py-3 text-right">
                    @if ($canModifyThisMember && ! $isSelf)
                        <x-button
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                            wire:click="removeMember({{ $member->id }})"
                            wire:confirm="Remove {{ $member->name }} from this workspace?"
                        >
                            Remove
                        </x-button>
                    @elseif ($isOwner)
                        <span class="text-xs text-slate-400">Owner</span>
                    @else
                        <span class="text-xs text-slate-400">&mdash;</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">
                    No workspace members match your search criteria.
                </td>
            </tr>
        @endforelse
    </x-table>

    <x-pagination :paginator="$this->members" />
</div>
