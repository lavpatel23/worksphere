<?php

namespace App\Services\Workspace;

use App\Enums\WorkspaceRole;
use App\Enums\WorkspaceStatus;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceUser;
use App\Support\WorkspaceContext;
use DateTimeZone;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WorkspaceService
{
    public function __construct(
        private readonly WorkspaceContext $workspaceContext,
    ) {}

    /**
     * Create a new workspace, attach the creator as Owner, and switch active context.
     *
     * @param  array{name: string, description?: ?string, timezone?: string}  $data
     */
    public function createWorkspace(User $owner, array $data, ?UploadedFile $logo = null): Workspace
    {
        return DB::transaction(function () use ($owner, $data, $logo): Workspace {
            $timezone = $data['timezone'] ?? $owner->timezone ?: 'UTC';
            if (! in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
                $timezone = 'UTC';
            }

            $workspace = new Workspace([
                'name' => $data['name'],
                'slug' => $this->generateUniqueSlug($data['name']),
                'description' => $data['description'] ?? null,
                'settings' => [
                    'timezone' => $timezone,
                    'date_format' => 'M j, Y',
                    'allow_pm_invitations' => false,
                    'default_project_visibility' => 'workspace',
                ],
            ]);

            $workspace->forceFill([
                'uuid' => (string) Str::uuid(),
                'owner_id' => $owner->id,
                'status' => WorkspaceStatus::Active,
                'plan_id' => Plan::freePlan()->id,
            ])->save();

            if ($logo !== null) {
                $logoPath = $logo->store("workspaces/{$workspace->id}/logos", 'public');
                $workspace->forceFill(['logo_path' => $logoPath])->save();
            }

            $workspace->members()->attach($owner->id, [
                'role' => WorkspaceRole::Owner->value,
                'joined_at' => now(),
                'invited_by' => $owner->id,
            ]);

            $owner->forceFill(['current_workspace_id' => $workspace->id])->saveQuietly();
            $this->workspaceContext->set($workspace, WorkspaceRole::Owner);

            if (app()->bound('session')) {
                session(['current_workspace_id' => $workspace->id]);
            }

            return $workspace->fresh();
        });
    }

    /**
     * Update workspace profile, settings, and optional logo.
     *
     * @param  array{
     *     name: string,
     *     description?: ?string,
     *     timezone?: string,
     *     date_format?: string,
     *     allow_pm_invitations?: bool,
     *     default_project_visibility?: string
     * }  $data
     */
    public function updateWorkspace(Workspace $workspace, array $data, ?UploadedFile $logo = null): Workspace
    {
        return DB::transaction(function () use ($workspace, $data, $logo): Workspace {
            $previousLogoPath = $workspace->logo_path;
            $existingSettings = $workspace->effectiveSettings();

            $newSettings = [
                'timezone' => $data['timezone'] ?? $existingSettings['timezone'],
                'date_format' => $data['date_format'] ?? $existingSettings['date_format'],
                'allow_pm_invitations' => (bool) ($data['allow_pm_invitations'] ?? $existingSettings['allow_pm_invitations']),
                'default_project_visibility' => $data['default_project_visibility'] ?? $existingSettings['default_project_visibility'],
            ];

            $payload = [
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'settings' => $newSettings,
            ];

            if ($logo !== null) {
                $payload['logo_path'] = $logo->store("workspaces/{$workspace->id}/logos", 'public');
            }

            $workspace->fill($payload)->save();

            if ($logo !== null && $previousLogoPath !== null) {
                Storage::disk('public')->delete($previousLogoPath);
            }

            return $workspace->refresh();
        });
    }

    /**
     * Remove the workspace logo from storage and clear logo_path.
     */
    public function removeLogo(Workspace $workspace): Workspace
    {
        if ($workspace->logo_path !== null) {
            Storage::disk('public')->delete($workspace->logo_path);
        }

        $workspace->forceFill(['logo_path' => null])->save();

        return $workspace->refresh();
    }

    /**
     * Switch the user's active workspace after validating membership and workspace status.
     *
     * @throws AuthorizationException
     */
    public function switchWorkspace(User $user, Workspace $workspace): WorkspaceRole
    {
        $role = $user->workspaceRole($workspace);

        if ($role === null) {
            throw new AuthorizationException(__('You are not a member of this workspace.'));
        }

        if (! $workspace->isActive()) {
            throw new AuthorizationException(__('Cannot switch to an inactive or suspended workspace.'));
        }

        $user->forceFill(['current_workspace_id' => $workspace->id])->saveQuietly();
        $this->workspaceContext->set($workspace, $role);

        if (app()->bound('session')) {
            session(['current_workspace_id' => $workspace->id]);
        }

        return $role;
    }

    /**
     * Update a workspace member's role with strict hierarchy and ownership protection.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function updateMemberRole(
        Workspace $workspace,
        User $actor,
        User $targetMember,
        WorkspaceRole $newRole,
    ): void {
        if ($newRole === WorkspaceRole::Owner) {
            throw ValidationException::withMessages([
                'role' => __('Use ownership transfer to assign a new Workspace Owner.'),
            ]);
        }

        if ((int) $workspace->owner_id === (int) $targetMember->id) {
            throw ValidationException::withMessages([
                'role' => __('The Workspace Owner role cannot be changed directly.'),
            ]);
        }

        if (! $actor->can('assignRole', [$workspace, $newRole])) {
            throw new AuthorizationException(__('You are not authorized to assign this role.'));
        }

        $membership = WorkspaceUser::query()
            ->where('workspace_id', $workspace->id)
            ->where('user_id', $targetMember->id)
            ->first();

        if ($membership === null) {
            throw ValidationException::withMessages([
                'member' => __('The selected user is not a member of this workspace.'),
            ]);
        }

        if ($membership->role === WorkspaceRole::Admin && $actor->workspaceRole($workspace) !== WorkspaceRole::Owner) {
            throw new AuthorizationException(__('Only the Workspace Owner can modify another Admin\'s role.'));
        }

        $membership->forceFill(['role' => $newRole])->save();
    }

    /**
     * Remove a member from the workspace and reset their active context if needed.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function removeMember(Workspace $workspace, User $actor, User $targetMember): void
    {
        if ((int) $workspace->owner_id === (int) $targetMember->id) {
            throw ValidationException::withMessages([
                'member' => __('The Workspace Owner cannot be removed from the workspace.'),
            ]);
        }

        $actorRole = $actor->workspaceRole($workspace);
        $targetRole = $targetMember->workspaceRole($workspace);

        if ($targetRole === null) {
            throw ValidationException::withMessages([
                'member' => __('This user does not belong to the workspace.'),
            ]);
        }

        if ($actorRole !== WorkspaceRole::Owner && $targetRole === WorkspaceRole::Admin) {
            throw new AuthorizationException(__('Only the Workspace Owner can remove an Admin.'));
        }

        DB::transaction(function () use ($workspace, $targetMember): void {
            $workspace->members()->detach($targetMember->id);

            if ((int) $targetMember->current_workspace_id === (int) $workspace->id) {
                $fallbackWorkspace = $targetMember->workspaces()->active()->first();
                $targetMember->forceFill([
                    'current_workspace_id' => $fallbackWorkspace?->id,
                ])->saveQuietly();
            }
        });
    }

    /**
     * Allow a non-owner member to leave a workspace voluntarily.
     *
     * @throws ValidationException
     */
    public function leaveWorkspace(Workspace $workspace, User $user): void
    {
        if ((int) $workspace->owner_id === (int) $user->id) {
            throw ValidationException::withMessages([
                'workspace' => __('Workspace Owners must transfer ownership or delete the workspace before leaving.'),
            ]);
        }

        DB::transaction(function () use ($workspace, $user): void {
            $workspace->members()->detach($user->id);

            if ((int) $user->current_workspace_id === (int) $workspace->id) {
                $fallback = $user->workspaces()->active()->first();
                $user->forceFill(['current_workspace_id' => $fallback?->id])->saveQuietly();

                if (app()->bound('session')) {
                    if ($fallback !== null) {
                        session(['current_workspace_id' => $fallback->id]);
                    } else {
                        session()->forget('current_workspace_id');
                    }
                }
            }
        });
    }

    /**
     * Transfer workspace ownership to another existing member atomically.
     *
     * @throws ValidationException
     */
    public function transferOwnership(Workspace $workspace, User $currentOwner, User $newOwner): Workspace
    {
        if ((int) $workspace->owner_id !== (int) $currentOwner->id) {
            throw new AuthorizationException(__('Only the current Workspace Owner can transfer ownership.'));
        }

        if ((int) $currentOwner->id === (int) $newOwner->id) {
            throw ValidationException::withMessages([
                'new_owner_id' => __('You are already the owner of this workspace.'),
            ]);
        }

        if (! $workspace->hasMember($newOwner)) {
            throw ValidationException::withMessages([
                'new_owner_id' => __('The selected user must already be a member of this workspace.'),
            ]);
        }

        return DB::transaction(function () use ($workspace, $currentOwner, $newOwner): Workspace {
            $workspace->forceFill(['owner_id' => $newOwner->id])->save();

            $workspace->members()->updateExistingPivot($newOwner->id, [
                'role' => WorkspaceRole::Owner->value,
            ]);

            $workspace->members()->updateExistingPivot($currentOwner->id, [
                'role' => WorkspaceRole::Admin->value,
            ]);

            return $workspace->refresh();
        });
    }

    /**
     * Soft-delete a workspace, clean up active user context pointers, and remove logo files.
     *
     * @throws AuthorizationException
     */
    public function deleteWorkspace(Workspace $workspace, User $actor): void
    {
        if ((int) $workspace->owner_id !== (int) $actor->id) {
            throw new AuthorizationException(__('Only the Workspace Owner can delete this workspace.'));
        }

        DB::transaction(function () use ($workspace, $actor): void {
            if ($workspace->logo_path !== null) {
                Storage::disk('public')->delete($workspace->logo_path);
                $workspace->forceFill(['logo_path' => null])->save();
            }

            User::query()
                ->where('current_workspace_id', $workspace->id)
                ->update(['current_workspace_id' => null]);

            $workspace->delete();

            $fallback = $actor->workspaces()->active()->first();

            if ($fallback !== null) {
                $actor->forceFill(['current_workspace_id' => $fallback->id])->saveQuietly();
                $this->workspaceContext->set($fallback, $fallback->membership->role);

                if (app()->bound('session')) {
                    session(['current_workspace_id' => $fallback->id]);
                }
            } else {
                $this->workspaceContext->clear();

                if (app()->bound('session')) {
                    session()->forget('current_workspace_id');
                }
            }
        });
    }

    /**
     * Generate a URL-safe, unique workspace slug.
     */
    private function generateUniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name) ?: 'workspace';
        $slug = $baseSlug;
        $counter = 1;

        while (Workspace::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
