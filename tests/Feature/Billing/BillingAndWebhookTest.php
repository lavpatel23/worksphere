<?php

use App\Enums\WorkspaceRole;
use App\Models\BillingEvent;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\SubscriptionActivatedNotification;
use App\Notifications\SubscriptionCancelledNotification;
use App\Notifications\SubscriptionPaymentFailedNotification;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->seed(PlanSeeder::class);

    config([
        'cashier.webhook.secret' => 'whsec_test_worksphere_secret',
        'services.stripe.plans.pro.monthly_price_id' => 'price_pro_monthly_test',
        'services.stripe.plans.pro.annual_price_id' => 'price_pro_annual_test',
        'services.stripe.plans.enterprise.monthly_price_id' => 'price_enterprise_monthly_test',
        'services.stripe.plans.enterprise.annual_price_id' => 'price_enterprise_annual_test',
    ]);

    $this->seed(PlanSeeder::class);
});

function signedStripeWebhookHeaders(string $payload, string $secret = 'whsec_test_worksphere_secret'): array
{
    $timestamp = time();
    $signedPayload = "{$timestamp}.{$payload}";
    $signature = hash_hmac('sha256', $signedPayload, $secret);

    return [
        'Stripe-Signature' => "t={$timestamp},v1={$signature}",
        'Content-Type' => 'application/json',
    ];
}

test('pricing and billing pages enforce workspace owner authorization and never trust success url alone', function (): void {
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $workspace = Workspace::factory()->create([
        'owner_id' => $owner->id,
        'plan_id' => Plan::freePlan()->id,
    ]);
    $workspace->members()->attach($admin->id, ['role' => WorkspaceRole::Admin->value, 'joined_at' => now()]);

    $this->get(route('pricing'))
        ->assertOk()
        ->assertSee('Pro')
        ->assertSee('Enterprise');

    $this->actingAs($admin)
        ->get(route('workspaces.billing.index', $workspace))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('workspaces.billing.checkout', $workspace), [
            'plan' => 'pro',
            'interval' => 'monthly',
        ])
        ->assertForbidden();

    $this->actingAs($owner)
        ->get(route('workspaces.billing.index', $workspace))
        ->assertOk()
        ->assertSee('Free');

    // Visiting checkout success URL alone does NOT activate a paid plan
    $this->actingAs($owner)
        ->get(route('workspaces.billing.success', $workspace))
        ->assertRedirect(route('workspaces.billing.index', $workspace));

    expect($workspace->fresh()->effectivePlan()->slug)->toBe('free');
});

