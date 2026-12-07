<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

test('registration screen can be rendered', function (): void {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Create your account');
});

test('new users can register and are redirected to email verification', function (): void {
    Event::fake([Registered::class]);

    $response = $this->post(route('register'), [
        'name' => 'Jane Doe',
        'email' => 'Jane.Doe@WorkSphere.test',
        'timezone' => 'America/New_York',
        'password' => 'SecurePass123',
        'password_confirmation' => 'SecurePass123',
    ]);

    $response->assertRedirect(route('verification.notice'));
    $this->assertAuthenticated();

    $user = User::query()->where('email', 'jane.doe@worksphere.test')->first();
    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Jane Doe')
        ->and($user->timezone)->toBe('America/New_York')
        ->and($user->isPlatformAdmin())->toBeFalse()
        ->and($user->isActive())->toBeTrue()
        ->and(Hash::check('SecurePass123', (string) $user->password))->toBeTrue();

    Event::assertDispatched(Registered::class);
});

test('registration rejects duplicate email and weak passwords', function (): void {
    User::factory()->create(['email' => 'taken@worksphere.test']);

    $this->post(route('register'), [
        'name' => 'Test',
        'email' => 'taken@worksphere.test',
        'timezone' => 'Invalid/Zone',
        'password' => 'short',
        'password_confirmation' => 'mismatch',
    ])->assertSessionHasErrors(['email', 'timezone', 'password']);

    $this->assertGuest();
});
