<x-app-layout>
    <x-slot:title>Profile &amp; Settings</x-slot:title>
    <x-slot:header>Profile &amp; Account Settings</x-slot:header>

    <div class="space-y-6">
        @if (! $user->hasVerifiedEmail())
            <x-alert type="warning" :dismissible="false">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span>Your email address <strong>{{ $user->email }}</strong> is not verified yet.</span>
                    <form method="POST" action="{{ route('verification.send') }}">
                        @csrf
                        <x-button type="submit" size="sm" variant="secondary">
                            Resend verification link
                        </x-button>
                    </form>
                </div>
            </x-alert>
        @endif

        <!-- Profile Information & Avatar -->
        <x-card title="Profile Information" description="Update your identity, profile photo, and email address.">
            <div class="mb-6 flex flex-col sm:flex-row sm:items-center gap-4 border-b border-slate-100 pb-6">
                <x-user-avatar :user="$user" size="lg" />
                <div class="space-y-1">
                    <p class="text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                    <p class="text-xs text-slate-500">JPG, PNG, or WEBP up to 2 MB.</p>
                    @if ($user->avatar_path)
                        <form method="POST" action="{{ route('profile.avatar.destroy') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-500 cursor-pointer">
                                Remove current photo
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PATCH')

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input
                        label="Full name"
                        name="name"
                        :value="old('name', $user->name)"
                        required
                    />

                    <x-input
                        label="Email address"
                        name="email"
                        type="email"
                        :value="old('email', $user->email)"
                        required
                        hint="Changing your email requires re-verification."
                    />

                    <x-input
                        label="Job title"
                        name="job_title"
                        :value="old('job_title', $user->job_title)"
                        placeholder="e.g., Senior Laravel Engineer"
                    />

                    <x-select label="Timezone" name="timezone" required>
                        @foreach ($timezones as $tz)
                            <option value="{{ $tz }}" @selected(old('timezone', $user->timezone) === $tz)>{{ $tz }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div>
                    <label for="avatar" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Upload new profile photo
                    </label>
                    <input
                        id="avatar"
                        name="avatar"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                    >
                    <x-input-error :messages="$errors->get('avatar')" class="mt-1.5" />
                </div>

                <div class="flex justify-end pt-2">
                    <x-button type="submit">Save Profile</x-button>
                </div>
            </form>
        </x-card>

        <!-- Account Settings & Notification Preferences -->
        <div id="account-settings">
            <x-card title="Account Preferences" description="Configure default timezone and security notification preferences.">
                <form method="POST" action="{{ route('profile.settings.update') }}" class="space-y-5">
                    @csrf
                    @method('PATCH')

                    <div class="max-w-md">
                        <x-select label="Default Display Timezone" name="timezone" required>
                            @foreach ($timezones as $tz)
                                <option value="{{ $tz }}" @selected(old('timezone', $user->timezone) === $tz)>{{ $tz }}</option>
                            @endforeach
                        </x-select>
                    </div>

                    <div class="space-y-3 border-t border-slate-100 pt-4">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input
                                type="checkbox"
                                name="email_notifications"
                                value="1"
                                @checked(old('email_notifications', $preferences['email_notifications']))
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            >
                            <span>
                                <span class="block text-sm font-medium text-slate-800">Workspace email notifications</span>
                                <span class="block text-xs text-slate-500">Receive task assignments, mentions, and project updates via email.</span>
                            </span>
                        </label>

                        <label class="flex items-start gap-3 cursor-pointer">
                            <input
                                type="checkbox"
                                name="security_alerts"
                                value="1"
                                @checked(old('security_alerts', $preferences['security_alerts']))
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            >
                            <span>
                                <span class="block text-sm font-medium text-slate-800">Security &amp; password alerts</span>
                                <span class="block text-xs text-slate-500">Receive an email whenever your password is changed.</span>
                            </span>
                        </label>

                        <label class="flex items-start gap-3 cursor-pointer">
                            <input
                                type="checkbox"
                                name="product_updates"
                                value="1"
                                @checked(old('product_updates', $preferences['product_updates']))
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            >
                            <span>
                                <span class="block text-sm font-medium text-slate-800">Product updates</span>
                                <span class="block text-xs text-slate-500">Occasional release notes and WorkSphere feature announcements.</span>
                            </span>
                        </label>
                    </div>

                    <div class="flex justify-end">
                        <x-button type="submit">Save Preferences</x-button>
                    </div>
                </form>
            </x-card>
        </div>

        <!-- Change Password -->
        <x-card
            title="{{ $user->hasPassword() ? 'Update Password' : 'Set Local Password' }}"
            description="Ensure your account is using a strong, unique password."
        >
            <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4 max-w-xl">
                @csrf
                @method('PUT')

                @if ($user->hasPassword())
                    <x-input
                        label="Current password"
                        name="current_password"
                        type="password"
                        required
                        autocomplete="current-password"
                    />
                @endif

                <x-input
                    label="New password"
                    name="password"
                    type="password"
                    required
                    autocomplete="new-password"
                />

                <x-input
                    label="Confirm new password"
                    name="password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                />

                <div class="flex justify-end pt-1">
                    <x-button type="submit">Update Password</x-button>
                </div>
            </form>
        </x-card>

        <!-- Livewire 4 Active Sessions Panel -->
        <livewire:profile.active-sessions-panel />

        <!-- Danger Zone: Delete Account -->
        <x-card title="Delete Account" description="Permanently delete your account and personal profile data.">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <p class="text-sm text-slate-600 max-w-xl">
                    Once your account is deleted, all personal data and active sessions are permanently removed. This action cannot be undone.
                </p>

                <x-button
                    type="button"
                    variant="danger"
                    x-data=""
                    x-on:click="$dispatch('open-modal', 'confirm-account-deletion')"
                >
                    Delete Account
                </x-button>
            </div>

            <x-modal name="confirm-account-deletion" :show="$errors->has('password') && old('_delete_account')">
                <form method="POST" action="{{ route('profile.destroy') }}" class="p-6 space-y-4">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="_delete_account" value="1">

                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Confirm account deletion</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            @if ($user->hasPassword())
                                Please enter your current password to permanently delete your account.
                            @else
                                Confirm that you want to permanently delete your WorkSphere account.
                            @endif
                        </p>
                    </div>

                    @if ($user->hasPassword())
                        <x-input
                            label="Password"
                            name="password"
                            type="password"
                            required
                            placeholder="••••••••"
                        />
                    @endif

                    <div class="flex justify-end gap-2.5 pt-2">
                        <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'confirm-account-deletion')">
                            Cancel
                        </x-button>
                        <x-button type="submit" variant="danger">
                            Permanently Delete
                        </x-button>
                    </div>
                </form>
            </x-modal>
        </x-card>
    </div>
</x-app-layout>
