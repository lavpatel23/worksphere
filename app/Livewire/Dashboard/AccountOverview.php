<?php

namespace App\Livewire\Dashboard;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class AccountOverview extends Component
{
    public bool $showUpcomingRoadmap = false;

    /**
     * Compute the user's Phase 1 onboarding checklist items and completion percentage.
     *
     * @return array{
     *     items: array<int, array{label: string, description: string, completed: bool, route: ?string, cta: ?string}>,
     *     completed_count: int,
     *     total_count: int,
     *     percentage: int
     * }
     */
    #[Computed]
    public function onboarding(): array
    {
        $user = Auth::user();

        $items = [
            [
                'label' => __('Verify email address'),
                'description' => __('Secures account recovery and team invitation delivery.'),
                'completed' => $user->hasVerifiedEmail(),
                'route' => $user->hasVerifiedEmail() ? null : route('verification.notice'),
                'cta' => $user->hasVerifiedEmail() ? null : __('Verify now'),
            ],
            [
                'label' => __('Complete profile & job title'),
                'description' => __('Help teammates recognize your role across workspaces.'),
                'completed' => filled($user->job_title),
                'route' => route('profile.edit'),
                'cta' => filled($user->job_title) ? __('Edit') : __('Add title'),
            ],
            [
                'label' => __('Upload profile avatar'),
                'description' => __('Personalize task cards, comments, and workspace rosters.'),
                'completed' => filled($user->avatar_path),
                'route' => route('profile.edit'),
                'cta' => filled($user->avatar_path) ? __('Update') : __('Upload photo'),
            ],
            [
                'label' => __('Configure timezone & alerts'),
                'description' => __('Ensure due dates and security alerts match your local clock.'),
                'completed' => $user->timezone !== 'UTC' || $user->notification_preferences !== null,
                'route' => route('profile.edit').'#account-settings',
                'cta' => __('Preferences'),
            ],
        ];

        $completedCount = collect($items)->where('completed', true)->count();
        $totalCount = count($items);

        return [
            'items' => $items,
            'completed_count' => $completedCount,
            'total_count' => $totalCount,
            'percentage' => (int) round(($completedCount / max($totalCount, 1)) * 100),
        ];
    }

    public function toggleRoadmap(): void
    {
        $this->showUpcomingRoadmap = ! $this->showUpcomingRoadmap;
    }

    public function render(): View
    {
        return view('livewire.dashboard.account-overview');
    }
}
