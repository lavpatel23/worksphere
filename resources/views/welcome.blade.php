<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-white">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} — Multi-Tenant Project Management &amp; Collaboration</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-gradient-to-b from-slate-50 via-white to-slate-50 font-sans text-slate-900 antialiased">
    <header class="border-b border-slate-200/80 bg-white/80 backdrop-blur-md sticky top-0 z-30">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}">
                <x-application-logo />
            </a>

            <div class="flex items-center gap-3">
                <x-button href="{{ route('pricing') }}" variant="ghost">
                    Pricing
                </x-button>
                @auth
                    <x-button href="{{ route('dashboard') }}" variant="primary">
                        Open Dashboard
                    </x-button>
                @else
                    <x-button href="{{ route('login') }}" variant="ghost">
                        Sign in
                    </x-button>
                    <x-button href="{{ route('register') }}" variant="primary">
                        Get Started Free
                    </x-button>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-3xl text-center space-y-6">
            <x-badge variant="brand">Built with Laravel 13 &amp; Livewire 4</x-badge>

            <h1 class="text-4xl font-bold tracking-tight text-slate-900 sm:text-6xl">
                Multi-tenant project management engineered for growing teams.
            </h1>

            <p class="text-lg leading-relaxed text-slate-600">
                WorkSphere unifies isolated company workspaces, role-based collaboration, interactive Kanban workflows, real-time notifications, and Stripe-powered subscriptions.
            </p>

            <div class="flex flex-wrap items-center justify-center gap-4 pt-2">
                @auth
                    <x-button href="{{ route('dashboard') }}" size="lg">
                        Go to Dashboard
                    </x-button>
                @else
                    <x-button href="{{ route('register') }}" size="lg">
                        Create Your Account
                    </x-button>
                    <x-button href="{{ route('login') }}" variant="secondary" size="lg">
                        Sign In
                    </x-button>
                @endauth
            </div>
        </div>

        <div class="mt-20 grid gap-6 sm:grid-cols-3">
            <x-card title="Multi-Tenant Workspaces">
                <p class="text-sm text-slate-600 leading-relaxed">
                    Strict workspace isolation with per-tenant roles for Owners, Admins, Project Managers, and Members.
                </p>
            </x-card>

            <x-card title="Interactive Kanban &amp; Tasks">
                <p class="text-sm text-slate-600 leading-relaxed">
                    Livewire-powered drag-and-drop boards, milestones, private file attachments, mentions, and audit activity logs.
                </p>
            </x-card>

            <x-card title="Workspace Stripe Billing">
                <p class="text-sm text-slate-600 leading-relaxed">
                    Laravel Cashier integration with Free, Pro, and Enterprise tiers, webhook idempotency, and server-side plan limits.
                </p>
            </x-card>
        </div>
    </main>
</body>
</html>
