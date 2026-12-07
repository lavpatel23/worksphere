<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') &mdash; @yield('title') | {{ config('app.name', 'WorkSphere') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="h-full bg-slate-50 text-slate-900 antialiased" style="font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
    <main class="min-h-full flex flex-col items-center justify-center px-6 py-16">
        <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-8 shadow-sm text-center">
            <div class="mx-auto mb-5 inline-flex items-center gap-2 rounded-full bg-indigo-50 px-3.5 py-1 text-xs font-semibold tracking-wide text-indigo-700">
                <span>{{ config('app.name', 'WorkSphere') }}</span>
                <span aria-hidden="true">&bull;</span>
                <span>HTTP @yield('code')</span>
            </div>

            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                @yield('title')
            </h1>

            <p class="mt-3 text-sm leading-6 text-slate-600">
                @yield('message')
            </p>

            <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ url('/') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                    {{ __('Return Home') }}
                </a>
                @hasSection('secondary_action')
                    @yield('secondary_action')
                @endif
            </div>
        </div>
    </main>
</body>
</html>
