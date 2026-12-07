<?php

namespace App\Http\Controllers;

use App\Services\Auth\UserProfileService;
use App\Support\WorkspaceContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly UserProfileService $profileService,
        private readonly WorkspaceContext $workspaceContext,
    ) {}

    /**
     * Display the user's overview dashboard with active workspace context.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $currentWorkspace = $this->workspaceContext->get();

        if ($currentWorkspace !== null) {
            $currentWorkspace->loadCount('members');
        }

        $sessionsCount = $this->profileService
            ->activeSessions($user, $request->session()->getId())
            ->count();

        return view('dashboard', [
            'user' => $user,
            'sessionsCount' => max($sessionsCount, 1),
            'workspacesCount' => $user->workspaces()->count(),
            'currentWorkspace' => $currentWorkspace,
            'currentWorkspaceRole' => $this->workspaceContext->role(),
        ]);
    }
}
