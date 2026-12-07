<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;

test('login screen can be rendered', function (): void {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Welcome back');
});

test('users can authenticate using the login screen and login metadata is recorded', function (): void {
    $user = User::factory()->create();

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard'));

    $user->refresh();
    expect($user->last_login_at)->not->toBeNull()
        ->and($user->last_login_ip)->not->toBeNull();
});

test('users cannot authenticate with invalid password', function (): void {
    $user = User::factory()->create();

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('suspended users cannot log in and active middleware logs them out', function (): void {
    $inactiveUser = User::factory()->inactive()->create();

    $this->post(route('login'), [
        'email' => $inactiveUser->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();

    $activeUser = User::factory()->create();
    $this->actingAs($activeUser);
    $activeUser->forceFill(['is_active' => false])->save();

    $this->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('login attempts are rate limited after five failures', function (): void {
    $user = User::factory()->create();
    $throttleKey = strtolower($user->email).'|127.0.0.1';
    RateLimiter::clear($throttleKey);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
    }

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
    RateLimiter::clear($throttleKey);
});

test('users can log out', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $this->assertGuest();
    $response->assertRedirect(route('login'));
});

test('users can authenticate via google socialite callback', function (): void {
    $socialiteUser = Mockery::mock(SocialiteUser::class);
    $socialiteUser->shouldReceive('getId')->andReturn('google-oauth-12345');
    $socialiteUser->shouldReceive('getEmail')->andReturn('oauth.user@worksphere.test');
    $socialiteUser->shouldReceive('getName')->andReturn('OAuth User');

    Socialite::fake('google', $socialiteUser);

    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();

    $user = User::query()->where('email', 'oauth.user@worksphere.test')->first();
    expect($user)->not->toBeNull()
        ->and($user->google_id)->toBe('google-oauth-12345')
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->hasPassword())->toBeFalse();
});
