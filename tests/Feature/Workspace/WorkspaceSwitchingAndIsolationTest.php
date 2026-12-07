<?php

use App\Enums\WorkspaceRole;
use App\Livewire\Workspace\WorkspaceSwitcher;
use App\Models\User;
use App\Models\Workspace;
use Livewire\Livewire;

test('user can hold distinct roles in different workspaces and switch active context', function (): void {
    $user = User::factory()->create();
    $otherOwner = User::factory()->create();

    $workspaceA = Workspace::factory()->create(['owner_id' => $user->id, 'name' => 'Workspace Alpha']);
    $workspaceB = Workspace::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Workspace Beta']);
    $workspaceB->members()->attach($user->id, [
        'role' => WorkspaceRole::Member->value,
        'joined_at' => now(),
    ]);

    expect($user->workspaceRole($workspaceA))->toBe(WorkspaceRole::Owner)
        ->and($user->workspaceRole($workspaceB))->toBe(WorkspaceRole::Member);

    $this->actingAs($user)
        ->post(route('workspaces.switch', $workspaceB))
        ->assertRedirect(route('workspaces.show', $workspaceB));

    expect($user->fresh()->current_workspace_id)->toBe($workspaceB->id);

    Livewire::actingAs($user)
        ->test(WorkspaceSwitcher::class)
        ->assertSee('Workspace Alpha')
        ->assertSee('Workspace Beta')
        ->call('selectWorkspace', $workspaceA->id)
        ->assertRedirect(route('workspaces.show', $workspaceA));

    expect($user->fresh()->current_workspace_id)->toBe($workspaceA->id);
});

test('non-members cannot access, switch to, or modify another tenants workspace', function (): void {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();

    $privateWorkspace = Workspace::factory()->create([
        'owner_id' => $owner->id,
        'name' => 'Secret Tenant',
    ]);

    $this->actingAs($outsider)->get(route('workspaces.show', $privateWorkspace))->assertForbidden();
    $this->actingAs($outsider)->post(route('workspaces.switch', $privateWorkspace))->assertForbidden();
    $this->actingAs($outsider)->get(route('workspaces.members.index', $privateWorkspace))->assertForbidden();
    $this->actingAs($outsider)->get(route('workspaces.edit', $privateWorkspace))->assertForbidden();
    $this->actingAs($outsider)->patch(route('workspaces.update', $privateWorkspace), [
        'name' => 'Breach',
        'timezone' => 'UTC',
        'date_format' => 'Y-m-d',
        'default_project_visibility' => 'workspace',
    ])->assertForbidden();
    $this->actingAs($outsider)->delete(route('workspaces.destroy', $privateWorkspace), [
        'confirmation_name' => 'Secret Tenant',
    ])->assertForbidden();

    $this->actingAs($outsider)
        ->get(route('workspaces.index'))
        ->assertOk()
        ->assertDontSee('Secret Tenant');
});

test('suspended workspace blocks member access via workspace middleware', function (): void {
    $owner = User::factory()->create();
    $suspendedWorkspace = Workspace::factory()->suspended()->create([
        'owner_id' => $owner->id,
        'name' => 'Frozen Corp',
    ]);

    $this->actingAs($owner)
        ->get(route('workspaces.show', $suspendedWorkspace))
        ->assertForbidden();

    $this->actingAs($owner)
        ->post(route('workspaces.switch', $suspendedWorkspace))
        ->assertForbidden();
});
