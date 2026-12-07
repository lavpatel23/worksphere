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
<body class="min-h-full font-sans text-slate-900 antialiased">
    <div class="min-h-screen grid lg:grid-cols-2">
        <!-- Brand Showcase Panel -->
        <div class="hidden lg:flex flex-col justify-between bg-slate-900 px-12 py-12 text-white relative overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-indigo-600/20 via-slate-900 to-violet-700/20 pointer-events-none"></div>

            <div class="relative z-10">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-600/30">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.6 9h16.8M3.6 15h16.8M12 3a14.5 14.5 0 010 18M12 3a14.5 14.5 0 000 18" />
                        </svg>
                    </div>
                    <span class="text-xl font-bold tracking-tight text-white">Work<span class="text-indigo-400">Sphere</span></span>
                </a>
            </div>

            <div class="relative z-10 max-w-md space-y-6">
                <span class="inline-flex items-center rounded-full bg-indigo-500/15 px-3 py-1 text-xs font-medium text-indigo-300 ring-1 ring-inset ring-indigo-400/30">
                    Multi-Tenant SaaS Platform
                </span>
                <h1 class="text-3xl font-bold tracking-tight text-white sm:text-4xl">
                    Ship projects faster across every team and workspace.
                </h1>
                <p class="text-base leading-relaxed text-slate-300">
                    Organize workspaces, coordinate sprints on live Kanban boards, manage milestones, and scale with workspace-scoped billing.
                </p>

                <dl class="grid grid-cols-2 gap-4 pt-4 border-t border-slate-800">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-slate-400">Isolation</dt>
                        <dd class="mt-1 text-sm font-semibold text-white">Strict Tenant Boundaries</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-slate-400">Security</dt>
                        <dd class="mt-1 text-sm font-semibold text-white">Session & Policy Guards</dd>
                    </div>
                </dl>
            </div>

            <div class="relative z-10 text-xs text-slate-400">
                &copy; {{ date('Y') }} WorkSphere SaaS. Built with Laravel 13, Livewire 4 &amp; Tailwind CSS.
            </div>
        </div>

        <!-- Form Column -->
        <div class="flex flex-col justify-center px-6 py-12 sm:px-12 lg:px-16 bg-slate-50">
            <div class="mx-auto w-full max-w-md">
                <div class="mb-8 flex justify-center lg:hidden">
                    <a href="{{ route('home') }}">
                        <x-application-logo />
                    </a>
                </div>

                @if (session('status'))
                    <x-alert type="success" class="mb-6">
                        {{ session('status') }}
                    </x-alert>
                @endif

                <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-xs">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>

    @livewireScripts
</body>
</html>
