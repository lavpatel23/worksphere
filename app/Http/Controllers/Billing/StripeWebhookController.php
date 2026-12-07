<?php

namespace App\Http\Controllers\Billing;

use App\Models\BillingEvent;
use App\Models\Plan;
use App\Models\Workspace;
use App\Notifications\SubscriptionActivatedNotification;
use App\Notifications\SubscriptionCancelledNotification;
use App\Notifications\SubscriptionPaymentFailedNotification;
use App\Services\Activity\ActivityLogger;
use App\Services\Billing\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Http\Controllers\WebhookController as CashierWebhookController;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class StripeWebhookController extends CashierWebhookController
{
    public function __construct(
        private readonly BillingService $billingService,
        private readonly ActivityLogger $activityLogger,
    ) {
        parent::__construct();
    }

    /**
     * Handle incoming verified Stripe webhooks with idempotency and audit logging.
     */
    public function handleWebhook(Request $request): Response
    {
        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload) || ! isset($payload['id'], $payload['type'])) {
            return new Response('Invalid webhook payload', 400);
        }

        $eventId = (string) $payload['id'];
        $eventType = (string) $payload['type'];

        if (BillingEvent::query()->where('stripe_event_id', $eventId)->where('status', 'processed')->exists()) {
            return new Response('Webhook already processed', 200);
        }

        $workspace = $this->resolveWorkspaceFromPayload($payload);

        try {
            $response = parent::handleWebhook($request);

            $this->billingService->recordBillingEvent(
                stripeEventId: $eventId,
                type: $eventType,
                workspace: $workspace,
                status: 'processed',
                payload: [
                    'object_id' => $payload['data']['object']['id'] ?? null,
                    'customer' => $payload['data']['object']['customer'] ?? null,
                ],
            );

            return $response;
        } catch (Throwable $exception) {
            Log::error('Stripe webhook processing failed', [
                'stripe_event_id' => $eventId,
                'type' => $eventType,
                'error' => $exception->getMessage(),
            ]);

            $this->billingService->recordBillingEvent(
                stripeEventId: $eventId,
                type: $eventType,
                workspace: $workspace,
                status: 'failed',
                payload: ['object_id' => $payload['data']['object']['id'] ?? null],
                errorMessage: $exception->getMessage(),
            );

            throw $exception;
        }
    }

    /**
     * Handle checkout.session.completed to link customer ID and ensure plan sync.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function handleCheckoutSessionCompleted(array $payload): Response
    {
        $session = $payload['data']['object'] ?? [];
        $workspace = $this->resolveWorkspaceFromPayload($payload);

        if ($workspace !== null) {
            if (! empty($session['customer']) && blank($workspace->stripe_id)) {
                $workspace->forceFill(['stripe_id' => (string) $session['customer']])->save();
            }

            $planSlug = $session['metadata']['plan_slug'] ?? null;
            if (is_string($planSlug)) {
                $plan = Plan::query()->where('slug', $planSlug)->first();
                if ($plan !== null) {
                    $workspace->forceFill([
                        'plan_id' => $plan->id,
                        'grace_period_ends_at' => null,
                    ])->save();
                }
            }
        }

        return $this->successMethod();
    }

    /**
     * Handle customer.subscription.created and sync workspace plan + owner notification.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function handleCustomerSubscriptionCreated(array $payload): Response
    {
        $response = parent::handleCustomerSubscriptionCreated($payload);

        $workspace = $this->resolveWorkspaceFromPayload($payload);
        if ($workspace !== null) {
            $priceId = $payload['data']['object']['items']['data'][0]['price']['id'] ?? null;
            $plan = $this->billingService->syncPlanFromPriceId($workspace, $priceId);

            if ($plan !== null) {
                $workspace->loadMissing('owner');
                $workspace->owner?->notify(new SubscriptionActivatedNotification($workspace, $plan));

                $this->activityLogger->log(
                    workspaceId: $workspace->id,
                    actor: $workspace->owner,
                    subject: $workspace,
                    event: 'subscription.activated',
                    description: "Activated {$plan->name} subscription",
                );
            }
        }

        return $response;
    }

    /**
     * Handle customer.subscription.updated safely including past_due and plan swaps.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function handleCustomerSubscriptionUpdated(array $payload): Response
    {
        $response = parent::handleCustomerSubscriptionUpdated($payload) ?? $this->successMethod();

        $workspace = $this->resolveWorkspaceFromPayload($payload);
        if ($workspace !== null) {
            $data = $payload['data']['object'] ?? [];
            $status = (string) ($data['status'] ?? '');
            $priceId = $data['items']['data'][0]['price']['id'] ?? null;

            if (in_array($status, ['active', 'trialing'], true)) {
                $this->billingService->syncPlanFromPriceId($workspace, $priceId);
            } elseif ($status === 'past_due' && $workspace->grace_period_ends_at === null) {
                $workspace->forceFill(['grace_period_ends_at' => now()->addDays(7)])->save();
            } elseif (in_array($status, ['canceled', 'unpaid', 'incomplete_expired'], true)) {
                $workspace->forceFill([
                    'plan_id' => Plan::freePlan()->id,
                    'grace_period_ends_at' => null,
                ])->save();
            }
        }

        return $response;
    }

    /**
     * Handle customer.subscription.deleted by reverting workspace to Free without deleting data.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function handleCustomerSubscriptionDeleted(array $payload): Response
    {
        $response = parent::handleCustomerSubscriptionDeleted($payload);

        $workspace = $this->resolveWorkspaceFromPayload($payload);
        if ($workspace !== null) {
            $workspace->forceFill([
                'plan_id' => Plan::freePlan()->id,
                'grace_period_ends_at' => null,
            ])->save();

            $workspace->loadMissing('owner');
            $workspace->owner?->notify(new SubscriptionCancelledNotification($workspace));

            $this->activityLogger->log(
                workspaceId: $workspace->id,
                actor: $workspace->owner,
                subject: $workspace,
                event: 'subscription.ended',
                description: 'Subscription ended and reverted to Free plan',
            );
        }

        return $response;
    }

    /**
     * Handle invoice.paid by clearing any active failed-payment grace period.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function handleInvoicePaid(array $payload): Response
    {
        $workspace = $this->resolveWorkspaceFromPayload($payload);

        if ($workspace !== null) {
            $workspace->forceFill(['grace_period_ends_at' => null])->save();
        }

        return $this->successMethod();
    }

    /**
     * Handle invoice.payment_failed by granting a 7-day grace period and alerting the owner.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function handleInvoicePaymentFailed(array $payload): Response
    {
        $workspace = $this->resolveWorkspaceFromPayload($payload);

        if ($workspace !== null) {
            if ($workspace->grace_period_ends_at === null) {
                $workspace->forceFill(['grace_period_ends_at' => now()->addDays(7)])->save();
            }

            $workspace->loadMissing('owner');
            $workspace->owner?->notify(new SubscriptionPaymentFailedNotification($workspace));

            $this->activityLogger->log(
                workspaceId: $workspace->id,
                actor: null,
                subject: $workspace,
                event: 'invoice.payment_failed',
                description: 'Subscription invoice payment failed; 7-day grace period started',
            );
        }

        return $this->successMethod();
    }

    /**
     * Resolve the billable Workspace either by Stripe customer ID or checkout metadata.
     *
     * @param  array<string, mixed>  $payload
     */
    private function resolveWorkspaceFromPayload(array $payload): ?Workspace
    {
        $object = $payload['data']['object'] ?? [];
        $customerId = $object['customer'] ?? null;

        if (is_string($customerId) && $customerId !== '') {
            $workspace = $this->getUserByStripeId($customerId);
            if ($workspace instanceof Workspace) {
                return $workspace;
            }
        }

        $workspaceId = $object['metadata']['workspace_id']
            ?? $object['client_reference_id']
            ?? null;

        if ($workspaceId !== null) {
            return Workspace::query()->find((int) $workspaceId);
        }

        return null;
    }
}
