<x-guest-layout>
    <x-slot:title>Workspace Invitation</x-slot:title>

    <div class="space-y-5">
        <div class="flex items-center gap-3.5">
            <x-workspace-logo :workspace="$invitation->workspace" size="md" />
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Workspace Invitation</p>
                <h2 class="text-xl font-bold text-slate-900">{{ $invitation->workspace->name }}</h2>
            </div>
        </div>

        @if (! $invitation->isActionable())
            <x-alert type="warning" :dismissible="false">
                This invitation is currently <strong>{{ strtolower($invitation->status->label()) }}</strong> and can no longer be accepted.
            </x-alert>

            <div class="pt-2">
                <x-button href="{{ auth()->check() ? route('dashboard') : route('login') }}" variant="secondary" class="w-full">
                    {{ auth()->check() ? 'Return to Dashboard' : 'Go to Sign In' }}
                </x-button>
            </div>
        @else
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600 space-y-2">
                <p>
                    <strong class="text-slate-900">{{ $invitation->inviter->name }}</strong> invited
                    <strong class="text-slate-900">{{ $invitation->email }}</strong> to join as:
                </p>
                <div class="flex items-center justify-between pt-1">
                    <x-badge :variant="$invitation->role->badgeVariant()">{{ $invitation->role->label() }}</x-badge>
                    <span class="text-xs text-slate-500">Expires {{ $invitation->expires_at->diffForHumans() }}</span>
                </div>
            </div>

            @if ($errors->any())
                <x-alert type="error" :dismissible="false">
                    {{ $errors->first() }}
                </x-alert>
            @endif

            @guest
                <p class="text-sm text-slate-600">
                    Sign in or create an account using <strong>{{ $invitation->email }}</strong> to accept this invitation.
                </p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-button href="{{ route('login') }}" class="w-full">
                        Sign In
                    </x-button>
                    <x-button href="{{ route('register', ['email' => $invitation->email]) }}" variant="secondary" class="w-full">
                        Create Account
                    </x-button>
                </div>
            @else
                @if (! $emailMatches)
                    <x-alert type="error" :dismissible="false">
                        You are signed in as <strong>{{ auth()->user()->email }}</strong>, but this invitation was sent to
                        <strong>{{ $invitation->email }}</strong>. Please sign out and sign in with the invited email address.
                    </x-alert>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-button type="submit" variant="secondary" class="w-full">
                            Sign Out &amp; Switch Account
                        </x-button>
                    </form>
                @elseif (! auth()->user()->hasVerifiedEmail())
                    <x-alert type="warning" :dismissible="false">
                        Please verify your email address before accepting workspace invitations.
                    </x-alert>
                    <x-button href="{{ route('verification.notice') }}" class="w-full">
                        Verify Email Address
                    </x-button>
                @else
                    <div class="flex flex-col sm:flex-row gap-3 pt-1">
                        <form method="POST" action="{{ route('invitations.accept', $token) }}" class="flex-1">
                            @csrf
                            <x-button type="submit" class="w-full" size="lg">
                                Accept &amp; Join Workspace
                            </x-button>
                        </form>

                        <form method="POST" action="{{ route('invitations.reject', $token) }}">
                            @csrf
                            <x-button type="submit" variant="secondary" class="w-full" size="lg">
                                Decline
                            </x-button>
                        </form>
                    </div>
                @endif
            @endguest
        @endif
    </div>
</x-guest-layout>