test('stripe webhook verifies signatures, activates subscription idempotently, handles failure grace period, and handles cancellation', function (): void {
    Notification::fake();

    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create([
        'owner_id' => $owner->id,
        'plan_id' => Plan::freePlan()->id,
        'stripe_id' => 'cus_test_worksphere_001',
    ]);

    // 1. Invalid signature is rejected
    $invalidPayload = json_encode(['id' => 'evt_bad_sig', 'type' => 'invoice.paid']);
    $this->postJson(route('cashier.webhook'), json_decode($invalidPayload, true), [
        'Stripe-Signature' => 't='.time().',v1=invalid_signature',
    ])->assertForbidden();

    // 2. Valid customer.subscription.created webhook activates Pro plan and notifies owner
    $createdPayload = json_encode([
        'id' => 'evt_sub_created_001',
        'type' => 'customer.subscription.created',
        'data' => [
            'object' => [
                'id' => 'sub_test_001',
                'customer' => 'cus_test_worksphere_001',
                'status' => 'active',
                'metadata' => ['type' => 'default'],
                'items' => [
                    'data' => [
                        [
                            'id' => 'si_test_001',
                            'quantity' => 1,
                            'price' => [
                                'id' => 'price_pro_monthly_test',
                                'product' => 'prod_pro_test',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ]);

    $this->call(
        'POST',
        route('cashier.webhook'),
        [],
        [],
        [],
        [
            'HTTP_STRIPE_SIGNATURE' => signedStripeWebhookHeaders($createdPayload)['Stripe-Signature'],
            'CONTENT_TYPE' => 'application/json',
        ],
        $createdPayload
    )->assertOk();

    $workspace->refresh();
    expect($workspace->subscribed('default'))->toBeTrue()
        ->and($workspace->effectivePlan()->slug)->toBe('pro')
        ->and(BillingEvent::query()->where('stripe_event_id', 'evt_sub_created_001')->where('status', 'processed')->exists())->toBeTrue();

    Notification::assertSentToTimes($owner, SubscriptionActivatedNotification::class, 1);

    // 3. Duplicate webhook delivery is safely ignored without duplicate notifications
    $this->call(
        'POST',
        route('cashier.webhook'),
        [],
        [],
        [],
        [
            'HTTP_STRIPE_SIGNATURE' => signedStripeWebhookHeaders($createdPayload)['Stripe-Signature'],
            'CONTENT_TYPE' => 'application/json',
        ],
        $createdPayload
    )->assertOk();

    Notification::assertSentToTimes($owner, SubscriptionActivatedNotification::class, 1);

    // 4. Upgrade via customer.subscription.updated webhook switches workspace to Enterprise
    $updatedPayload = json_encode([
        'id' => 'evt_sub_updated_002',
        'type' => 'customer.subscription.updated',
        'data' => [
            'object' => [
                'id' => 'sub_test_001',
                'customer' => 'cus_test_worksphere_001',
                'status' => 'active',
                'cancel_at_period_end' => false,
                'items' => [
                    'data' => [
                        [
                            'id' => 'si_test_001',
                            'quantity' => 1,
                            'price' => [
                                'id' => 'price_enterprise_monthly_test',
                                'product' => 'prod_ent_test',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ]);

    $this->call(
        'POST',
        route('cashier.webhook'),
        [],
        [],
        [],
        [
            'HTTP_STRIPE_SIGNATURE' => signedStripeWebhookHeaders($updatedPayload)['Stripe-Signature'],
            'CONTENT_TYPE' => 'application/json',
        ],
        $updatedPayload
    )->assertOk();

    expect($workspace->fresh()->effectivePlan()->slug)->toBe('enterprise');

    // 5. Failed invoice payment grants 7-day grace period and notifies owner without wiping data
    $failedPayload = json_encode([
        'id' => 'evt_invoice_failed_003',
        'type' => 'invoice.payment_failed',
        'data' => [
            'object' => [
                'id' => 'in_failed_001',
                'customer' => 'cus_test_worksphere_001',
            ],
        ],
    ]);

    $this->call(
        'POST',
        route('cashier.webhook'),
        [],
        [],
        [],
        [
            'HTTP_STRIPE_SIGNATURE' => signedStripeWebhookHeaders($failedPayload)['Stripe-Signature'],
            'CONTENT_TYPE' => 'application/json',
        ],
        $failedPayload
    )->assertOk();

    $workspace->refresh();
    expect($workspace->inPaymentGracePeriod())->toBeTrue()
        ->and($workspace->effectivePlan()->slug)->toBe('enterprise');

    Notification::assertSentTo($owner, SubscriptionPaymentFailedNotification::class);

    // 6. Subscription deleted reverts workspace to Free tier and notifies owner
    $deletedPayload = json_encode([
        'id' => 'evt_sub_deleted_004',
        'type' => 'customer.subscription.deleted',
        'data' => [
            'object' => [
                'id' => 'sub_test_001',
                'customer' => 'cus_test_worksphere_001',
                'status' => 'canceled',
            ],
        ],
    ]);

    $this->call(
        'POST',
        route('cashier.webhook'),
        [],
        [],
        [],
        [
            'HTTP_STRIPE_SIGNATURE' => signedStripeWebhookHeaders($deletedPayload)['Stripe-Signature'],
            'CONTENT_TYPE' => 'application/json',
        ],
        $deletedPayload
    )->assertOk();

    $workspace->refresh();
    expect($workspace->subscribed('default'))->toBeFalse()
        ->and($workspace->effectivePlan()->slug)->toBe('free')
        ->and($workspace->inPaymentGracePeriod())->toBeFalse();

    Notification::assertSentTo($owner, SubscriptionCancelledNotification::class);
});
