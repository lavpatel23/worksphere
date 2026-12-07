<?php

namespace App\Models;

use App\Enums\WorkspaceRole;
use App\Enums\WorkspaceStatus;
use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Cashier\Billable;

#[Fillable([
    'name',
    'slug',
    'logo_path',
    'description',
    'settings',
])]
class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use Billable, HasFactory, SoftDeletes;

    /**
     * Get the route key for implicit model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WorkspaceStatus::class,
            'settings' => 'array',
            'trial_ends_at' => 'datetime',
            'grace_period_ends_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return HasMany<BillingEvent, $this>
     */
    public function billingEvents(): HasMany
    {
        return $this->hasMany(BillingEvent::class);
    }

    /**
     * Get the customer name sent to Stripe when creating/syncing a Stripe Customer.
     */
    public function stripeName(): ?string
    {
        return $this->name;
    }

    /**
     * Get the customer email sent to Stripe (always the Workspace Owner's email).
     */
    public function stripeEmail(): ?string
    {
        $this->loadMissing('owner');

        return $this->owner?->email;
    }

    /**
     * Determine whether the workspace is currently within a failed-payment grace period.
     */
    public function inPaymentGracePeriod(): bool
    {
        return $this->grace_period_ends_at !== null && $this->grace_period_ends_at->isFuture();
    }

    /**
     * Resolve the workspace's effective subscription plan, falling back to Free.
     */
    public function effectivePlan(): Plan
    {
        if ($this->plan_id !== null) {
            $this->loadMissing(['plan', 'subscriptions']);
            $subscription = $this->subscription('default');

            if ($subscription === null || $subscription->valid() || $this->inPaymentGracePeriod()) {
                if ($this->plan !== null) {
                    return $this->plan;
                }
            }
        }

        return Plan::freePlan();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsToMany<User, $this, WorkspaceUser, 'membership'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_user')
            ->using(WorkspaceUser::class)
            ->as('membership')
            ->withPivot(['id', 'role', 'joined_at', 'invited_by'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<WorkspaceUser, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(WorkspaceUser::class);
    }

    /**
     * @return HasMany<WorkspaceInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(WorkspaceInvitation::class);
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * @return HasMany<Milestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class);
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * @return HasMany<TaskLabel, $this>
     */
    public function taskLabels(): HasMany
    {
        return $this->hasMany(TaskLabel::class);
    }

    /**
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Scope query to active workspaces.
     *
     * @param  Builder<Workspace>  $query
     * @return Builder<Workspace>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', WorkspaceStatus::Active);
    }

    /**
     * Scope query to workspaces where the given user is a member.
     *
     * @param  Builder<Workspace>  $query
     * @return Builder<Workspace>
     */
    public function scopeForMember(Builder $query, User $user): Builder
    {
        return $query->whereHas('members', function (Builder $memberQuery) use ($user): void {
            $memberQuery->where('users.id', $user->id);
        });
    }

    /**
     * Get the public URL for the workspace logo if uploaded.
     *
     * @return Attribute<?string, never>
     */
    protected function logoUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->logo_path
                ? Storage::disk('public')->url($this->logo_path)
                : null,
        );
    }

    /**
     * Get up to two uppercase initials for logo fallback display.
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $word): string => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');
    }

    public function isActive(): bool
    {
        return $this->status === WorkspaceStatus::Active;
    }

    public function isSuspended(): bool
    {
        return $this->status === WorkspaceStatus::Suspended;
    }

    /**
     * Resolve the workspace role for a given user safely.
     */
    public function roleFor(User $user): ?WorkspaceRole
    {
        if ($this->relationLoaded('memberships')) {
            $membership = $this->memberships->firstWhere('user_id', $user->id);

            return $membership?->role;
        }

        $membership = $this->memberships()
            ->where('user_id', $user->id)
            ->first();

        return $membership?->role;
    }

    public function hasMember(User $user): bool
    {
        return $this->roleFor($user) !== null;
    }

    /**
     * Merge workspace settings with sensible SaaS defaults.
     *
     * @return array{
     *     timezone: string,
     *     date_format: string,
     *     allow_pm_invitations: bool,
     *     default_project_visibility: string
     * }
     */
    public function effectiveSettings(): array
    {
        $stored = is_array($this->settings) ? $this->settings : [];

        return [
            'timezone' => (string) ($stored['timezone'] ?? 'UTC'),
            'date_format' => (string) ($stored['date_format'] ?? 'M j, Y'),
            'allow_pm_invitations' => (bool) ($stored['allow_pm_invitations'] ?? false),
            'default_project_visibility' => (string) ($stored['default_project_visibility'] ?? 'workspace'),
        ];
    }
}
