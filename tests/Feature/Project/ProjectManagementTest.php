<?php

use App\Enums\ProjectPriority;
use App\Enums\ProjectProgressMethod;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Enums\WorkspaceRole;
use App\Livewire\Project\ProjectDirectory;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\ProjectAssignedNotification;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

test('owner, admin, and project manager can create projects while member is forbidden', function (): void {
    Notification::fake();

    $owner = User::factory()->create();
    $pm = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();

    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($pm->id, ['role' => WorkspaceRole::ProjectManager->value, 'joined_at' => now()]);
    $workspace->members()->attach($member->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);

    // Member cannot create projects
    $this->actingAs($member)
        ->post(route('workspaces.projects.store', $workspace), [
            'name' => 'Unauthorized Project',
            'status' => ProjectStatus::Planning->value,
            'priority' => ProjectPriority::Medium->value,
            'visibility' => ProjectVisibility::Workspace->value,
            'progress_method' => ProjectProgressMethod::Milestones->value,
        ])
        ->assertForbidden();

    // Cannot assign a user outside the workspace as Project Manager
    $this->actingAs($owner)
        ->post(route('workspaces.projects.store', $workspace), [
            'name' => 'Invalid Manager Project',
            'project_manager_id' => $outsider->id,
            'status' => ProjectStatus::Planning->value,
            'priority' => ProjectPriority::Medium->value,
            'visibility' => ProjectVisibility::Workspace->value,
            'progress_method' => ProjectProgressMethod::Milestones->value,
        ])
        ->assertSessionHasErrors('project_manager_id');

    // Owner creates project and assigns PM
    $response = $this->actingAs($owner)->post(route('workspaces.projects.store', $workspace), [
        'name' => 'Customer Portal v2',
        'code' => 'port',
        'description' => 'Next-generation customer portal',
        'project_manager_id' => $pm->id,
        'status' => ProjectStatus::InProgress->value,
        'priority' => ProjectPriority::High->value,
        'visibility' => ProjectVisibility::Workspace->value,
        'progress_method' => ProjectProgressMethod::Milestones->value,
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
    ]);

    $project = Project::query()->forWorkspace($workspace)->where('slug', 'customer-portal-v2')->first();
    expect($project)->not->toBeNull()
        ->and($project->code)->toBe('PORT')
        ->and((int) $project->project_manager_id)->toBe($pm->id)
        ->and($project->hasMember($pm))->toBeTrue();

    $response->assertRedirect(route('workspaces.projects.show', [$workspace, $project]));
    Notification::assertSentTo($pm, ProjectAssignedNotification::class);

    // PM can also create their own project (auto-assigned as manager)
    $this->actingAs($pm)->post(route('workspaces.projects.store', $workspace), [
        'name' => 'API Gateway',
        'status' => ProjectStatus::Planning->value,
        'priority' => ProjectPriority::Critical->value,
        'visibility' => ProjectVisibility::Workspace->value,
        'progress_method' => ProjectProgressMethod::Manual->value,
        'manual_progress' => 25,
    ])->assertRedirect();

    $pmProject = Project::query()->forWorkspace($workspace)->where('slug', 'api-gateway')->first();
    expect($pmProject)->not->toBeNull()
        ->and((int) $pmProject->project_manager_id)->toBe($pm->id)
        ->and($pmProject->progress)->toBe(25);
});

