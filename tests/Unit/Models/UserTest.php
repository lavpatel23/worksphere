<?php

use App\Models\User;

test('user initials helper extracts up to two uppercase letters', function (): void {
    $user = new User(['name' => 'Alex Morgan Rivera']);

    expect($user->initials())->toBe('AM');
});

test('user role and status helpers reflect attributes accurately', function (): void {
    $user = new User;
    $user->is_platform_admin = true;
    $user->is_active = false;

    expect($user->isPlatformAdmin())->toBeTrue()
        ->and($user->isActive())->toBeFalse()
        ->and($user->hasPassword())->toBeFalse();
});

test('user effective notification preferences merge defaults safely', function (): void {
    $user = new User([
        'notification_preferences' => ['product_updates' => true],
    ]);

    expect($user->effectiveNotificationPreferences())->toBe([
        'email_notifications' => true,
        'security_alerts' => true,
        'product_updates' => true,
    ]);
});
