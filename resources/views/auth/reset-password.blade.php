<x-guest-layout>
    <x-slot:title>Set new password</x-slot:title>

    <div class="mb-6">
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Choose a new password</h2>
        <p class="mt-1 text-sm text-slate-500">Use a strong password with letters and numbers.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-input
            label="Email address"
            name="email"
            type="email"
            :value="old('email', $request->email)"
            required
            autofocus
            autocomplete="username"
        />

        <x-input
            label="New password"
            name="password"
            type="password"
            required
            autocomplete="new-password"
        />

        <x-input
            label="Confirm new password"
            name="password_confirmation"
            type="password"
            required
            autocomplete="new-password"
        />

        <x-button type="submit" class="w-full" size="lg">
            Reset password
        </x-button>
    </form>
</x-guest-layout>
