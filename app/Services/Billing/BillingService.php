<?php

namespace App\Services\Billing;

use App\Models\BillingEvent;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Cashier\Checkout;
use Stripe\Customer;

class BillingService
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Ensure a Stripe customer exists for the workspace without creating duplicates.
     */
    public function ensureStripeCustomer(Workspace $workspace): Customer
    {
        return $workspace->createOrGetStripeCustomer([
            'name' => $workspace->name,
            'email' => $workspace->stripeEmail(),
            'metadata' => [
                'workspace_id' => (string) $workspace->id,
                'workspace_slug' => $workspace->slug,
            ],
        ]);
    }

    /**
     * Create a Cashier Stripe Checkout session for a server-validated plan and interval.
     *
     * @throws ValidationException
     */
    public function createCheckoutSession(
        Workspace $workspace,
        Plan $plan,
        string $interval,
        User $actor,
    ): Checkout {
        Gate::forUser($actor)->authorize('manageBilling', $workspace);

        if (! $plan->is_active || $plan->isFree()) {
            throw ValidationException::withMessages([
                'plan' => __('Please choose an active paid plan to subscribe.'),
            ]);
        }

        $priceId = $plan->stripePriceIdFor($interval);

        if (blank($priceId)) {
            throw ValidationException::withMessages([
                'plan' => __('Stripe pricing is not configured for :plan (:interval).', [
                    'plan' => $plan->name,
                    'interval' => $interval,
                ]),
            ]);
        }

        if ($workspace->subscribed('default')) {
            throw ValidationException::withMessages([
                'plan' => __('This workspace already has an active subscription. Use plan switching instead.'),
            ]);
        }

        $this->ensureStripeCustomer($workspace);

        return $workspace->newSubscription('default', $priceId)
            ->withMetadata([
                'workspace_id' => (string) $workspace->id,
                'plan_slug' => $plan->slug,
                'interval' => $interval,
            ])
            ->checkout([
                'success_url' => route('workspaces.billing.success', $workspace).'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('workspaces.billing.cancel', $workspace),
                'client_reference_id' => (string) $workspace->id,
                'metadata' => [
                    'workspace_id' => (string) $workspace->id,
                    'plan_slug' => $plan->slug,
                    'interval' => $interval,
                ],
            ]);
    }

    /**
     * Upgrade or downgrade an active Cashier subscription using immediate proration.
     *
     * Proration policy:
     * - Upgrades & downgrades apply Cashier's `swap()` (creating prorations immediately).
     * - Local `workspace.plan_id` is synchronized immediately upon successful Stripe API confirmation
     *   and re-verified asynchronously via Stripe webhooks.
     *
     * @throws ValidationException
     */
    public function swapPlan(Workspace $workspace, Plan $targetPlan, string $interval, User $actor): void
    {
        Gate::forUser($actor)->authorize('manageBilling', $workspace);

        if ($targetPlan->isFree()) {
            $this->cancelSubscription($workspace, $actor);

            return;
        }

        $priceId = $targetPlan->stripePriceIdFor($interval);

        if (blank($priceId)) {
            throw ValidationException::withMessages([
                'plan' => __('Stripe pricing is not configured for :plan (:interval).', [
                    'plan' => $targetPlan->name,
                    'interval' => $interval,
                ]),
            ]);
        }

        $subscription = $workspace->subscription('default');

        if ($subscription === null || ! $subscription->valid()) {
            throw ValidationException::withMessages([
                'plan' => __('No active subscription found to swap. Please start a subscription via Checkout.'),
            ]);
        }

        $previousPlan = $workspace->effectivePlan();

        $subscription->swap($priceId);

        $workspace->forceFill([
            'plan_id' => $targetPlan->id,
            'grace_period_ends_at' => null,
        ])->save();

        $this->activityLogger->log(
            workspaceId: $workspace->id,
            actor: $actor,
            subject: $workspace,
            event: 'subscription.swapped',
            description: "Changed plan from {$previousPlan->name} to {$targetPlan->name} ({$interval})",
            properties: [
                'from_plan' => $previousPlan->slug,
                'to_plan' => $targetPlan->slug,
                'interval' => $interval,
            ],
        );
    }

    /**
     * Cancel the workspace subscription at the end of the current billing period.
     */
    public function cancelSubscription(Workspace $workspace, User $actor): void
    {
        Gate::forUser($actor)->authorize('manageBilling', $workspace);

        $subscription = $workspace->subscription('default');

        if ($subscription === null || $subscription->canceled()) {
            throw ValidationException::withMessages([
                'subscription' => __('There is no active uncanceled subscription to cancel.'),
            ]);
        }

        $subscription->cancel();

        $this->activityLogger->log(
            workspaceId: $workspace->id,
            actor: $actor,
            subject: $workspace,
            event: 'subscription.cancelled',
            description: 'Scheduled subscription cancellation at period end',
        );
    }

    /**
     * Resume a cancelled subscription that is still inside its billing grace period.
     */
    public function resumeSubscription(Workspace $workspace, User $actor): void
    {
        Gate::forUser($actor)->authorize('manageBilling', $workspace);

        $subscription = $workspace->subscription('default');

        if ($subscription === null || ! $subscription->onGracePeriod()) {
            throw ValidationException::withMessages([
                'subscription' => __('This subscription cannot be resumed.'),
            ]);
        }

        $subscription->resume();

        $this->activityLogger->log(
            workspaceId: $workspace->id,
            actor: $actor,
            subject: $workspace,
            event: 'subscription.resumed',
            description: 'Resumed cancelled subscription before period end',
        );
    }

    /**
     * Synchronize the workspace's plan_id from a Stripe Price ID (used by webhooks).
     */
    public function syncPlanFromPriceId(Workspace $workspace, ?string $priceId): ?Plan
    {
        $plan = Plan::findByStripePriceId($priceId);

        if ($plan !== null) {
            $workspace->forceFill([
                'plan_id' => $plan->id,
                'grace_period_ends_at' => null,
            ])->save();
        }

        return $plan;
    }

    /**
     * Record an audited Stripe webhook processing outcome for idempotency and failure monitoring.
     *
     * @param  array<string, mixed>  $payload
     */
    public function recordBillingEvent(
        string $stripeEventId,
        string $type,
        ?Workspace $workspace,
        string $status,
        array $payload = [],
        ?string $errorMessage = null,
    ): BillingEvent {
        $event = BillingEvent::query()
            ->where('stripe_event_id', $stripeEventId)
            ->first() ?? new BillingEvent;

        $event->forceFill([
            'stripe_event_id' => $stripeEventId,
            'workspace_id' => $workspace?->id,
            'type' => $type,
            'status' => $status,
            'payload' => $payload === [] ? null : $payload,
            'error_message' => $errorMessage,
            'processed_at' => now(),
        ])->save();

        return $event;
    }
}
