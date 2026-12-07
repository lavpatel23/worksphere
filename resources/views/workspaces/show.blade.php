<x-app-layout>
    <x-slot:title>{{ $workspace->name }}</x-slot:title>
    <x-slot:header>{{ $workspace->name }}</x-slot:header>

    <!-- Workspace Hero Banner -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-start gap-4">
                <x-workspace-logo :workspace="$workspace" size="lg" />
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $workspace->name }}</h1>
                        <x-badge :variant="$role->badgeVariant()">{{ $role->label() }}</x-badge>
                        <x-badge :variant="$workspace->status->badgeVariant()">{{ $workspace->status->label() }}</x-badge>
                    </div>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $workspace->description ?: 'Isolated tenant workspace for projects, teams, and billing.' }}
                    </p>
                    <p class="mt-2 text-xs text-slate-400">
                        Slug: <code class="font-mono text-slate-600">{{ $workspace->slug }}</code>
                        &middot; Owner: <span class="font-medium text-slate-600">{{ $workspace->owner->name }}</span>
                        &middot; Timezone: {{ $settings['timezone'] }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <x-button href="{{ route('workspaces.projects.index', $workspace) }}" variant="secondary">
                    Projects ({{ $workspace->projects_count }})
                </x-button>
                <x-button href="{{ route('workspaces.members.index', $workspace) }}" variant="secondary">
                    Team Members ({{ $workspace->members_count }})
                </x-button>
                @if ($role->canManageProjects())
                    <x-button href="{{ route('workspaces.reports.index', $workspace) }}" variant="secondary">
                        Reports
                    </x-button>
                @endif

                @can('update', $workspace)
                    <x-button href="{{ route('workspaces.edit', $workspace) }}">
                        Workspace Settings
                    </x-button>
                @endcan
            </div>
        </div>
    </div>

    <!-- Workspace KPI Summary -->
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Your Workspace Role</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $role->label() }}</p>
            <p class="mt-2 text-xs text-slate-500">Scoped strictly to {{ $workspace->name }}.</p>
        </x-card>

        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Team Members</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $workspace->members_count }}</p>
            <p class="mt-2 text-xs text-slate-500">Email invitations unlock in Phase 3.</p>
        </x-card>

        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Workspace Projects</p>
            <div class="mt-2 flex items-center justify-between">
                <p class="text-2xl font-bold text-slate-900">{{ $workspace->projects_count }}</p>
                <x-button href="{{ route('workspaces.projects.index', $workspace) }}" variant="ghost" size="sm">View &rarr;</x-button>
            </div>
            <p class="mt-2 text-xs text-slate-500">Kanban task boards arrive in Phase 5.</p>
        </x-card>

        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Subscription Plan</p>
            <div class="mt-2 flex items-center justify-between">
                <p class="text-2xl font-bold text-slate-900">{{ $workspace->effectivePlan()->name }}</p>
                @can('manageBilling', $workspace)
                    <x-button href="{{ route('workspaces.billing.index', $workspace) }}" variant="ghost" size="sm">Manage &rarr;</x-button>
                @endcan
            </div>
            <p class="mt-2 text-xs text-slate-500">Workspace-owned Stripe subscription.</p>
        </x-card>
    </div>

    <!-- Recent Members Snapshot & Permissions Summary -->
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-card title="Workspace Members" description="Active members participating in this workspace.">
                <x-slot:header>
                    <x-button href="{{ route('workspaces.members.index', $workspace) }}" variant="ghost" size="sm">
                        Manage all &rarr;
                    </x-button>
                </x-slot:header>

                <div class="divide-y divide-slate-100">
                    @foreach ($workspace->members as $member)
                        <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-user-avatar :user="$member" size="sm" />
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-900">{{ $member->name }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ $member->email }}</p>
                                </div>
                            </div>
                            <x-badge :variant="$member->membership->role->badgeVariant()" size="sm">
                                {{ $member->membership->role->label() }}
                            </x-badge>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>

        <x-card title="Role Capabilities" description="Permissions granted to your current role.">
            <ul class="space-y-2.5 text-sm text-slate-600">
                <li class="flex items-center justify-between">
                    <span>Manage workspace settings</span>
                    <x-badge :variant="$role->canManageSettings() ? 'success' : 'neutral'" size="sm">
                        {{ $role->canManageSettings() ? 'Allowed' : 'No' }}
                    </x-badge>
                </li>
                <li class="flex items-center justify-between">
                    <span>Manage team members</span>
                    <x-badge :variant="$role->canManageMembers() ? 'success' : 'neutral'" size="sm">
                        {{ $role->canManageMembers() ? 'Allowed' : 'No' }}
                    </x-badge>
                </li>
                <li class="flex items-center justify-between">
                    <span>Create &amp; lead projects</span>
                    <x-badge :variant="$role->canManageProjects() ? 'success' : 'neutral'" size="sm">
                        {{ $role->canManageProjects() ? 'Allowed' : 'No' }}
                    </x-badge>
                </li>
                <li class="flex items-center justify-between">
                    <span>Billing &amp; subscriptions</span>
                    <x-badge :variant="$role->canManageBilling() ? 'success' : 'neutral'" size="sm">
                        {{ $role->canManageBilling() ? 'Owner Only' : 'Restricted' }}
                    </x-badge>
                </li>
            </ul>
        </x-card>
    </div>
</x-app-layout>
