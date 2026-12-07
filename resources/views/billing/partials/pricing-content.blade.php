<div class="space-y-10" x-data="{ interval: 'monthly' }">
    <div class="text-center max-w-2xl mx-auto space-y-4">
        <x-badge variant="brand">Workspace-Owned Subscriptions</x-badge>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
            Simple, predictable pricing for every team
        </h1>
        <p class="text-base text-slate-600">
            Plans apply per workspace. Upgrade, downgrade, or cancel anytime with transparent proration.
        </p>

        <!-- Monthly / Annual Toggle -->
        <div class="inline-flex items-center rounded-xl border border-slate-200 bg-white p-1 shadow-xs">
            <button
                type="button"
                @click="interval = 'monthly'"
                :class="interval === 'monthly' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                class="rounded-lg px-4 py-2 text-sm font-semibold transition cursor-pointer"
            >
                Monthly
            </button>
            <button
                type="button"
                @click="interval = 'annual'"
                :class="interval === 'annual' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                class="rounded-lg px-4 py-2 text-sm font-semibold transition cursor-pointer"
            >
                Annual <span class="ml-1 text-xs opacity-90">(2 months free)</span>
            </button>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3 items-stretch">
        @foreach ($plans as $plan)
            @php
                $isCurrent = $currentPlan !== null && $currentPlan->id === $plan->id;
                $bullets = $plan->features['bullets'] ?? [];
            @endphp

            <div @class([
                'relative flex flex-col justify-between rounded-2xl border bg-white p-7 shadow-xs transition',
                'border-indigo-600 ring-2 ring-indigo-600/15 shadow-md' => $plan->is_recommended,
                'border-slate-200' => ! $plan->is_recommended,
            ])>
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-xl font-bold text-slate-900">{{ $plan->name }}</h2>
                        @if ($isCurrent)
                            <x-badge variant="success">Current Plan</x-badge>
                        @elseif ($plan->is_recommended)
                            <x-badge variant="brand">Recommended</x-badge>
                        @endif
                    </div>

                    <p class="mt-2 text-sm text-slate-500 min-h-[2.5rem]">{{ $plan->description }}</p>

                    <div class="mt-6 flex items-baseline gap-1.5">
                        <span
                            x-show="interval === 'monthly'"
                            class="text-4xl font-bold tracking-tight text-slate-900"
                        >
                            {{ $plan->formattedMonthlyPrice() }}
                        </span>
                        <span
                            x-show="interval === 'annual'"
                            x-cloak
                            class="text-4xl font-bold tracking-tight text-slate-900"
                        >
                            {{ $plan->formattedAnnualPrice() }}
                        </span>
                        @if (! $plan->isFree())
                            <span class="text-sm text-slate-500" x-text="interval === 'annual' ? '/ year' : '/ month'"></span>
                        @endif
                    </div>

                    <ul class="mt-6 space-y-3 border-t border-slate-100 pt-6 text-sm text-slate-600">
                        @foreach ($bullets as $bullet)
                            <li class="flex items-center gap-2.5">
                                <svg class="h-4 w-4 shrink-0 text-indigo-600" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                                </svg>
                                <span>{{ $bullet }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="mt-8 pt-4">
                    @if ($workspace === null)
                        <x-button
                            href="{{ auth()->check() ? route('workspaces.index') : route('register') }}"
                            :variant="$plan->is_recommended ? 'primary' : 'secondary'"
                            class="w-full"
                            size="lg"
                        >
                            {{ $plan->isFree() ? 'Start Free' : "Choose {$plan->name}" }}
                        </x-button>
                    @elseif ($isCurrent && ($subscription === null || $subscription->valid()))
                        <x-button variant="secondary" class="w-full" size="lg" disabled>
                            Current Active Plan
                        </x-button>
                    @elseif ($subscription !== null && $subscription->valid())
                        @php
                            $isUpgrade = $plan->sort_order > $currentPlan->sort_order;
                        @endphp
                        <form method="POST" action="{{ route('workspaces.billing.swap', $workspace) }}">
                            @csrf
                            <input type="hidden" name="plan" value="{{ $plan->slug }}">
                            <input type="hidden" name="interval" :value="interval">
                            <x-button
                                type="submit"
                                :variant="$isUpgrade ? 'primary' : 'secondary'"
                                class="w-full"
                                size="lg"
                            >
                                {{ $plan->isFree() ? 'Downgrade to Free' : ($isUpgrade ? "Upgrade to {$plan->name}" : "Switch to {$plan->name}") }}
                            </x-button>
                        </form>
                    @elseif ($plan->isFree())
                        <x-button variant="secondary" class="w-full" size="lg" disabled>
                            Included Free Tier
                        </x-button>
                    @else
                        <form method="POST" action="{{ route('workspaces.billing.checkout', $workspace) }}">
                            @csrf
                            <input type="hidden" name="plan" value="{{ $plan->slug }}">
                            <input type="hidden" name="interval" :value="interval">
                            <x-button
                                type="submit"
                                :variant="$plan->is_recommended ? 'primary' : 'secondary'"
                                class="w-full"
                                size="lg"
                            >
                                Subscribe to {{ $plan->name }}
                            </x-button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
