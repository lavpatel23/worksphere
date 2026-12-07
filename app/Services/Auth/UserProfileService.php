<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UserProfileService
{
    /**
     * Update the user's profile attributes and optionally replace their avatar.
     *
     * @param  array{name: string, email: string, job_title?: ?string, timezone: string}  $data
     */
    public function updateProfile(User $user, array $data, ?UploadedFile $avatar = null): User
    {
        return DB::transaction(function () use ($user, $data, $avatar): User {
            $emailChanged = strtolower($data['email']) !== strtolower($user->email);
            $previousAvatarPath = $user->avatar_path;

            if ($avatar !== null) {
                $data['avatar_path'] = $avatar->store("avatars/{$user->id}", 'public');
            }

            $user->fill([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'job_title' => $data['job_title'] ?? null,
                'timezone' => $data['timezone'],
                ...($avatar !== null ? ['avatar_path' => $data['avatar_path']] : []),
            ]);

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->save();

            if ($avatar !== null && $previousAvatarPath !== null) {
                Storage::disk('public')->delete($previousAvatarPath);
            }

            if ($emailChanged) {
                $user->sendEmailVerificationNotification();
            }

            return $user->refresh();
        });
    }

    /**
     * Remove the user's uploaded profile photo.
     */
    public function removeAvatar(User $user): User
    {
        if ($user->avatar_path !== null) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->forceFill(['avatar_path' => null])->save();

        return $user->refresh();
    }

    /**
     * Update the user's password and dispatch a security notification if opted in.
     */
    public function updatePassword(User $user, string $newPassword, string $ipAddress): void
    {
        $user->forceFill([
            'password' => $newPassword,
        ])->save();

        $preferences = $user->effectiveNotificationPreferences();

        if ($preferences['security_alerts']) {
            $user->notify(new PasswordChangedNotification($ipAddress));
        }
    }

    /**
     * Update account settings such as timezone and notification preferences.
     *
     * @param  array{timezone: string, email_notifications: bool, security_alerts: bool, product_updates: bool}  $settings
     */
    public function updateAccountSettings(User $user, array $settings): User
    {
        $user->fill([
            'timezone' => $settings['timezone'],
            'notification_preferences' => [
                'email_notifications' => $settings['email_notifications'],
                'security_alerts' => $settings['security_alerts'],
                'product_updates' => $settings['product_updates'],
            ],
        ])->save();

        return $user->refresh();
    }

    /**
     * List active database sessions for the given user.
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
    public function activeSessions(User $user, string $currentSessionId): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        return DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function (object $session) use ($currentSessionId, $user): array {
                $agent = $this->parseUserAgent((string) ($session->user_agent ?? ''));

                return [
                    'id' => (string) $session->id,
                    'ip_address' => (string) ($session->ip_address ?? 'Unknown'),
                    'browser' => $agent['browser'],
                    'platform' => $agent['platform'],
                    'is_current_device' => $session->id === $currentSessionId,
                    'last_active' => Carbon::createFromTimestamp((int) $session->last_activity)
                        ->timezone($user->timezone ?: 'UTC')
                        ->diffForHumans(),
                ];
            });
    }

    /**
     * Revoke a specific session belonging to the user (never the current session).
     */
    public function revokeSession(User $user, string $sessionId, string $currentSessionId): bool
    {
        if (config('session.driver') !== 'database' || $sessionId === $currentSessionId) {
            return false;
        }

        $deleted = DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('id', $sessionId)
            ->where('user_id', $user->id)
            ->delete();

        return $deleted > 0;
    }

    /**
     * Revoke all sessions belonging to the user except the current session.
     */
    public function revokeOtherSessions(User $user, string $currentSessionId): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentSessionId)
            ->delete();
    }

    /**
     * Permanently delete the user account and clean up associated session/avatar artifacts.
     */
    public function deleteAccount(User $user): void
    {
        DB::transaction(function () use ($user): void {
            if ($user->avatar_path !== null) {
                Storage::disk('public')->delete($user->avatar_path);
            }

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->delete();
            }

            $user->delete();
        });
    }

    /**
     * Parse browser and platform labels from a User-Agent header string.
     *
     * @return array{browser: string, platform: string}
     */
    private function parseUserAgent(string $userAgent): array
    {
        $platform = match (true) {
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Macintosh') || str_contains($userAgent, 'Mac OS') => 'macOS',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Chrome/') && ! str_contains($userAgent, 'Chromium/') => 'Chrome',
            str_contains($userAgent, 'Safari/') && ! str_contains($userAgent, 'Chrome/') => 'Safari',
            default => 'Unknown Browser',
        };

        return [
            'browser' => $browser,
            'platform' => $platform,
        ];
    }
}
