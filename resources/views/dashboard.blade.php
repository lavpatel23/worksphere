<x-app-layout>
    <x-slot:title>Dashboard</x-slot:title>
    <x-slot:header>Dashboard</x-slot:header>

    <!-- Welcome Hero Banner -->
    <div class="rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-indigo-950 p-6 sm:p-8 text-white shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <x-user-avatar :user="$user" size="lg" />
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-bold tracking-tight">
                            Welcome back, {{ $user->name }}
                        </h1>
                        @if ($user->isPlatformAdmin())
                            <x-badge variant="brand">Platform Admin</x-badge>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-slate-300">
                        {{ $user->job_title ?: 'WorkSphere Member' }} &middot; Timezone: {{ $user->timezone }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                @if ($currentWorkspace)
                    <x-button href="{{ route('workspaces.show', $currentWorkspace) }}">
                        Open {{ $currentWorkspace->name }}
                    </x-button>
                @else
                    <x-button href="{{ route('workspaces.create') }}">
                        + Create Workspace
                    </x-button>
                @endif
                <x-button href="{{ route('profile.edit') }}" variant="secondary">
                    Profile &amp; Security
                </x-button>
            </div>
        </div>
    </div>

    <!-- Foundation Metric Cards -->
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Account Status</p>
            <div class="mt-2 flex items-center justify-between">
                <p class="text-2xl font-bold text-slate-900">Active</p>
                <x-badge variant="success">Verified</x-badge>
            </div>
            <p class="mt-2 text-xs text-slate-500">Protected by auth &amp; active-account middleware.</p>
        </x-card>

        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Active Sessions</p>
            <div class="mt-2 flex items-center justify-between">
                <p class="text-2xl font-bold text-slate-900">{{ $sessionsCount }}</p>
                <x-badge variant="neutral">Database</x-badge>
            </div>
            <p class="mt-2 text-xs text-slate-500">Tracked in real time with device revocation.</p>
        </x-card>

        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Last Sign-In</p>
            <div class="mt-2">
                <p class="text-lg font-bold text-slate-900">
                    {{ $user->last_login_at ? $user->last_login_at->timezone($user->timezone)->diffForHumans() : 'First session' }}
                </p>
            </div>
            <p class="mt-2 text-xs text-slate-500">
                IP: {{ $user->last_login_ip ?: request()->ip() }}
            </p>
        </x-card>

        <x-card>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Workspaces</p>
            <div class="mt-2 flex items-center justify-between">
                <p class="text-2xl font-bold text-slate-900">{{ $workspacesCount }}</p>
                @if ($currentWorkspaceRole)
                    <x-badge :variant="$currentWorkspaceRole->badgeVariant()" size="sm">{{ $currentWorkspaceRole->label() }}</x-badge>
                @else
                    <x-badge variant="brand" size="sm">Phase 2</x-badge>
                @endif
            </div>
            <p class="mt-2 text-xs text-slate-500">
                @if ($currentWorkspace)
                    Active: {{ $currentWorkspace->name }} ({{ $currentWorkspace->members_count }} {{ Str::plural('member', $currentWorkspace->members_count) }})
                @else
                    Create a workspace to begin collaborating.
                @endif
            </p>
        </x-card>
    </div>

    <!-- Livewire 4 Interactive Overview -->
    <livewire:dashboard.account-overview />
</x-app-layout>
