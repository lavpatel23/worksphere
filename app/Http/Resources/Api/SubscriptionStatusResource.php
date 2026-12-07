<?php

namespace App\Http\Resources\Api;

use App\Models\Workspace;
use App\Services\Billing\SubscriptionFeatureService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Workspace
 */
class SubscriptionStatusResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $featureService = app(SubscriptionFeatureService::class);
        $usage = $featureService->usageSummary($this->resource);
        $subscription = $this->subscription('default');

        return [
            'workspace_id' => $this->id,
            'workspace_slug' => $this->slug,
            'plan' => [
                'name' => $usage['plan']->name,
                'slug' => $usage['plan']->slug,
                'monthly_price_cents' => $usage['plan']->monthly_price_cents,
                'annual_price_cents' => $usage['plan']->annual_price_cents,
                'features' => $usage['plan']->features,
            ],
            'subscription' => $subscription ? [
                'stripe_status' => $subscription->stripe_status,
                'on_trial' => $subscription->onTrial(),
                'on_grace_period' => $subscription->onGracePeriod(),
                'canceled' => $subscription->canceled(),
                'trial_ends_at' => $subscription->trial_ends_at?->toIso8601String(),
                'ends_at' => $subscription->ends_at?->toIso8601String(),
            ] : null,
            'in_payment_grace_period' => $this->inPaymentGracePeriod(),
            'grace_period_ends_at' => $this->grace_period_ends_at?->toIso8601String(),
            'usage' => [
                'projects_used' => $usage['projects_used'],
                'projects_limit' => $usage['projects_limit'],
                'members_used' => $usage['members_used'],
                'members_limit' => $usage['members_limit'],
                'storage_used_mb' => $usage['storage_used_mb'],
                'storage_limit_mb' => $usage['storage_limit_mb'],
            ],
        ];
    }
}
