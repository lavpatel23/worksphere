<x-app-layout>
    <x-slot:title>Platform Admin</x-slot:title>
    <x-slot:header>Platform Administration</x-slot:header>

    <div class="space-y-6">
        <!-- Admin Quick Navigation -->
        <div class="flex flex-wrap items-center gap-2">
            <x-button href="{{ route('admin.dashboard') }}" size="sm">Overview</x-button>
            <x-button href="{{ route('admin.users.index') }}" variant="secondary" size="sm">Users</x-button>
            <x-button href="{{ route('admin.workspaces.index') }}" variant="secondary" size="sm">Workspaces</x-button>
            <x-button href="{{ route('admin.plans.index') }}" variant="secondary" size="sm">Subscription Plans</x-button>
            <x-button href="{{ route('admin.webhooks.index') }}" variant="secondary" size="sm">Webhook Monitor</x-button>
        </div>

        <!-- SaaS KPI Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Est. MRR</p>
                <p class="mt-2 text-2xl font-bold text-indigo-600">{{ $metrics['formatted_mrr'] }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $metrics['active_subscriptions'] }} active subs</p>
            </x-card>

            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Users</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $metrics['total_users'] }}</p>
                <p class="mt-1 text-xs text-slate-500">+{{ $metrics['new_registrations_30d'] }} in 30 days</p>
            </x-card>

            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Workspaces</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $metrics['total_workspaces'] }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $metrics['paid_workspaces'] }} paid &middot; {{ $metrics['free_workspaces'] }} free</p>
            </x-card>

            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Active Subs</p>
                <p class="mt-2 text-2xl font-bold text-emerald-600">{{ $metrics['active_subscriptions'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Cashier active or trialing</p>
            </x-card>

            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Payment Issues</p>
                <p @class(['mt-2 text-2xl font-bold', 'text-rose-600' => $metrics['failed_payments_count'] > 0, 'text-slate-900' => $metrics['failed_payments_count'] === 0])>
                    {{ $metrics['failed_payments_count'] }}
                </p>
                <p class="mt-1 text-xs text-slate-500">Failed payments / webhooks</p>
            </x-card>
        </div>

        <!-- Distribution Chart & Recent Billing Events -->
        <div class="grid gap-6 lg:grid-cols-2">
            <x-card title="Free vs Paid Workspaces" description="Current tenant distribution across subscription tiers.">
                <div class="h-64 flex items-center justify-center">
                    <canvas id="platformTierChart"></canvas>
                </div>
            </x-card>

            <x-card title="Recent Subscription &amp; Billing Events">
                <div class="space-y-3">
                    @forelse ($recentBillingEvents as $event)
                        <div class="flex items-center justify-between gap-2 text-xs border-b border-slate-100 pb-2 last:border-0">
                            <div>
                                <p class="font-mono font-semibold text-slate-800">{{ $event->type }}</p>
                                <p class="text-slate-500">{{ $event->workspace?->name ?? 'Unlinked customer' }} &middot; {{ $event->created_at->diffForHumans() }}</p>
                            </div>
                            <x-badge :variant="$event->status === 'processed' ? 'success' : 'danger'" size="sm">
                                {{ $event->status }}
                            </x-badge>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No subscription events recorded yet.</p>
                    @endforelse
                </div>
            </x-card>
        </div>

        <!-- New Registrations & Platform-Wide Activity -->
        <div class="grid gap-6 lg:grid-cols-2">
            <x-card title="Recent Registrations">
                <div class="divide-y divide-slate-100">
                    @foreach ($recentUsers as $regUser)
                        <div class="flex items-center justify-between py-2.5 first:pt-0 last:pb-0 text-sm">
                            <div>
                                <p class="font-medium text-slate-900">{{ $regUser->name }}</p>
                                <p class="text-xs text-slate-500">{{ $regUser->email }}</p>
                            </div>
                            <span class="text-xs text-slate-400">{{ $regUser->created_at->diffForHumans() }}</span>
                        </div>
                    @endforeach
                </div>
            </x-card>

            <x-card title="Platform-Wide Activity">
                <div class="space-y-3">
                    @forelse ($platformActivity as $log)
                        <div class="border-l-2 border-slate-200 pl-3 text-xs space-y-0.5">
                            <p class="font-medium text-slate-800">{{ $log->description }}</p>
                            <p class="text-slate-400">
                                {{ $log->workspace?->name ?? 'Platform' }} &middot; {{ $log->actor?->name ?? 'System' }} &middot; {{ $log->created_at->diffForHumans() }}
                            </p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No platform activity recorded yet.</p>
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const ctx = document.getElementById('platformTierChart');
            if (!window.Chart || !ctx) return;

            new window.Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Free Workspaces', 'Paid Workspaces'],
                    datasets: [{
                        data: [{{ $metrics['free_workspaces'] }}, {{ $metrics['paid_workspaces'] }}],
                        backgroundColor: ['#cbd5e1', '#4f46e5'],
                        borderWidth: 0,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } },
                },
            });
        });
    </script>
</x-app-layout>