test('projects enforce private visibility, member assignment, and cross-tenant isolation', function (): void {
    Notification::fake();

    $owner = User::factory()->create();
    $member = User::factory()->create();
    $otherTenantUser = User::factory()->create();

    $workspaceA = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspaceA->members()->attach($member->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);

    $workspaceB = Workspace::factory()->create(['owner_id' => $otherTenantUser->id]);
    $projectInB = Project::factory()->create([
        'workspace_id' => $workspaceB->id,
        'created_by' => $otherTenantUser->id,
        'name' => 'Secret Workspace B Project',
    ]);

    $privateProject = Project::factory()->private()->create([
        'workspace_id' => $workspaceA->id,
        'created_by' => $owner->id,
        'name' => 'Confidential Roadmap',
    ]);

    // Unassigned member cannot view private project
    $this->actingAs($member)
        ->get(route('workspaces.projects.show', [$workspaceA, $privateProject]))
        ->assertForbidden();

    Livewire::actingAs($member)
        ->test(ProjectDirectory::class, ['workspace' => $workspaceA])
        ->assertDontSee('Confidential Roadmap');

    // Owner adds member to private project
    $this->actingAs($owner)
        ->post(route('workspaces.projects.members.store', [$workspaceA, $privateProject]), [
            'user_id' => $member->id,
        ])
        ->assertRedirect(route('workspaces.projects.show', [$workspaceA, $privateProject]));

    Notification::assertSentTo($member, ProjectAssignedNotification::class);

    // Member can now view private project
    $this->actingAs($member)
        ->get(route('workspaces.projects.show', [$workspaceA, $privateProject]))
        ->assertOk()
        ->assertSee('Confidential Roadmap');

    // Cross-tenant route binding returns 404 when accessing Workspace B's project under Workspace A
    $this->actingAs($owner)
        ->get(route('workspaces.projects.show', [$workspaceA, $projectInB]))
        ->assertNotFound();

    // Owner can remove member
    $this->actingAs($owner)
        ->delete(route('workspaces.projects.members.destroy', [$workspaceA, $privateProject, $member]))
        ->assertRedirect(route('workspaces.projects.show', [$workspaceA, $privateProject]));

    expect($privateProject->fresh()->hasMember($member))->toBeFalse();
});

test('projects can be updated, archived, restored, filtered, and deleted', function (): void {
    $owner = User::factory()->create();
    $pm = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($pm->id, ['role' => WorkspaceRole::ProjectManager->value, 'joined_at' => now()]);

    $project = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'created_by' => $owner->id,
        'project_manager_id' => $pm->id,
        'name' => 'Mobile App',
        'status' => ProjectStatus::Planning,
        'priority' => ProjectPriority::Low,
    ]);

    $this->actingAs($pm)
        ->patch(route('workspaces.projects.update', [$workspace, $project]), [
            'name' => 'Mobile App v2',
            'project_manager_id' => $pm->id,
            'status' => ProjectStatus::InProgress->value,
            'priority' => ProjectPriority::Critical->value,
            'visibility' => ProjectVisibility::Workspace->value,
            'progress_method' => ProjectProgressMethod::Manual->value,
            'manual_progress' => 60,
        ])
        ->assertRedirect(route('workspaces.projects.show', [$workspace, $project]));

    expect($project->fresh()->name)->toBe('Mobile App v2')
        ->and($project->fresh()->priority)->toBe(ProjectPriority::Critical)
        ->and($project->fresh()->progress)->toBe(60);

    // Archive & restore
    $this->actingAs($pm)
        ->post(route('workspaces.projects.archive', [$workspace, $project]))
        ->assertRedirect();

    expect($project->fresh()->isArchived())->toBeTrue();

    Livewire::actingAs($owner)
        ->test(ProjectDirectory::class, ['workspace' => $workspace])
        ->assertDontSee('Mobile App v2')
        ->set('archiveFilter', 'archived')
        ->assertSee('Mobile App v2');

    $this->actingAs($pm)
        ->post(route('workspaces.projects.restore', [$workspace, $project]))
        ->assertRedirect();

    expect($project->fresh()->isArchived())->toBeFalse();

    // PM cannot permanently delete project, Owner can
    $this->actingAs($pm)
        ->delete(route('workspaces.projects.destroy', [$workspace, $project]))
        ->assertForbidden();

    $this->actingAs($owner)
        ->delete(route('workspaces.projects.destroy', [$workspace, $project]))
        ->assertRedirect(route('workspaces.projects.index', $workspace));

    expect(Project::query()->find($project->id))->toBeNull();
});
