<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'description',
    'stripe_product_id',
    'stripe_monthly_price_id',
    'stripe_annual_price_id',
    'monthly_price_cents',
    'annual_price_cents',
    'currency',
    'limits',
    'features',
    'is_recommended',
    'is_active',
    'sort_order',
])]
class Plan extends Model
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monthly_price_cents' => 'integer',
            'annual_price_cents' => 'integer',
            'limits' => 'array',
            'features' => 'array',
            'is_recommended' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Workspace, $this>
     */
    public function workspaces(): HasMany
    {
        return $this->hasMany(Workspace::class);
    }

    /**
     * @param  Builder<Plan>  $query
     * @return Builder<Plan>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isFree(): bool
    {
        return $this->slug === 'free' || ($this->monthly_price_cents === 0 && $this->annual_price_cents === 0);
    }

    public function stripePriceIdFor(string $interval): ?string
    {
        return $interval === 'annual'
            ? $this->stripe_annual_price_id
            : $this->stripe_monthly_price_id;
    }

    public function formattedMonthlyPrice(): string
    {
        if ($this->monthly_price_cents === 0) {
            return '$0';
        }

        return '$'.number_format($this->monthly_price_cents / 100, 0);
    }

    public function formattedAnnualPrice(): string
    {
        if ($this->annual_price_cents === 0) {
            return '$0';
        }

        return '$'.number_format($this->annual_price_cents / 100, 0);
    }

    public function limit(string $key): ?int
    {
        $value = $this->limits[$key] ?? null;

        return $value === null ? null : (int) $value;
    }

    public function hasFeature(string $key): bool
    {
        return (bool) ($this->features[$key] ?? false);
    }

    /**
     * Find an active plan matching a Stripe Price ID (monthly or annual).
     */
    public static function findByStripePriceId(?string $priceId): ?self
    {
        if ($priceId === null || $priceId === '') {
            return null;
        }

        return self::query()
            ->where('stripe_monthly_price_id', $priceId)
            ->orWhere('stripe_annual_price_id', $priceId)
            ->first();
    }

    public static function freePlan(): self
    {
        return self::query()->firstOrCreate(
            ['slug' => 'free'],
            [
                'name' => 'Free',
                'description' => 'Essential workspace tools for small teams getting started.',
                'monthly_price_cents' => 0,
                'annual_price_cents' => 0,
                'currency' => 'usd',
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
                        '500 MB private file storage',
                        'Basic workspace reports',
                    ],
                ],
                'is_recommended' => false,
                'is_active' => true,
                'sort_order' => 1,
            ]
        );
    }
}
