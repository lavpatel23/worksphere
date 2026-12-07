<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Services\Workspace\WorkspaceInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvitationResponseController extends Controller
{
    public function __construct(
        private readonly WorkspaceInvitationService $invitationService,
    ) {}

    /**
     * Display the invitation review page from a signed link.
     */
    public function show(Request $request, string $token): View
    {
        $invitation = $this->invitationService->findByToken($token);

        if ($invitation === null) {
            abort(404, __('This workspace invitation could not be found.'));
        }

        if ($request->user() === null) {
            redirect()->setIntendedUrl($request->fullUrl());
        }

        $emailMatches = $request->user() !== null
            && strtolower($request->user()->email) === strtolower($invitation->email);

        return view('invitations.show', [
            'invitation' => $invitation,
            'token' => $token,
            'emailMatches' => $emailMatches,
        ]);
    }

    /**
     * Accept the workspace invitation for the authenticated user.
     */
    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->invitationService->findByToken($token);

        if ($invitation === null) {
            abort(404);
        }

        $workspace = $this->invitationService->acceptInvitation($invitation, $request->user());

        return redirect()
            ->route('workspaces.show', $workspace)
            ->with('status', __('Welcome to :workspace!', ['workspace' => $workspace->name]));
    }

    /**
     * Reject the workspace invitation for the authenticated user.
     */
    public function reject(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->invitationService->findByToken($token);

        if ($invitation === null) {
            abort(404);
        }

        $this->invitationService->rejectInvitation($invitation, $request->user());

        return redirect()
            ->route('dashboard')
            ->with('status', __('You declined the invitation to :workspace.', [
                'workspace' => $invitation->workspace->name,
            ]));
    }
}
