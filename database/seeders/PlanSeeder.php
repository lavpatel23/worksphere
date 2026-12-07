<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Seed the default Free, Pro, and Enterprise subscription plans.
     */
    public function run(): void
    {
        Plan::query()->updateOrCreate(
            ['slug' => 'free'],
            [
                'name' => 'Free',
                'description' => 'Essential workspace tools for small teams getting started.',
                'stripe_product_id' => null,
                'stripe_monthly_price_id' => null,
                'stripe_annual_price_id' => null,
                'monthly_price_cents' => 0,
                'annual_price_cents' => 0,
                'currency' => config('cashier.currency', 'usd'),
                'limits' => [
                    'max_projects' => 2,
                    'max_members' => 3,
                    'max_storage_mb' => 500,
                ],
                'features' => [
                    'advanced_reports' => false,
                    'advanced_analytics' => false,
                    'priority_support' => false,
                    'bullets' => [
                        'Up to 2 projects',
                        'Up to 3 team members',
                        '500 MB private storage',
                        'Basic workspace reports',
                    ],
                ],
                'is_recommended' => false,
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        Plan::query()->updateOrCreate(
            ['slug' => 'pro'],
            [
                'name' => 'Pro',
                'description' => 'Built for growing engineering and product teams shipping weekly.',
                'stripe_product_id' => config('services.stripe.plans.pro.product_id'),
                'stripe_monthly_price_id' => config('services.stripe.plans.pro.monthly_price_id'),
                'stripe_annual_price_id' => config('services.stripe.plans.pro.annual_price_id'),
                'monthly_price_cents' => 1900,
                'annual_price_cents' => 19000,
                'currency' => config('cashier.currency', 'usd'),
                'limits' => [
                    'max_projects' => 20,
                    'max_members' => 15,
                    'max_storage_mb' => 10240,
                ],
                'features' => [
                    'advanced_reports' => true,
                    'advanced_analytics' => false,
                    'priority_support' => false,
                    'bullets' => [
                        'Up to 20 projects',
                        'Up to 15 team members',
                        '10 GB private storage',
                        'Advanced reports & PDF exports',
                    ],
                ],
                'is_recommended' => true,
                'is_active' => true,
                'sort_order' => 2,
            ]
        );

        Plan::query()->updateOrCreate(
            ['slug' => 'enterprise'],
            [
                'name' => 'Enterprise',
                'description' => 'Unlimited scale, executive analytics, and priority onboarding.',
                'stripe_product_id' => config('services.stripe.plans.enterprise.product_id'),
                'stripe_monthly_price_id' => config('services.stripe.plans.enterprise.monthly_price_id'),
                'stripe_annual_price_id' => config('services.stripe.plans.enterprise.annual_price_id'),
                'monthly_price_cents' => 4900,
                'annual_price_cents' => 49000,
                'currency' => config('cashier.currency', 'usd'),
                'limits' => [
                    'max_projects' => null,
                    'max_members' => null,
                    'max_storage_mb' => 102400,
                ],
                'features' => [
                    'advanced_reports' => true,
                    'advanced_analytics' => true,
                    'priority_support' => true,
                    'bullets' => [
                        'Unlimited projects',
                        'Unlimited team members',
                        '100 GB private storage',
                        'Advanced analytics & priority support',
                    ],
                ],
                'is_recommended' => false,
                'is_active' => true,
                'sort_order' => 3,
            ]
        );
    }
}
