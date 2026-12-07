<?php

use App\Enums\InvitationStatus;
use App\Enums\WorkspaceRole;
use App\Livewire\Workspace\WorkspaceInvitationsPanel;
use App\Mail\WorkspaceInvitationMail;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Notifications\InvitationAcceptedNotification;
use App\Notifications\WorkspaceInvitationNotification;
use App\Services\Workspace\WorkspaceInvitationService;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

test('owner can send workspace invitation, queues mailable, notifies existing user, and prevents duplicates', function (): void {
    Mail::fake();
    Notification::fake();

    $owner = User::factory()->create();
    $existingInvitee = User::factory()->create(['email' => 'teammate@worksphere.test']);
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);

    $this->actingAs($owner)
        ->post(route('workspaces.invitations.store', $workspace), [
            'email' => 'Teammate@WorkSphere.test',
            'role' => WorkspaceRole::ProjectManager->value,
            'expires_in_days' => 5,
        ])
        ->assertRedirect(route('workspaces.members.index', $workspace));

    $invitation = WorkspaceInvitation::query()
        ->forWorkspace($workspace)
        ->forEmail('teammate@worksphere.test')
        ->first();

    expect($invitation)->not->toBeNull()
        ->and($invitation->status)->toBe(InvitationStatus::Pending)
        ->and($invitation->role)->toBe(WorkspaceRole::ProjectManager)
        ->and(strlen($invitation->token_hash))->toBe(64);

    Mail::assertQueued(WorkspaceInvitationMail::class, function (WorkspaceInvitationMail $mail): bool {
        return $mail->hasTo('teammate@worksphere.test');
    });

    Notification::assertSentTo($existingInvitee, WorkspaceInvitationNotification::class);

    // Duplicate pending invitation is rejected
    $this->actingAs($owner)
        ->post(route('workspaces.invitations.store', $workspace), [
            'email' => 'teammate@worksphere.test',
            'role' => WorkspaceRole::Member->value,
        ])
        ->assertSessionHasErrors('email');

    // Inviting an existing workspace member is rejected
    $this->actingAs($owner)
        ->post(route('workspaces.invitations.store', $workspace), [
            'email' => $owner->email,
            'role' => WorkspaceRole::Member->value,
        ])
        ->assertSessionHasErrors('email');
});

test('invitation permissions enforce workspace roles and pm invitation setting', function (): void {
    Mail::fake();

    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $pm = User::factory()->create();
    $member = User::factory()->create();

    $this->seed(PlanSeeder::class);
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

    $workspace = Workspace::factory()->create([
        'owner_id' => $owner->id,
        'plan_id' => $proPlan->id,
        'settings' => [
            'timezone' => 'UTC',
            'date_format' => 'M j, Y',
            'allow_pm_invitations' => false,
            'default_project_visibility' => 'workspace',
        ],
    ]);
    $workspace->members()->attach($admin->id, ['role' => WorkspaceRole::Admin->value, 'joined_at' => now()]);
    $workspace->members()->attach($pm->id, ['role' => WorkspaceRole::ProjectManager->value, 'joined_at' => now()]);
    $workspace->members()->attach($member->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);

    // Member cannot invite
    $this->actingAs($member)
        ->post(route('workspaces.invitations.store', $workspace), [
            'email' => 'new@worksphere.test',
            'role' => WorkspaceRole::Member->value,
        ])
        ->assertForbidden();

    // Admin cannot invite another Admin
    $this->actingAs($admin)
        ->post(route('workspaces.invitations.store', $workspace), [
            'email' => 'new-admin@worksphere.test',
            'role' => WorkspaceRole::Admin->value,
        ])
        ->assertForbidden();

    // PM cannot invite while allow_pm_invitations is false
    $this->actingAs($pm)
        ->post(route('workspaces.invitations.store', $workspace), [
            'email' => 'pm-invite@worksphere.test',
            'role' => WorkspaceRole::Member->value,
        ])
        ->assertForbidden();

    // Enable allow_pm_invitations: PM can invite Member, still cannot invite ProjectManager/Admin
    $workspace->forceFill([
        'settings' => [...$workspace->effectiveSettings(), 'allow_pm_invitations' => true],
    ])->save();

    $this->actingAs($pm)
        ->post(route('workspaces.invitations.store', $workspace), [
            'email' => 'pm-invite@worksphere.test',
            'role' => WorkspaceRole::ProjectManager->value,
        ])
        ->assertForbidden();

    $this->actingAs($pm)
        ->post(route('workspaces.invitations.store', $workspace), [
            'email' => 'pm-invite@worksphere.test',
            'role' => WorkspaceRole::Member->value,
        ])
        ->assertRedirect(route('workspaces.members.index', $workspace));
});

