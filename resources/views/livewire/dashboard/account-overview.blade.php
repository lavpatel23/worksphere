<div class="space-y-6">
    <x-card title="Account Setup &amp; Readiness" description="Complete your personal foundation before creating multi-tenant workspaces.">
        <x-slot:header>
            <x-badge :variant="$this->onboarding['percentage'] === 100 ? 'success' : 'brand'">
                {{ $this->onboarding['completed_count'] }}/{{ $this->onboarding['total_count'] }} Completed ({{ $this->onboarding['percentage'] }}%)
            </x-badge>
        </x-slot:header>

        <!-- Progress Bar -->
        <div class="mb-6">
            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                <div
                    class="h-full rounded-full bg-indigo-600 transition-all duration-300"
                    style="width: {{ $this->onboarding['percentage'] }}%"
                ></div>
            </div>
        </div>

        <div class="divide-y divide-slate-100">
            @foreach ($this->onboarding['items'] as $item)
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 py-3.5 first:pt-0 last:pb-0">
                    <div class="flex items-start gap-3">
                        <div @class([
                            'mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full',
                            'bg-emerald-100 text-emerald-700' => $item['completed'],
                            'bg-slate-100 text-slate-400' => ! $item['completed'],
                        ])>
                            @if ($item['completed'])
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                </svg>
                            @else
                                <span class="h-2 w-2 rounded-full bg-slate-400"></span>
                            @endif
                        </div>
                        <div>
                            <p @class([
                                'text-sm font-medium',
                                'text-slate-900' => ! $item['completed'],
                                'text-slate-500 line-through' => $item['completed'],
                            ])>
                                {{ $item['label'] }}
                            </p>
                            <p class="text-xs text-slate-500">{{ $item['description'] }}</p>
                        </div>
                    </div>

                    @if ($item['route'])
                        <x-button href="{{ $item['route'] }}" variant="secondary" size="sm">
                            {{ $item['cta'] }}
                        </x-button>
                    @endif
                </div>
            @endforeach
        </div>

        <x-slot:footer>
            <div class="flex items-center justify-between gap-4">
                <span class="text-xs text-slate-500">
                    Phase 1 Foundation Active &bull; Multi-tenant modules unlock sequentially
                </span>
                <button
                    type="button"
                    wire:click="toggleRoadmap"
                    class="text-xs font-semibold text-indigo-600 hover:text-indigo-500 cursor-pointer"
                >
                    {{ $showUpcomingRoadmap ? 'Hide Phase Roadmap' : 'View Phase Roadmap' }}
                </button>
            </div>

            @if ($showUpcomingRoadmap)
                <div class="mt-4 grid gap-3 sm:grid-cols-3 border-t border-slate-200 pt-4">
                    <div class="rounded-lg bg-white p-3 border border-slate-200">
                        <p class="text-xs font-semibold text-indigo-600">Phase 2 &bull; Next</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">Workspaces &amp; Isolation</p>
                        <p class="mt-0.5 text-xs text-slate-500">Create companies, switch contexts, and enforce tenant boundaries.</p>
                    </div>
                    <div class="rounded-lg bg-white p-3 border border-slate-200">
                        <p class="text-xs font-semibold text-slate-500">Phase 3</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">Team &amp; Invitations</p>
                        <p class="mt-0.5 text-xs text-slate-500">Workspace-scoped roles, signed email invites, and expiry jobs.</p>
                    </div>
                    <div class="rounded-lg bg-white p-3 border border-slate-200">
                        <p class="text-xs font-semibold text-slate-500">Phases 4–7</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">Projects, Kanban &amp; Billing</p>
                        <p class="mt-0.5 text-xs text-slate-500">Livewire boards, Reverb notifications, and Cashier Stripe billing.</p>
                    </div>
                </div>
            @endif
        </x-slot:footer>
    </x-card>
</div>
