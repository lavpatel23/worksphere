<?php

namespace App\Services\Workspace;

use App\Enums\InvitationStatus;
use App\Enums\WorkspaceRole;
use App\Events\WorkspaceInvitationAccepted;
use App\Events\WorkspaceInvitationSent;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Notifications\WorkspaceInvitationNotification;
use App\Services\Billing\SubscriptionFeatureService;
use App\Support\WorkspaceContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WorkspaceInvitationService
{
    public function __construct(
        private readonly WorkspaceContext $workspaceContext,
        private readonly SubscriptionFeatureService $featureService,
    ) {}

    /**
     * Create and dispatch a secure workspace invitation.
     *
     * @throws ValidationException
     */
    public function sendInvitation(
        Workspace $workspace,
        User $inviter,
        string $email,
        WorkspaceRole $role,
        int $expiresInDays = 7,
    ): WorkspaceInvitation {
        $normalizedEmail = strtolower(trim($email));

        Gate::forUser($inviter)->authorize('create', [WorkspaceInvitation::class, $workspace, $role]);
        $this->featureService->ensureCanInviteMember($workspace);

        $alreadyMember = $workspace->members()
            ->where('users.email', $normalizedEmail)
            ->exists();

        if ($alreadyMember) {
            throw ValidationException::withMessages([
                'email' => __('This user is already a member of :workspace.', ['workspace' => $workspace->name]),
            ]);
        }

        // Sweep any stale pending invitation for this email before duplicate check
        WorkspaceInvitation::query()
            ->forWorkspace($workspace)
            ->forEmail($normalizedEmail)
            ->expiredPending()
            ->update(['status' => InvitationStatus::Expired->value]);

        $duplicatePending = WorkspaceInvitation::query()
            ->forWorkspace($workspace)
            ->forEmail($normalizedEmail)
            ->pending()
            ->exists();

        if ($duplicatePending) {
            throw ValidationException::withMessages([
                'email' => __('A pending invitation already exists for :email.', ['email' => $normalizedEmail]),
            ]);
        }

        $tokens = WorkspaceInvitation::generateTokenPair();

        $invitation = DB::transaction(function () use ($workspace, $inviter, $normalizedEmail, $role, $expiresInDays, $tokens): WorkspaceInvitation {
            $record = new WorkspaceInvitation([
                'email' => $normalizedEmail,
                'role' => $role,
                'expires_at' => now()->addDays(max(1, min($expiresInDays, 30))),
            ]);

            $record->forceFill([
                'uuid' => (string) Str::uuid(),
                'workspace_id' => $workspace->id,
                'invited_by' => $inviter->id,
                'token_hash' => $tokens['hash'],
                'status' => InvitationStatus::Pending,
            ])->save();

            return $record->load(['workspace', 'inviter']);
        });

        event(new WorkspaceInvitationSent($invitation, $tokens['plain']));

        $existingUser = User::query()
            ->active()
            ->where('email', $normalizedEmail)
            ->first();

        if ($existingUser !== null) {
            $existingUser->notify(new WorkspaceInvitationNotification($invitation, $tokens['plain']));
        }

        return $invitation;
    }

    /**
     * Rotate the token, extend expiry, and resend a pending invitation email.
     *
     * @throws ValidationException
     */
    public function resendInvitation(WorkspaceInvitation $invitation, User $actor, int $expiresInDays = 7): WorkspaceInvitation
    {
        $invitation->loadMissing('workspace');

        if ($invitation->isPending() && $invitation->isExpired()) {
            $invitation->forceFill(['status' => InvitationStatus::Expired])->save();

            throw ValidationException::withMessages([
                'invitation' => __('This invitation has already expired. Please send a new invitation.'),
            ]);
        }

        Gate::forUser($actor)->authorize('resend', $invitation);

        $tokens = WorkspaceInvitation::generateTokenPair();

        $invitation->forceFill([
            'token_hash' => $tokens['hash'],
            'expires_at' => now()->addDays(max(1, min($expiresInDays, 30))),
        ])->save();

        $invitation->load(['workspace', 'inviter']);

        event(new WorkspaceInvitationSent($invitation, $tokens['plain']));

        return $invitation;
    }

    /**
     * Revoke a pending invitation so it can no longer be accepted.
     */
    public function revokeInvitation(WorkspaceInvitation $invitation, User $actor): WorkspaceInvitation
    {
        $invitation->loadMissing('workspace');

        Gate::forUser($actor)->authorize('revoke', $invitation);

        $invitation->forceFill([
            'status' => InvitationStatus::Revoked,
            'revoked_at' => now(),
        ])->save();

        return $invitation->refresh();
    }

    /**
     * Look up an invitation by its plaintext token, synchronizing expiry state if needed.
     */
    public function findByToken(string $plainToken): ?WorkspaceInvitation
    {
        $tokenHash = hash('sha256', $plainToken);

        $invitation = WorkspaceInvitation::query()
            ->with(['workspace', 'inviter'])
            ->where('token_hash', $tokenHash)
            ->first();

        if ($invitation !== null && $invitation->isPending() && $invitation->isExpired()) {
            $invitation->forceFill(['status' => InvitationStatus::Expired])->save();
        }

        return $invitation;
    }

    /**
     * Accept an invitation for the authenticated user and attach them to the workspace.
     *
     * @throws ValidationException
     */
    public function acceptInvitation(WorkspaceInvitation $invitation, User $user): Workspace
    {
        $invitation->loadMissing(['workspace', 'inviter']);

        Gate::forUser($user)->authorize('accept', $invitation);

        if ($invitation->isPending() && $invitation->isExpired()) {
            $invitation->forceFill(['status' => InvitationStatus::Expired])->save();
        }

        if (! $invitation->isActionable()) {
            throw ValidationException::withMessages([
                'invitation' => __('This invitation is :status and can no longer be accepted.', [
                    'status' => strtolower($invitation->status->label()),
                ]),
            ]);
        }

        $workspace = $invitation->workspace;

        if (! $workspace->isActive()) {
            throw ValidationException::withMessages([
                'invitation' => __('This workspace is currently inactive and cannot accept new members.'),
            ]);
        }

        DB::transaction(function () use ($invitation, $workspace, $user): void {
            if (! $workspace->hasMember($user)) {
                $workspace->members()->attach($user->id, [
                    'role' => $invitation->role->value,
                    'joined_at' => now(),
                    'invited_by' => $invitation->invited_by,
                ]);
            }

            $invitation->forceFill([
                'status' => InvitationStatus::Accepted,
                'accepted_at' => now(),
                'accepted_by_user_id' => $user->id,
            ])->save();

            $user->forceFill(['current_workspace_id' => $workspace->id])->saveQuietly();
            $this->workspaceContext->set($workspace, $invitation->role);

            if (app()->bound('session')) {
                session(['current_workspace_id' => $workspace->id]);
            }
        });

        event(new WorkspaceInvitationAccepted($invitation->refresh(), $user));

        return $workspace;
    }

    /**
     * Reject a pending invitation for the authenticated user.
     *
     * @throws ValidationException
     */
    public function rejectInvitation(WorkspaceInvitation $invitation, User $user): WorkspaceInvitation
    {
        $invitation->loadMissing('workspace');

        Gate::forUser($user)->authorize('reject', $invitation);

        if ($invitation->isPending() && $invitation->isExpired()) {
            $invitation->forceFill(['status' => InvitationStatus::Expired])->save();
        }

        if (! $invitation->isActionable()) {
            throw ValidationException::withMessages([
                'invitation' => __('This invitation is :status and can no longer be declined.', [
                    'status' => strtolower($invitation->status->label()),
                ]),
            ]);
        }

        $invitation->forceFill([
            'status' => InvitationStatus::Rejected,
            'rejected_at' => now(),
        ])->save();

        return $invitation->refresh();
    }

    /**
     * Mark all overdue pending invitations as expired.
     */
    public function expirePendingInvitations(): int
    {
        return WorkspaceInvitation::query()
            ->expiredPending()
            ->update([
                'status' => InvitationStatus::Expired->value,
                'updated_at' => now(),
            ]);
    }
}
