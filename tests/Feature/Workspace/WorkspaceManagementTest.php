<?php

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('verified user can create workspaces with unique slugs and logo upload', function (): void {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('workspaces.create'))
        ->assertOk()
        ->assertSee('New Workspace');

    $logo = UploadedFile::fake()->image('acme-logo.png', 128, 128);

    $response = $this->actingAs($user)->post(route('workspaces.store'), [
        'name' => 'Acme Engineering',
        'description' => 'Core engineering tenant',
        'timezone' => 'America/New_York',
        'logo' => $logo,
    ]);

    $workspace = Workspace::query()->where('slug', 'acme-engineering')->first();
    expect($workspace)->not->toBeNull()
        ->and((int) $workspace->owner_id)->toBe($user->id)
        ->and($workspace->logo_path)->not->toBeNull()
        ->and($user->fresh()->current_workspace_id)->toBe($workspace->id)
        ->and($user->workspaceRole($workspace))->toBe(WorkspaceRole::Owner);

    Storage::disk('public')->assertExists($workspace->logo_path);
    $response->assertRedirect(route('workspaces.show', $workspace));

    // Creating another workspace with the same name produces a unique slug
    $this->actingAs($user)->post(route('workspaces.store'), [
        'name' => 'Acme Engineering',
        'timezone' => 'UTC',
    ]);

    expect(Workspace::query()->where('slug', 'acme-engineering-1')->exists())->toBeTrue();
});

test('workspace owner and admin can update settings and logo while member is forbidden', function (): void {
    Storage::fake('public');

    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $member = User::factory()->create();

    $workspace = Workspace::factory()->create(['owner_id' => $owner->id, 'name' => 'Alpha Corp']);
    $workspace->members()->attach($admin->id, ['role' => WorkspaceRole::Admin->value, 'joined_at' => now()]);
    $workspace->members()->attach($member->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);

    $this->actingAs($member)
        ->get(route('workspaces.edit', $workspace))
        ->assertForbidden();

    $this->actingAs($member)
        ->patch(route('workspaces.update', $workspace), [
            'name' => 'Hacked Name',
            'timezone' => 'UTC',
            'date_format' => 'Y-m-d',
            'default_project_visibility' => 'workspace',
        ])
        ->assertForbidden();

    $newLogo = UploadedFile::fake()->image('new-logo.webp', 100, 100);

    $this->actingAs($admin)
        ->patch(route('workspaces.update', $workspace), [
            'name' => 'Alpha Technologies',
            'description' => 'Updated by admin',
            'timezone' => 'Europe/London',
            'date_format' => 'd/m/Y',
            'allow_pm_invitations' => '1',
            'default_project_visibility' => 'private',
            'logo' => $newLogo,
        ])
        ->assertRedirect(route('workspaces.edit', $workspace));

    $workspace->refresh();
    expect($workspace->name)->toBe('Alpha Technologies')
        ->and($workspace->effectiveSettings()['allow_pm_invitations'])->toBeTrue()
        ->and($workspace->effectiveSettings()['default_project_visibility'])->toBe('private');

    $logoPath = $workspace->logo_path;
    Storage::disk('public')->assertExists($logoPath);

    $this->actingAs($owner)
        ->delete(route('workspaces.logo.destroy', $workspace))
        ->assertRedirect(route('workspaces.edit', $workspace));

    expect($workspace->fresh()->logo_path)->toBeNull();
    Storage::disk('public')->assertMissing($logoPath);
});

test('only workspace owner can delete workspace with exact name confirmation', function (): void {
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id, 'name' => 'Nova Labs']);
    $workspace->members()->attach($admin->id, ['role' => WorkspaceRole::Admin->value, 'joined_at' => now()]);

    $this->actingAs($admin)
        ->delete(route('workspaces.destroy', $workspace), ['confirmation_name' => 'Nova Labs'])
        ->assertForbidden();

    $this->actingAs($owner)
        ->delete(route('workspaces.destroy', $workspace), ['confirmation_name' => 'Wrong Name'])
        ->assertSessionHasErrors('confirmation_name');

    expect(Workspace::query()->find($workspace->id))->not->toBeNull();

    // User owning a workspace cannot delete their personal account until workspace is deleted
    $this->actingAs($owner)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors('password');

    $this->actingAs($owner)
        ->delete(route('workspaces.destroy', $workspace), ['confirmation_name' => 'Nova Labs'])
        ->assertRedirect(route('workspaces.index'));

    expect(Workspace::query()->find($workspace->id))->toBeNull()
        ->and(Workspace::withTrashed()->find($workspace->id))->not->toBeNull();
});
