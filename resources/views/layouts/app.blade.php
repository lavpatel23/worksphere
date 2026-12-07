<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title.' — '.config('app.name') : config('app.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full font-sans text-slate-900 antialiased" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen flex bg-slate-50">
        <!-- Mobile Sidebar Backdrop -->
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-xs lg:hidden"
        ></div>

        <!-- Sidebar -->
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 flex w-68 flex-col border-r border-slate-200 bg-white transition-transform duration-200 ease-in-out lg:static lg:z-auto"
        >
            <!-- Brand Header -->
            <div class="flex h-16 items-center justify-between border-b border-slate-100 px-5">
                <a href="{{ route('dashboard') }}">
                    <x-application-logo />
                </a>
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 lg:hidden cursor-pointer"
                    aria-label="Close sidebar"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Livewire 4 Workspace Switcher -->
            <div class="border-b border-slate-100 p-4">
                <livewire:workspace.workspace-switcher />
            </div>

            <!-- Primary Navigation -->
            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <p class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    Platform
                </p>

                <a
                    href="{{ route('dashboard') }}"
                    @class([
                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                        'bg-indigo-50 text-indigo-700' => request()->routeIs('dashboard'),
                        'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('dashboard'),
                    ])
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span>Dashboard</span>
                </a>

                <a
                    href="{{ route('workspaces.index') }}"
                    @class([
                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                        'bg-indigo-50 text-indigo-700' => request()->routeIs('workspaces.index', 'workspaces.create'),
                        'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('workspaces.index', 'workspaces.create'),
                    ])
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                    <span>Workspaces</span>
                </a>

                <a
                    href="{{ route('notifications.index') }}"
                    @class([
                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                        'bg-indigo-50 text-indigo-700' => request()->routeIs('notifications.*'),
                        'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('notifications.*'),
                    ])
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <span>Notifications</span>
                </a>

                <a
                    href="{{ route('profile.edit') }}"
                    @class([
                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                        'bg-indigo-50 text-indigo-700' => request()->routeIs('profile.*'),
                        'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('profile.*'),
                    ])
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>Profile &amp; Security</span>
                </a>

                @if ($currentWorkspace ?? null)
                    <div class="pt-4">
                        <p class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400 truncate">
                            {{ $currentWorkspace->name }}
                        </p>

                        <a
                            href="{{ route('workspaces.show', $currentWorkspace) }}"
                            @class([
                                'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                'bg-indigo-50 text-indigo-700' => request()->routeIs('workspaces.show'),
                                'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('workspaces.show'),
                            ])
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                            <span>Workspace Overview</span>
                        </a>

                        <a
                            href="{{ route('workspaces.projects.index', $currentWorkspace) }}"
                            @class([
                                'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                'bg-indigo-50 text-indigo-700' => request()->routeIs('workspaces.projects.*'),
                                'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('workspaces.projects.*'),
                            ])
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                            </svg>
                            <span>Projects</span>
                        </a>

                        <a
                            href="{{ route('workspaces.members.index', $currentWorkspace) }}"
                            @class([
                                'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                'bg-indigo-50 text-indigo-700' => request()->routeIs('workspaces.members.*'),
                                'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('workspaces.members.*'),
                            ])
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Members</span>
                        </a>

                        @if (($currentWorkspaceRole ?? null)?->canManageProjects())
                            <a
                                href="{{ route('workspaces.reports.index', $currentWorkspace) }}"
                                @class([
                                    'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                    'bg-indigo-50 text-indigo-700' => request()->routeIs('workspaces.reports.*'),
                                    'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('workspaces.reports.*'),
                                ])
                            >
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                                <span>Reports</span>
                            </a>
                        @endif

                        @if (($currentWorkspaceRole ?? null)?->canManageSettings())
                            <a
                                href="{{ route('workspaces.edit', $currentWorkspace) }}"
                                @class([
                                    'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                    'bg-indigo-50 text-indigo-700' => request()->routeIs('workspaces.edit'),
                                    'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('workspaces.edit'),
                                ])
                            >
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Workspace Settings</span>
                            </a>
                        @endif
                        @if (($currentWorkspaceRole ?? null)?->canManageBilling())
                            <a
                                href="{{ route('workspaces.billing.index', $currentWorkspace) }}"
                                @class([
                                    'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                    'bg-indigo-50 text-indigo-700' => request()->routeIs('workspaces.billing.*'),
                                    'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('workspaces.billing.*'),
                                ])
                            >
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                </svg>
                                <span>Billing &amp; Plans</span>
                            </a>
                        @endif
                    </div>
                @endif

                @if (auth()->user()->isPlatformAdmin())
                    <div class="pt-4">
                        <p class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            Platform Admin
                        </p>
                        <a
                            href="{{ route('admin.dashboard') }}"
                            @class([
                                'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                'bg-indigo-50 text-indigo-700' => request()->routeIs('admin.*'),
                                'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('admin.*'),
                            ])
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                            </svg>
                            <span>Admin Console</span>
                        </a>
                    </div>
                @endif
            </nav>

            <!-- Sidebar Footer -->
            @if (auth()->user()->isPlatformAdmin() && app()->environment('local'))
                <div class="border-t border-slate-100 p-4">
                    <a
                        href="/telescope"
                        target="_blank"
                        class="flex items-center justify-between rounded-lg bg-slate-900 px-3 py-2 text-xs font-medium text-white hover:bg-slate-800 transition"
                    >
                        <span>Laravel Telescope</span>
                        <span class="text-indigo-300">Debug &rarr;</span>
                    </a>
                </div>
            @endif
        </aside>

        <!-- Main Column -->
        <div class="flex flex-1 flex-col min-w-0">
            <!-- Top Navigation Bar -->
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white/95 backdrop-blur-xs px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-700 lg:hidden cursor-pointer"
                        aria-label="Open sidebar"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    @isset($header)
                        <div class="text-base font-semibold text-slate-900 sm:text-lg">
                            {{ $header }}
                        </div>
                    @endisset
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden md:block">
                        <livewire:search.global-search />
                    </div>

                    @if (! auth()->user()->hasVerifiedEmail())
                        <a href="{{ route('verification.notice') }}" class="hidden sm:inline-flex">
                            <x-badge variant="warning">Unverified Email</x-badge>
                        </a>
                    @endif

                    @if (auth()->user()->isPlatformAdmin())
                        <x-badge variant="brand" class="hidden sm:inline-flex">Platform Admin</x-badge>
                    @endif

                    <!-- Livewire 4 Real-Time Notification Bell -->
                    <livewire:notification.notification-bell />

                    <!-- User Profile Menu -->
                    <x-dropdown align="right" width="w-60">
                        <x-slot:trigger>
                            <button
                                type="button"
                                class="flex items-center gap-2.5 rounded-full py-1 pl-1 pr-2.5 hover:bg-slate-100 transition cursor-pointer"
                            >
                                <x-user-avatar :user="auth()->user()" size="sm" />
                                <div class="hidden text-left sm:block">
                                    <p class="text-sm font-medium leading-tight text-slate-800">{{ auth()->user()->name }}</p>
                                    <p class="text-[11px] leading-tight text-slate-500">{{ auth()->user()->email }}</p>
                                </div>
                                <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot:trigger>

                        <x-slot:content>
                            <div class="border-b border-slate-100 px-4 py-2.5">
                                <p class="text-xs font-medium text-slate-400">Signed in as</p>
                                <p class="truncate text-sm font-semibold text-slate-800">{{ auth()->user()->email }}</p>
                            </div>

                            <div class="py-1">
                                <x-dropdown-link href="{{ route('dashboard') }}" :active="request()->routeIs('dashboard')">
                                    Dashboard
                                </x-dropdown-link>
                                <x-dropdown-link href="{{ route('profile.edit') }}" :active="request()->routeIs('profile.*')">
                                    Profile &amp; Settings
                                </x-dropdown-link>
                            </div>

                            <div class="border-t border-slate-100 pt-1">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="flex w-full items-center gap-2.5 px-4 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                    >
                                        Sign out
                                    </button>
                                </form>
                            </div>
                        </x-slot:content>
                    </x-dropdown>
                </div>
            </header>

            <!-- Main Content -->
            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-7xl space-y-6">
                    @if (session('status'))
                        <x-alert type="success">
                            {{ session('status') }}
                        </x-alert>
                    @endif

                    @if ($errors->any() && ! request()->routeIs('profile.*'))
                        <x-alert type="error">
                            Please review the highlighted fields and try again.
                        </x-alert>
                    @endif

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    <!-- Global Toast Notification Container (Livewire + Alpine.js) -->
    <div
        x-data="{
            toasts: [],
            add(toast) {
                const id = Date.now() + Math.random();
                this.toasts.push({ id, ...toast });
                setTimeout(() => this.remove(id), 4500);
            },
            remove(id) {
                this.toasts = this.toasts.filter(t => t.id !== id);
            }
        }"
        x-on:toast.window="add($event.detail)"
        class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none"
    >
        <template x-for="toast in toasts" :key="toast.id">
            <div
                x-transition
                class="pointer-events-auto flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-sm font-medium shadow-lg"
                :class="toast.type === 'error'
                    ? 'bg-rose-50 border-rose-200 text-rose-800'
                    : 'bg-slate-900 border-slate-800 text-white'"
            >
                <span x-text="toast.message"></span>
                <button type="button" @click="remove(toast.id)" class="opacity-70 hover:opacity-100 cursor-pointer">&times;</button>
            </div>
        </template>
    </div>

    @livewireScripts
    @auth
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.Echo) {
                    window.Echo.private('App.Models.User.{{ auth()->id() }}')
                        .notification((notification) => {
                            window.Livewire?.dispatch('refresh-notifications');
                            window.dispatchEvent(new CustomEvent('toast', {
                                detail: {
                                    type: 'info',
                                    message: notification.message || 'New WorkSphere notification',
                                },
                            }));
                        });
                }
            });
        </script>
    @endauth
</body>
</html>
