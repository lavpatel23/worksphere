<?php

namespace App\Models;

use App\Enums\WorkspaceRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'email',
    'password',
    'avatar_path',
    'job_title',
    'timezone',
    'notification_preferences',
])]
#[Hidden([
    'password',
    'remember_token',
])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
            'is_active' => 'boolean',
            'notification_preferences' => 'array',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Scope query to active user accounts.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope query to platform administrator accounts.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopePlatformAdmins(Builder $query): Builder
    {
        return $query->where('is_platform_admin', true);
    }

    /**
     * Get the public URL for the user's avatar if uploaded.
     *
     * @return Attribute<?string, never>
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->avatar_path
                ? Storage::disk('public')->url($this->avatar_path)
                : null,
        );
    }

    /**
     * Get up to two uppercase initials for avatar fallback rendering.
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

    /**
     * Determine whether the user is a platform administrator.
     */
    public function isPlatformAdmin(): bool
    {
        return (bool) $this->is_platform_admin;
    }

    /**
     * Determine whether the user account is active.
     */
    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Determine whether the user has a local password configured.
     */
    public function hasPassword(): bool
    {
        return $this->password !== null;
    }

    /**
     * Get effective notification preferences merged with defaults.
     *
     * @return array{email_notifications: bool, security_alerts: bool, product_updates: bool}
     */
    public function effectiveNotificationPreferences(): array
    {
        $defaults = [
            'email_notifications' => true,
            'security_alerts' => true,
            'product_updates' => false,
        ];

        $stored = is_array($this->notification_preferences) ? $this->notification_preferences : [];

        return [
            'email_notifications' => (bool) ($stored['email_notifications'] ?? $defaults['email_notifications']),
            'security_alerts' => (bool) ($stored['security_alerts'] ?? $defaults['security_alerts']),
            'product_updates' => (bool) ($stored['product_updates'] ?? $defaults['product_updates']),
        ];
    }

    /**
     * @return HasMany<Workspace, $this>
     */
    public function ownedWorkspaces(): HasMany
    {
        return $this->hasMany(Workspace::class, 'owner_id');
    }

    /**
     * Invitations sent by this user across workspaces.
     *
     * @return HasMany<WorkspaceInvitation, $this>
     */
    public function sentInvitations(): HasMany
    {
        return $this->hasMany(WorkspaceInvitation::class, 'invited_by');
    }

    /**
     * Projects where this user is assigned as Project Manager.
     *
     * @return HasMany<Project, $this>
     */
    public function managedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'project_manager_id');
    }

    /**
     * Projects this user is assigned to as a project member.
     *
     * @return BelongsToMany<Project, $this, ProjectMember, 'projectMembership'>
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_members')
            ->using(ProjectMember::class)
            ->as('projectMembership')
            ->withPivot(['id', 'workspace_id', 'role', 'added_by'])
            ->withTimestamps();
    }

    /**
     * Tasks assigned to this user.
     *
     * @return BelongsToMany<Task, $this>
     */
    public function assignedTasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'task_assignees')
            ->withPivot(['workspace_id', 'assigned_by'])
            ->withTimestamps();
    }

    /**
     * All workspaces this user belongs to via the workspace_user pivot table.
     *
     * @return BelongsToMany<Workspace, $this, WorkspaceUser, 'membership'>
     */
    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'workspace_user')
            ->using(WorkspaceUser::class)
            ->as('membership')
            ->withPivot(['id', 'role', 'joined_at', 'invited_by'])
            ->withTimestamps();
    }

    /**
     * The user's last selected active workspace.
     *
     * @return BelongsTo<Workspace, $this>
     */
    public function currentWorkspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'current_workspace_id');
    }

    /**
     * Resolve the user's role inside a specific workspace.
     */
    public function workspaceRole(Workspace $workspace): ?WorkspaceRole
    {
        if ($this->relationLoaded('workspaces')) {
            $matched = $this->workspaces->firstWhere('id', $workspace->id);

            return $matched?->membership?->role;
        }

        return $workspace->roleFor($this);
    }

    /**
     * Determine whether the user is a member of the given workspace.
     */
    public function belongsToWorkspace(Workspace $workspace): bool
    {
        return $this->workspaceRole($workspace) !== null;
    }

    /**
     * Determine whether the user holds one of the specified roles in the given workspace.
     */
    public function hasWorkspaceRole(Workspace $workspace, WorkspaceRole ...$roles): bool
    {
        $role = $this->workspaceRole($workspace);

        return $role !== null && in_array($role, $roles, true);
    }

    /**
     * Determine whether the user owns the given workspace.
     */
    public function ownsWorkspace(Workspace $workspace): bool
    {
        return (int) $workspace->owner_id === (int) $this->id;
    }
}
