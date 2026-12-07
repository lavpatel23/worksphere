<?php

use App\Enums\WorkspaceStatus;
use App\Models\BillingEvent;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\PlanSeeder;
use Laravel\Cashier\Subscription;

beforeEach(function (): void {
    $this->seed(PlanSeeder::class);

    config([
        'services.stripe.plans.pro.monthly_price_id' => 'price_pro_monthly_test',
    ]);

    $this->seed(PlanSeeder::class);
});

test('non-platform-admin users are forbidden from accessing platform admin console', function (): void {
    $workspaceOwner = User::factory()->create(['is_platform_admin' => false]);
    Workspace::factory()->create(['owner_id' => $workspaceOwner->id]);

    $this->actingAs($workspaceOwner)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($workspaceOwner)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($workspaceOwner)->get(route('admin.workspaces.index'))->assertForbidden();
    $this->actingAs($workspaceOwner)->get(route('admin.plans.index'))->assertForbidden();
    $this->actingAs($workspaceOwner)->get(route('admin.webhooks.index'))->assertForbidden();
});

test('platform admin can view analytics with MRR, manage users/workspaces, update plans, and monitor webhooks', function (): void {
    $admin = User::factory()->platformAdmin()->create();
    $customerOwner = User::factory()->create();
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

    $paidWorkspace = Workspace::factory()->create([
        'owner_id' => $customerOwner->id,
        'plan_id' => $proPlan->id,
        'stripe_id' => 'cus_admin_mrr_01',
    ]);

    Subscription::query()->create([
        'workspace_id' => $paidWorkspace->id,
        'type' => 'default',
        'stripe_id' => 'sub_admin_mrr_01',
        'stripe_status' => 'active',
        'stripe_price' => 'price_pro_monthly_test',
        'quantity' => 1,
    ]);

    BillingEvent::query()->forceCreate([
        'stripe_event_id' => 'evt_admin_fail_01',
        'workspace_id' => $paidWorkspace->id,
        'type' => 'invoice.payment_failed',
        'status' => 'failed',
        'error_message' => 'Card declined',
        'processed_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('$19.00');

    // Suspend and reactivate workspace
    $this->actingAs($admin)
        ->post(route('admin.workspaces.suspend', $paidWorkspace))
        ->assertRedirect();

    expect($paidWorkspace->fresh()->status)->toBe(WorkspaceStatus::Suspended);

    $this->actingAs($customerOwner)
        ->get(route('workspaces.show', $paidWorkspace))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('admin.workspaces.reactivate', $paidWorkspace))
        ->assertRedirect();

    expect($paidWorkspace->fresh()->status)->toBe(WorkspaceStatus::Active);

    // Suspend user (cannot suspend self)
    $this->actingAs($admin)
        ->post(route('admin.users.toggle-active', $admin))
        ->assertSessionHasErrors('user');

    $this->actingAs($admin)
        ->post(route('admin.users.toggle-active', $customerOwner))
        ->assertRedirect();

    expect($customerOwner->fresh()->isActive())->toBeFalse();

    // Update plan limits
    $this->actingAs($admin)
        ->patch(route('admin.plans.update', $proPlan), [
            'monthly_price_cents' => 2400,
            'annual_price_cents' => 24000,
            'max_projects' => 30,
            'max_members' => 25,
            'max_storage_mb' => 20480,
            'is_active' => '1',
        ])
        ->assertRedirect();

    expect($proPlan->fresh()->limit('max_projects'))->toBe(30)
        ->and($proPlan->fresh()->monthly_price_cents)->toBe(2400);

    // Webhook monitor shows failed webhook
    $this->actingAs($admin)
        ->get(route('admin.webhooks.index', ['status' => 'failed']))
        ->assertOk()
        ->assertSee('invoice.payment_failed')
        ->assertSee('Card declined');
});
