@php
    $isWorkspaceContext = $workspace !== null;
@endphp

@if ($isWorkspaceContext)
    <x-app-layout>
        <x-slot:title>Plans &amp; Pricing — {{ $workspace->name }}</x-slot:title>
        <x-slot:header>{{ $workspace->name }} &middot; Plans &amp; Pricing</x-slot:header>
        @include('billing.partials.pricing-content')
    </x-app-layout>
@else
    <!DOCTYPE html>
    <html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Pricing — {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-full font-sans text-slate-900 antialiased">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}"><x-application-logo /></a>
                <div class="flex items-center gap-3">
                    @auth
                        <x-button href="{{ route('dashboard') }}">Dashboard</x-button>
                    @else
                        <x-button href="{{ route('login') }}" variant="ghost">Sign in</x-button>
                        <x-button href="{{ route('register') }}">Get Started</x-button>
                    @endauth
                </div>
            </div>
        </header>
        <main class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            @include('billing.partials.pricing-content')
        </main>
        @livewireScripts
    </body>
    </html>
@endif
