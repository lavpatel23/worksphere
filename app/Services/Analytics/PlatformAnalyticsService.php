<?php

namespace App\Services\Analytics;

use App\Models\BillingEvent;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Cache;
use Laravel\Cashier\Subscription;

class PlatformAnalyticsService
{
    private const CACHE_KEY = 'platform:admin:analytics_metrics';

    /**
     * Compute platform-wide SaaS metrics with MRR estimation and subscription distribution.
     *
     * MRR estimation:
     * - Sums monthly price (or annual_price_cents / 12) for every active or trialing Cashier subscription
     *   matched to its configured Plan record via Stripe Price ID.
     *
     * @return array{
     *     total_users: int,
     *     new_registrations_30d: int,
     *     total_workspaces: int,
     *     active_subscriptions: int,
     *     free_workspaces: int,
     *     paid_workspaces: int,
     *     mrr_cents: int,
     *     formatted_mrr: string,
     *     failed_payments_count: int
     * }
     */
    public function metrics(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            now()->addMinutes(5),
            function (): array {
                $totalUsers = User::query()->count();
                $newRegistrations = User::query()
                    ->where('created_at', '>=', now()->subDays(30))
                    ->count();

                $totalWorkspaces = Workspace::query()->count();

                $activeSubscriptions = Subscription::query()
                    ->whereIn('stripe_status', ['active', 'trialing'])
                    ->get(['stripe_price']);

                $plansByMonthlyPrice = Plan::query()->whereNotNull('stripe_monthly_price_id')->get()->keyBy('stripe_monthly_price_id');
                $plansByAnnualPrice = Plan::query()->whereNotNull('stripe_annual_price_id')->get()->keyBy('stripe_annual_price_id');

                $mrrCents = 0;
                foreach ($activeSubscriptions as $subscription) {
                    $priceId = $subscription->stripe_price;
                    if ($priceId === null) {
                        continue;
                    }

                    if ($plansByMonthlyPrice->has($priceId)) {
                        $mrrCents += (int) $plansByMonthlyPrice->get($priceId)->monthly_price_cents;
                    } elseif ($plansByAnnualPrice->has($priceId)) {
                        $mrrCents += (int) round($plansByAnnualPrice->get($priceId)->annual_price_cents / 12);
                    }
                }

                $freePlanId = Plan::freePlan()->id;
                $paidWorkspaces = Workspace::query()
                    ->whereNotNull('plan_id')
                    ->where('plan_id', '!=', $freePlanId)
                    ->count();
                $freeWorkspaces = max(0, $totalWorkspaces - $paidWorkspaces);

                $failedPaymentsCount = BillingEvent::query()
                    ->where(function ($query): void {
                        $query->where('type', 'invoice.payment_failed')
                            ->orWhere('status', 'failed');
                    })
                    ->count();

                return [
                    'total_users' => $totalUsers,
                    'new_registrations_30d' => $newRegistrations,
                    'total_workspaces' => $totalWorkspaces,
                    'active_subscriptions' => $activeSubscriptions->count(),
                    'free_workspaces' => $freeWorkspaces,
                    'paid_workspaces' => $paidWorkspaces,
                    'mrr_cents' => $mrrCents,
                    'formatted_mrr' => '$'.number_format($mrrCents / 100, 2),
                    'failed_payments_count' => $failedPaymentsCount,
                ];
            },
        );
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
