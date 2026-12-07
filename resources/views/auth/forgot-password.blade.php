<x-guest-layout>
    <x-slot:title>Forgot password</x-slot:title>

    <div class="mb-6">
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Reset your password</h2>
        <p class="mt-1 text-sm text-slate-500">
            Enter your account email and we will send you a secure password reset link.
        </p>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <x-input
            label="Email address"
            name="email"
            type="email"
            :value="old('email')"
            placeholder="you@company.com"
            required
            autofocus
        />

        <x-button type="submit" class="w-full" size="lg">
            Email password reset link
        </x-button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Remembered your password?
        <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-500">
            Back to sign in
        </a>
    </p>
</x-guest-layout>
