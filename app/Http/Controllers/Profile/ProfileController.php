<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\DestroyAccountRequest;
use App\Http\Requests\Profile\UpdateAccountSettingsRequest;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\Auth\UserProfileService;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly UserProfileService $profileService,
    ) {}

    /**
     * Display the user's profile, security, account settings, and session management page.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'timezones' => DateTimeZone::listIdentifiers(),
            'preferences' => $user->effectiveNotificationPreferences(),
        ]);
    }

    /**
     * Update the user's profile information and optional avatar.
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $this->profileService->updateProfile(
            $request->user(),
            $request->safe()->except('avatar'),
            $request->file('avatar'),
        );

        return redirect()
            ->route('profile.edit')
            ->with('status', __('Profile updated successfully.'));
    }

    /**
     * Remove the user's profile photo.
     */
    public function destroyAvatar(Request $request): RedirectResponse
    {
        $this->profileService->removeAvatar($request->user());

        return redirect()
            ->route('profile.edit')
            ->with('status', __('Profile photo removed.'));
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $this->profileService->updatePassword(
            $request->user(),
            $request->validated('password'),
            (string) $request->ip(),
        );

        return redirect()
            ->route('profile.edit')
            ->with('status', __('Password updated successfully.'));
    }

    /**
     * Update the user's account preferences and timezone.
     */
    public function updateSettings(UpdateAccountSettingsRequest $request): RedirectResponse
    {
        $this->profileService->updateAccountSettings($request->user(), [
            'timezone' => $request->validated('timezone'),
            'email_notifications' => $request->boolean('email_notifications'),
            'security_alerts' => $request->boolean('security_alerts'),
            'product_updates' => $request->boolean('product_updates'),
        ]);

        return redirect()
            ->route('profile.edit')
            ->with('status', __('Account settings saved.'));
    }

    /**
     * Delete the authenticated user's account.
     */
    public function destroy(DestroyAccountRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $this->profileService->deleteAccount($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', __('Your account has been permanently deleted.'));
    }
}
