<x-guest-layout>
    <x-slot:title>Create account</x-slot:title>

    <div class="mb-6">
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Create your account</h2>
        <p class="mt-1 text-sm text-slate-500">Start organizing projects and teams in seconds.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <x-input
            label="Full name"
            name="name"
            :value="old('name')"
            placeholder="Alex Morgan"
            required
            autofocus
            autocomplete="name"
        />

        <x-input
            label="Work email"
            name="email"
            type="email"
            :value="old('email', request('email'))"
            placeholder="alex@company.com"
            required
            autocomplete="username"
        />

        <x-select
            label="Timezone"
            name="timezone"
            :selected="old('timezone', 'UTC')"
            required
        >
            @foreach ($timezones as $tz)
                <option value="{{ $tz }}" @selected(old('timezone', 'UTC') === $tz)>{{ $tz }}</option>
            @endforeach
        </x-select>

        <x-input
            label="Password"
            name="password"
            type="password"
            placeholder="At least 8 characters with letters & numbers"
            required
            autocomplete="new-password"
        />

        <x-input
            label="Confirm password"
            name="password_confirmation"
            type="password"
            placeholder="Re-enter your password"
            required
            autocomplete="new-password"
        />

        <x-button type="submit" class="w-full" size="lg">
            Create account
        </x-button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-500">
            Sign in
        </a>
    </p>
</x-guest-layout>
