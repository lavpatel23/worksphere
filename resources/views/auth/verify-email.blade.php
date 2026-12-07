<x-guest-layout>
    <x-slot:title>Verify email</x-slot:title>

    <div class="space-y-4">
        <div>
            <x-badge variant="warning" class="mb-3">Verification required</x-badge>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Verify your email address</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                Before accessing your WorkSphere dashboard, please click the verification link we sent to
                <span class="font-semibold text-slate-800">{{ auth()->user()->email }}</span>.
            </p>
        </div>

        @if (session('status') === 'verification-link-sent')
            <x-alert type="success">
                A fresh verification link has been sent to your email address.
            </x-alert>
        @endif

        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
            <form method="POST" action="{{ route('verification.send') }}" class="w-full sm:w-auto">
                @csrf
                <x-button type="submit" class="w-full">
                    Resend verification email
                </x-button>
            </form>

            <div class="flex items-center gap-3">
                <a href="{{ route('profile.edit') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                    Update email
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm font-medium text-slate-500 hover:text-slate-800 cursor-pointer">
                        Sign out
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>