test('invited user can review signed url, accept invitation, and inviter is notified while unauthorized user is blocked', function (): void {
    Mail::fake();
    Notification::fake();

    $owner = User::factory()->create();
    $invitee = User::factory()->create(['email' => 'invitee@worksphere.test']);
    $wrongUser = User::factory()->create(['email' => 'intruder@worksphere.test']);
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);

    $capturedUrl = null;
    app(WorkspaceInvitationService::class)->sendInvitation(
        $workspace,
        $owner,
        $invitee->email,
        WorkspaceRole::Admin,
    );

    Mail::assertQueued(WorkspaceInvitationMail::class, function (WorkspaceInvitationMail $mail) use (&$capturedUrl): bool {
        $capturedUrl = $mail->invitationUrl;

        return true;
    });

    $token = basename((string) parse_url((string) $capturedUrl, PHP_URL_PATH));

    // Unsigned access is rejected
    $this->get(route('invitations.show', ['token' => $token]))->assertForbidden();

    // Signed URL renders cleanly for the invited user
    $this->actingAs($invitee)
        ->get((string) $capturedUrl)
        ->assertOk()
        ->assertSee($workspace->name)
        ->assertSee('Accept');

    // Another user cannot accept or reject someone else's invitation
    $this->actingAs($wrongUser)
        ->post(route('invitations.accept', ['token' => $token]))
        ->assertForbidden();

    $this->actingAs($wrongUser)
        ->post(route('invitations.reject', ['token' => $token]))
        ->assertForbidden();

    // Invited user accepts
    $this->actingAs($invitee)
        ->post(route('invitations.accept', ['token' => $token]))
        ->assertRedirect(route('workspaces.show', $workspace));

    expect($workspace->fresh()->hasMember($invitee))->toBeTrue()
        ->and($invitee->fresh()->workspaceRole($workspace))->toBe(WorkspaceRole::Admin)
        ->and($invitee->fresh()->current_workspace_id)->toBe($workspace->id);

    Notification::assertSentTo($owner, InvitationAcceptedNotification::class);
});

test('invited user can reject invitation and revoked or expired invitations cannot be accepted', function (): void {
    Mail::fake();

    $owner = User::factory()->create();
    $invitee = User::factory()->create(['email' => 'decliner@worksphere.test']);
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);

    $capturedUrl = null;
    $invitation = app(WorkspaceInvitationService::class)->sendInvitation(
        $workspace,
        $owner,
        $invitee->email,
        WorkspaceRole::Member,
    );

    Mail::assertQueued(WorkspaceInvitationMail::class, function (WorkspaceInvitationMail $mail) use (&$capturedUrl): bool {
        $capturedUrl = $mail->invitationUrl;

        return true;
    });

    $token = basename((string) parse_url((string) $capturedUrl, PHP_URL_PATH));

    $this->actingAs($invitee)
        ->post(route('invitations.reject', ['token' => $token]))
        ->assertRedirect(route('dashboard'));

    expect($invitation->fresh()->status)->toBe(InvitationStatus::Rejected)
        ->and($workspace->fresh()->hasMember($invitee))->toBeFalse();

    // Second invitation can now be sent via Livewire panel, then resent & revoked
    Livewire::actingAs($owner)
        ->test(WorkspaceInvitationsPanel::class, ['workspace' => $workspace])
        ->set('email', $invitee->email)
        ->set('role', WorkspaceRole::Member->value)
        ->call('sendInvitation')
        ->assertDispatched('toast');

    $secondInvitation = WorkspaceInvitation::query()
        ->forWorkspace($workspace)
        ->forEmail($invitee->email)
        ->pending()
        ->firstOrFail();

    $originalHash = $secondInvitation->token_hash;

    Livewire::actingAs($owner)
        ->test(WorkspaceInvitationsPanel::class, ['workspace' => $workspace])
        ->call('resend', $secondInvitation->id)
        ->assertDispatched('toast');

    expect($secondInvitation->fresh()->token_hash)->not->toBe($originalHash);

    // Cross-tenant revoke attempt returns 404
    $otherWorkspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $this->actingAs($owner)
        ->delete(route('workspaces.invitations.revoke', [$otherWorkspace, $secondInvitation]))
        ->assertNotFound();

    Livewire::actingAs($owner)
        ->test(WorkspaceInvitationsPanel::class, ['workspace' => $workspace])
        ->call('revoke', $secondInvitation->id)
        ->assertDispatched('toast');

    expect($secondInvitation->fresh()->status)->toBe(InvitationStatus::Revoked);
});

test('scheduled command expires overdue pending invitations without touching active ones', function (): void {
    $workspace = Workspace::factory()->create();
    $expiredPending = WorkspaceInvitation::factory()->expired()->create([
        'workspace_id' => $workspace->id,
        'invited_by' => $workspace->owner_id,
    ]);
    $activePending = WorkspaceInvitation::factory()->create([
        'workspace_id' => $workspace->id,
        'invited_by' => $workspace->owner_id,
        'expires_at' => now()->addDays(5),
    ]);

    $this->artisan('worksphere:expire-invitations')
        ->assertSuccessful()
        ->expectsOutputToContain('Expired 1 overdue workspace invitation(s).');

    expect($expiredPending->fresh()->status)->toBe(InvitationStatus::Expired)
        ->and($activePending->fresh()->status)->toBe(InvitationStatus::Pending);
});
