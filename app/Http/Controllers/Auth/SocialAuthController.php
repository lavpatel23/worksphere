<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\SocialAuthenticationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class SocialAuthController extends Controller
{
    public function __construct(
        private readonly SocialAuthenticationService $socialAuthService,
    ) {}

    /**
     * Redirect the user to Google's OAuth authentication page.
     */
    public function redirect(): RedirectResponse
    {
        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => __('Google authentication is not configured for this environment.')]);
        }

        return Socialite::driver('google')->redirect();
    }

    /**
     * Obtain the user information from Google and sign them in.
     */
    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
            $user = $this->socialAuthService->findOrCreateGoogleUser($googleUser);
        } catch (AuthorizationException $exception) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => $exception->getMessage()]);
        } catch (Throwable) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => __('Unable to authenticate with Google. Please try again.')]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
