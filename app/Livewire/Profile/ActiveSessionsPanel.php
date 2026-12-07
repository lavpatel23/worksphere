<?php

namespace App\Livewire\Profile;

use App\Services\Auth\UserProfileService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ActiveSessionsPanel extends Component
{
    public string $currentPassword = '';

    public bool $confirmingLogoutOthers = false;

    /**
     * Get the authenticated user's active sessions.
     *
     * @return Collection<int, array{
     *     id: string,
     *     ip_address: string,
     *     browser: string,
     *     platform: string,
     *     is_current_device: bool,
     *     last_active: string
     * }>
     */
    #[Computed]
    public function sessions(): Collection
    {
        return app(UserProfileService::class)->activeSessions(
            Auth::user(),
            session()->getId(),
        );
    }

    /**
     * Revoke a single inactive or secondary browser session.
     */
    public function revokeSession(string $sessionId, UserProfileService $profileService): void
    {
        $revoked = $profileService->revokeSession(
            Auth::user(),
            $sessionId,
            session()->getId(),
        );

        unset($this->sessions);

        if ($revoked) {
            $this->dispatch('toast', type: 'success', message: __('Browser session signed out.'));

            return;
        }

        $this->dispatch('toast', type: 'error', message: __('Unable to revoke the selected session.'));
    }

    /**
     * Open the confirmation modal to log out all other browser sessions.
     */
    public function confirmLogoutOtherSessions(): void
    {
        $this->resetErrorBag();
        $this->currentPassword = '';
        $this->confirmingLogoutOthers = true;
    }

    /**
     * Log out all other browser sessions after optional password confirmation.
     */
    public function logoutOtherSessions(UserProfileService $profileService): void
    {
        $user = Auth::user();

        if ($user->hasPassword()) {
            $this->validate([
                'currentPassword' => ['required', 'string'],
            ]);

            if (! Hash::check($this->currentPassword, (string) $user->password)) {
                throw ValidationException::withMessages([
                    'currentPassword' => [__('The provided password does not match your current password.')],
                ]);
            }

            Auth::logoutOtherDevices($this->currentPassword);
        }

        $profileService->revokeOtherSessions($user, session()->getId());

        $this->confirmingLogoutOthers = false;
        $this->currentPassword = '';
        unset($this->sessions);

        $this->dispatch('toast', type: 'success', message: __('All other browser sessions have been signed out.'));
    }

    public function render(): View
    {
        return view('livewire.profile.active-sessions-panel');
    }
}
