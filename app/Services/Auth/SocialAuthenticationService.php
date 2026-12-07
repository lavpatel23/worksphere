<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class SocialAuthenticationService
{
    /**
     * Find an existing user or register a verified user from Google OAuth details.
     *
     * @throws AuthorizationException
     */
    public function findOrCreateGoogleUser(SocialiteUser $googleUser): User
    {
        return DB::transaction(function () use ($googleUser): User {
            $email = strtolower((string) $googleUser->getEmail());
            $googleId = (string) $googleUser->getId();

            $user = User::query()
                ->where('google_id', $googleId)
                ->orWhere('email', $email)
                ->first();

            if ($user !== null) {
                if (! $user->isActive()) {
                    throw new AuthorizationException(__('Your account has been suspended. Please contact support.'));
                }

                $user->forceFill([
                    'google_id' => $googleId,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();

                return $user;
            }

            $user = new User([
                'name' => (string) ($googleUser->getName() ?: $email),
                'email' => $email,
                'timezone' => 'UTC',
                'notification_preferences' => [
                    'email_notifications' => true,
                    'security_alerts' => true,
                    'product_updates' => false,
                ],
            ]);

            $user->forceFill([
                'google_id' => $googleId,
                'email_verified_at' => now(),
                'is_active' => true,
                'is_platform_admin' => false,
            ])->save();

            return $user;
        });
    }
}
