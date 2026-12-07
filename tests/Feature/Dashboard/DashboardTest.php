<?php

use App\Livewire\Dashboard\AccountOverview;
use App\Livewire\Profile\ActiveSessionsPanel;
use App\Models\User;
use App\Services\Auth\UserProfileService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

test('guests are redirected from dashboard to login', function (): void {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('verified user can view dashboard and interact with livewire account overview', function (): void {
    $user = User::factory()->create([
        'name' => 'Alex Morgan',
        'job_title' => 'Staff Engineer',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Welcome back, Alex Morgan')
        ->assertSee('Account Setup');

    Livewire::actingAs($user)
        ->test(AccountOverview::class)
        ->assertSee('Account Setup')
        ->assertSet('showUpcomingRoadmap', false)
        ->call('toggleRoadmap')
        ->assertSet('showUpcomingRoadmap', true)
        ->assertSee('Workspaces');
});

test('user can revoke own secondary database session but cannot revoke another users session', function (): void {
    config(['session.driver' => 'database']);

    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $ownOtherSessionId = 'own-other-session-123';
    $foreignSessionId = 'foreign-user-session-456';

    DB::table('sessions')->insert([
        [
            'id' => $ownOtherSessionId,
            'user_id' => $user->id,
            'ip_address' => '192.168.1.50',
            'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Chrome/120.0.0.0 Safari/537.36',
            'payload' => base64_encode('test'),
            'last_activity' => now()->subMinutes(5)->timestamp,
        ],
        [
            'id' => $foreignSessionId,
            'user_id' => $otherUser->id,
            'ip_address' => '10.0.0.12',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Firefox/121.0',
            'payload' => base64_encode('test'),
            'last_activity' => now()->subMinutes(2)->timestamp,
        ],
    ]);

    Livewire::actingAs($user)
        ->test(ActiveSessionsPanel::class)
        ->assertSee('192.168.1.50')
        ->assertDontSee('10.0.0.12')
        ->call('revokeSession', $ownOtherSessionId)
        ->assertDispatched('toast');

    expect(DB::table('sessions')->where('id', $ownOtherSessionId)->exists())->toBeFalse();

    // Ensure IDOR attempt against another user's session fails cleanly
    $revokedForeign = app(UserProfileService::class)->revokeSession($user, $foreignSessionId, 'current-id');
    expect($revokedForeign)->toBeFalse()
        ->and(DB::table('sessions')->where('id', $foreignSessionId)->exists())->toBeTrue();
});
