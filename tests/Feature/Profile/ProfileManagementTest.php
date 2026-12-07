<?php

use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

test('guests cannot access profile endpoints', function (): void {
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
    $this->patch(route('profile.update'))->assertRedirect(route('login'));
});

test('profile information and avatar can be updated and removed', function (): void {
    Storage::fake('public');

    $user = User::factory()->create();
    $avatar = UploadedFile::fake()->image('avatar.png', 200, 200);

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Updated Name',
            'email' => $user->email,
            'job_title' => 'Principal Architect',
            'timezone' => 'Europe/London',
            'avatar' => $avatar,
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status');

    $user->refresh();
    expect($user->name)->toBe('Updated Name')
        ->and($user->job_title)->toBe('Principal Architect')
        ->and($user->timezone)->toBe('Europe/London')
        ->and($user->avatar_path)->not->toBeNull()
        ->and($user->hasVerifiedEmail())->toBeTrue();

    Storage::disk('public')->assertExists($user->avatar_path);

    $oldAvatarPath = $user->avatar_path;

    $this->actingAs($user)
        ->delete(route('profile.avatar.destroy'))
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->avatar_path)->toBeNull();
    Storage::disk('public')->assertMissing($oldAvatarPath);
});

test('changing email resets verification status and sends verification notification', function (): void {
    Notification::fake();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => 'new-email@worksphere.test',
            'timezone' => $user->timezone,
        ])
        ->assertRedirect(route('profile.edit'));

    $user->refresh();
    expect($user->email)->toBe('new-email@worksphere.test')
        ->and($user->hasVerifiedEmail())->toBeFalse();

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('password can be updated and dispatches security notification', function (): void {
    Notification::fake();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'UpdatedPass123',
            'password_confirmation' => 'UpdatedPass123',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status');

    expect(Hash::check('UpdatedPass123', (string) $user->fresh()->password))->toBeTrue();
    Notification::assertSentTo($user, PasswordChangedNotification::class);
});

test('account preferences can be updated', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.settings.update'), [
            'timezone' => 'Asia/Kolkata',
            'email_notifications' => '1',
            'product_updates' => '1',
        ])
        ->assertRedirect(route('profile.edit'));

    $user->refresh();
    expect($user->timezone)->toBe('Asia/Kolkata')
        ->and($user->effectiveNotificationPreferences())->toBe([
            'email_notifications' => true,
            'security_alerts' => false,
            'product_updates' => true,
        ]);
});

test('user can delete their account with correct password', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'wrong-password'])
        ->assertSessionHasErrors('password');

    expect(User::query()->find($user->id))->not->toBeNull();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect('/');

    $this->assertGuest();
    expect(User::query()->find($user->id))->toBeNull();
});
