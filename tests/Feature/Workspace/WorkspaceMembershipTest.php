<?php

use App\Enums\WorkspaceRole;
use App\Livewire\Workspace\WorkspaceMembersTable;
use App\Models\User;
use App\Models\Workspace;
use Livewire\Livewire;

test('workspace members table filters by search and role and enforces role assignment hierarchy', function (): void {
    $owner = User::factory()->create(['name' => 'Olivia Owner']);
    $admin = User::factory()->create(['name' => 'Adam Admin']);
    $otherAdmin = User::factory()->create(['name' => 'Alice Admin']);
    $member = User::factory()->create(['name' => 'Mia Member']);

    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($admin->id, ['role' => WorkspaceRole::Admin->value, 'joined_at' => now()]);
    $workspace->members()->attach($otherAdmin->id, ['role' => WorkspaceRole::Admin->value, 'joined_at' => now()]);
    $workspace->members()->attach($member->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);

    Livewire::actingAs($owner)
        ->test(WorkspaceMembersTable::class, ['workspace' => $workspace])
        ->assertSee('Olivia Owner')
        ->assertSee('Mia Member')
        ->set('search', 'Mia')
        ->assertSee('Mia Member')
        ->assertDontSee('Olivia Owner')
        ->set('search', '')
        ->set('roleFilter', WorkspaceRole::Admin->value)
        ->assertSee('Adam Admin')
        ->assertDontSee('Mia Member')
        ->set('roleFilter', '')
        ->call('updateRole', $member->id, WorkspaceRole::ProjectManager->value)
        ->assertDispatched('toast');

    expect($member->fresh()->workspaceRole($workspace))->toBe(WorkspaceRole::ProjectManager);

    // Admin cannot promote a user to Admin or remove another Admin
    $this->actingAs($admin)
        ->patch(route('workspaces.members.update', [$workspace, $member]), [
            'role' => WorkspaceRole::Admin->value,
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->delete(route('workspaces.members.destroy', [$workspace, $otherAdmin]))
        ->assertForbidden();

    // Admin CAN demote ProjectManager back to Member and remove Member
    $this->actingAs($admin)
        ->patch(route('workspaces.members.update', [$workspace, $member]), [
            'role' => WorkspaceRole::Member->value,
        ])
        ->assertRedirect(route('workspaces.members.index', $workspace));

    expect($member->fresh()->workspaceRole($workspace))->toBe(WorkspaceRole::Member);

    $this->actingAs($admin)
        ->delete(route('workspaces.members.destroy', [$workspace, $member]))
        ->assertRedirect(route('workspaces.members.index', $workspace));

    expect($workspace->fresh()->hasMember($member))->toBeFalse();
});

test('owner can transfer ownership and non-owner member can leave workspace', function (): void {
    $owner = User::factory()->create();
    $successor = User::factory()->create();
    $outsider = User::factory()->create();

    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($successor->id, ['role' => WorkspaceRole::Admin->value, 'joined_at' => now()]);

    // Cannot transfer to a non-member
    $this->actingAs($owner)
        ->post(route('workspaces.transfer-ownership', $workspace), ['new_owner_id' => $outsider->id])
        ->assertSessionHasErrors('new_owner_id');

    // Owner cannot leave without transferring ownership first
    $this->actingAs($owner)
        ->post(route('workspaces.leave', $workspace))
        ->assertSessionHasErrors('workspace');

    // Transfer ownership to successor
    $this->actingAs($owner)
        ->post(route('workspaces.transfer-ownership', $workspace), ['new_owner_id' => $successor->id])
        ->assertRedirect(route('workspaces.show', $workspace));

    $workspace->refresh();
    expect((int) $workspace->owner_id)->toBe($successor->id)
        ->and($successor->workspaceRole($workspace))->toBe(WorkspaceRole::Owner)
        ->and($owner->workspaceRole($workspace))->toBe(WorkspaceRole::Admin);

    // Former owner (now Admin) can voluntarily leave
    $this->actingAs($owner)
        ->post(route('workspaces.leave', $workspace))
        ->assertRedirect(route('workspaces.index'));

    expect($workspace->fresh()->hasMember($owner))->toBeFalse();
});
