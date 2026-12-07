<?php

namespace App\Http\Controllers;

use App\Services\Auth\UserProfileService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly UserProfileService $profileService,
    ) {}

    /**
     * Display the initial Phase 1 SaaS foundation dashboard.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $sessionsCount = $this->profileService
            ->activeSessions($user, $request->session()->getId())
            ->count();

        return view('dashboard', [
            'user' => $user,
            'sessionsCount' => max($sessionsCount, 1),
        ]);
    }
}
