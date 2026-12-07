<x-app-layout>
    <x-slot:title>Billing — {{ $workspace->name }}</x-slot:title>
    <x-slot:header>{{ $workspace->name }} &middot; Billing &amp; Subscriptions</x-slot:header>

    <div class="space-y-6">
        @if ($workspace->inPaymentGracePeriod())
            <x-alert type="error" :dismissible="false">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span>
                        Your last subscription payment failed. Please update your payment method before
                        <strong>{{ $workspace->grace_period_ends_at->toFormattedDateString() }}</strong> to avoid reverting to the Free tier.
                    </span>
                    @if ($stripeConfigured)
                        <x-button href="{{ route('workspaces.billing.portal', $workspace) }}" size="sm" variant="danger">
                            Update Payment Method
                        </x-button>
                    @endif
                </div>
            </x-alert>
        @endif

        <!-- Current Subscription Summary -->
        <x-card title="Current Subscription" description="Subscriptions are owned by {{ $workspace->name }} rather than individual user accounts.">
            <x-slot:header>
                <div class="flex items-center gap-2">
                    <x-button href="{{ route('workspaces.billing.pricing', $workspace) }}" variant="secondary" size="sm">
                        Compare Plans
                    </x-button>
                    @if ($stripeConfigured && $workspace->hasStripeId())
                        <x-button href="{{ route('workspaces.billing.portal', $workspace) }}" size="sm">
                            Payment Methods &amp; Portal
                        </x-button>
                    @endif
                </div>
            </x-slot:header>

            <div class="grid gap-6 md:grid-cols-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Active Plan</p>
                    <div class="mt-2 flex items-center gap-2">
                        <span class="text-2xl font-bold text-slate-900">{{ $usage['plan']->name }}</span>
                        @if ($subscription?->onGracePeriod())
                            <x-badge variant="warning">Cancelling</x-badge>
                        @elseif ($subscription?->pastDue())
                            <x-badge variant="danger">Past Due</x-badge>
                        @elseif ($subscription?->onTrial())
                            <x-badge variant="brand">Trialing</x-badge>
                        @elseif ($subscription?->active())
                            <x-badge variant="success">Active</x-badge>
                        @else
                            <x-badge variant="neutral">Free Tier</x-badge>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Billing interval: {{ $usage['plan']->isFree() ? 'None' : ucfirst($currentInterval) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Payment Method</p>
                    <p class="mt-2 text-sm font-semibold text-slate-900">
                        @if ($workspace->pm_type && $workspace->pm_last_four)
                            {{ strtoupper($workspace->pm_type) }} ending in {{ $workspace->pm_last_four }}
                        @else
                            No card on file
                        @endif
                    </p>
                    @if ($subscription?->trial_ends_at)
                        <p class="mt-1 text-xs text-slate-500">
                            Trial ends {{ $subscription->trial_ends_at->toFormattedDateString() }}
                        </p>
                    @endif
                    @if ($subscription?->ends_at)
                        <p class="mt-1 text-xs text-amber-600">
                            Access ends {{ $subscription->ends_at->toFormattedDateString() }}
                        </p>
                    @endif
                </div>

                <div class="flex flex-col justify-center gap-2">
                    @if ($subscription && $subscription->onGracePeriod())
                        <form method="POST" action="{{ route('workspaces.billing.resume-subscription', $workspace) }}">
                            @csrf
                            <x-button type="submit" class="w-full">Resume Subscription</x-button>
                        </form>
                    @elseif ($subscription && $subscription->active() && ! $subscription->canceled())
                        <form method="POST" action="{{ route('workspaces.billing.cancel-subscription', $workspace) }}">
                            @csrf
                            <x-button type="submit" variant="secondary" class="w-full">
                                Cancel at Period End
                            </x-button>
                        </form>
                    @else
                        <x-button href="{{ route('workspaces.billing.pricing', $workspace) }}" class="w-full">
                            Upgrade Workspace Plan
                        </x-button>
                    @endif
                </div>
            </div>
        </x-card>

        <!-- Plan Usage Meters -->
        <div class="grid gap-5 md:grid-cols-3">
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Projects</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">
                    {{ $usage['projects_used'] }}
                    <span class="text-sm font-normal text-slate-400">/ {{ $usage['projects_limit'] ?? 'Unlimited' }}</span>
                </p>
                <p class="mt-1 text-xs text-slate-500">Enforced server-side on project creation.</p>
            </x-card>

            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Team Members</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">
                    {{ $usage['members_used'] }}
                    <span class="text-sm font-normal text-slate-400">/ {{ $usage['members_limit'] ?? 'Unlimited' }}</span>
                </p>
                <p class="mt-1 text-xs text-slate-500">Includes active members and pending invitations.</p>
            </x-card>

            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Private Storage</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">
                    {{ $usage['storage_used_mb'] }} MB
                    <span class="text-sm font-normal text-slate-400">/ {{ $usage['storage_limit_mb'] ? $usage['storage_limit_mb'].' MB' : 'Unlimited' }}</span>
                </p>
                <p class="mt-1 text-xs text-slate-500">Private task attachments and project documents.</p>
            </x-card>
        </div>

        <!-- Invoices History -->
        <x-card title="Invoices &amp; Billing History" description="Download official PDF invoices generated by Stripe and Cashier.">
            @if ($invoices->isEmpty())
                <p class="text-sm text-slate-500">No Stripe invoices recorded for this workspace yet.</p>
            @else
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Total</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">PDF</th>
                        </tr>
                    </x-slot:head>
                    @foreach ($invoices as $invoice)
                        <tr>
                            <td class="px-4 py-3 text-slate-800">{{ $invoice->date()->toFormattedDateString() }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $invoice->total() }}</td>
                            <td class="px-4 py-3">
                                <x-badge variant="success" size="sm">{{ ucfirst((string) $invoice->status) }}</x-badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <x-button href="{{ route('workspaces.billing.invoices.download', [$workspace, $invoice->id]) }}" variant="secondary" size="sm">
                                    Download PDF
                                </x-button>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>

        <!-- Audited Webhook Events -->
        <x-card title="Webhook Synchronization Log" description="Idempotent audit trail of Stripe billing events processed for this workspace.">
            @if ($billingEvents->isEmpty())
                <p class="text-sm text-slate-500">No billing webhook events recorded yet.</p>
            @else
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th class="px-4 py-3">Event Type</th>
                            <th class="px-4 py-3">Stripe Event ID</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Processed</th>
                        </tr>
                    </x-slot:head>
                    @foreach ($billingEvents as $billingEvent)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-slate-800">{{ $billingEvent->type }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $billingEvent->stripe_event_id }}</td>
                            <td class="px-4 py-3">
                                <x-badge :variant="$billingEvent->status === 'processed' ? 'success' : 'danger'" size="sm">
                                    {{ ucfirst($billingEvent->status) }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $billingEvent->processed_at?->diffForHumans() ?? 'Pending' }}</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>
    </div>
</x-app-layout>
