<x-guest-layout>
    <x-slot:title>Sign in</x-slot:title>

    <div class="mb-6">
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Welcome back</h2>
        <p class="mt-1 text-sm text-slate-500">Sign in to your WorkSphere account to continue.</p>
    </div>

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <x-input
            label="Email address"
            name="email"
            type="email"
            :value="old('email')"
            placeholder="you@company.com"
            required
            autofocus
            autocomplete="username"
        />

        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <label for="password" class="block text-sm font-medium text-slate-700">
                    Password <span class="text-rose-500">*</span>
                </label>
                <a href="{{ route('password.request') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500">
                    Forgot password?
                </a>
            </div>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
                placeholder="••••••••"
                class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
            <input
                type="checkbox"
                name="remember"
                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
            >
            <span>Keep me signed in</span>
        </label>

        <x-button type="submit" class="w-full" size="lg">
            Sign in
        </x-button>
    </form>

    @if ($googleEnabled)
        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-slate-200"></div>
            </div>
            <div class="relative flex justify-center text-xs uppercase">
                <span class="bg-white px-3 text-slate-400">Or continue with</span>
            </div>
        </div>

        <x-button href="{{ route('auth.google.redirect') }}" variant="secondary" class="w-full">
            <svg class="h-4 w-4" viewBox="0 0 24 24">
                <path fill="#EA4335" d="M12 10.2v3.9h5.4c-.2 1.3-1.5 3.9-5.4 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.4 14.6 2.5 12 2.5 6.8 2.5 2.5 6.8 2.5 12S6.8 21.5 12 21.5c6.9 0 9.1-4.8 9.1-7.3 0-.5-.1-.9-.1-1.3H12z"/>
            </svg>
            Continue with Google
        </x-button>
    @endif

    <p class="mt-6 text-center text-sm text-slate-500">
        New to WorkSphere?
        <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-500">
            Create an account
        </a>
    </p>
</x-guest-layout>
