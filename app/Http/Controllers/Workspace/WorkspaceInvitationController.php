<?php

namespace App\Http\Controllers\Workspace;

use App\Enums\WorkspaceRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\StoreWorkspaceInvitationRequest;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Services\Workspace\WorkspaceInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkspaceInvitationController extends Controller
{
    public function __construct(
        private readonly WorkspaceInvitationService $invitationService,
    ) {}

    /**
     * Send a new workspace invitation.
     */
    public function store(StoreWorkspaceInvitationRequest $request, Workspace $workspace): RedirectResponse
    {
        $invitation = $this->invitationService->sendInvitation(
            $workspace,
            $request->user(),
            $request->validated('email'),
            WorkspaceRole::from($request->validated('role')),
            (int) ($request->validated('expires_in_days') ?? 7),
        );

        return redirect()
            ->route('workspaces.members.index', $workspace)
            ->with('status', __('Invitation sent to :email.', ['email' => $invitation->email]));
    }

    /**
     * Resend a pending workspace invitation with a rotated token.
     */
    public function resend(Request $request, Workspace $workspace, WorkspaceInvitation $invitation): RedirectResponse
    {
        if ((int) $invitation->workspace_id !== (int) $workspace->id) {
            abort(404);
        }

        $this->invitationService->resendInvitation($invitation, $request->user());

        return redirect()
            ->route('workspaces.members.index', $workspace)
            ->with('status', __('Invitation resent to :email.', ['email' => $invitation->email]));
    }

    /**
     * Revoke a pending workspace invitation.
     */
    public function revoke(Request $request, Workspace $workspace, WorkspaceInvitation $invitation): RedirectResponse
    {
        if ((int) $invitation->workspace_id !== (int) $workspace->id) {
            abort(404);
        }

        $this->invitationService->revokeInvitation($invitation, $request->user());

        return redirect()
            ->route('workspaces.members.index', $workspace)
            ->with('status', __('Invitation for :email has been revoked.', ['email' => $invitation->email]));
    }
}
