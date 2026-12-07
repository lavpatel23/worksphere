<?php

use App\Enums\MilestoneStatus;
use App\Enums\ProjectProgressMethod;
use App\Enums\WorkspaceRole;
use App\Livewire\Project\ProjectMilestonesPanel;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Livewire\Livewire;

test('milestones prevent date conflicts with project schedule unless override is enabled', function (): void {
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);

    $project = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'created_by' => $owner->id,
        'start_date' => '2026-12-10',
        'end_date' => '2026-12-20',
    ]);

    // Due date exceeding project end_date fails without override
    $this->actingAs($owner)
        ->post(route('workspaces.projects.milestones.store', [$workspace, $project]), [
            'title' => 'Late Milestone',
            'status' => MilestoneStatus::Pending->value,
            'start_date' => '2026-12-12',
            'due_date' => '2026-12-28',
        ])
        ->assertSessionHasErrors('due_date');

    // Start date before project start_date fails without override
    $this->actingAs($owner)
        ->post(route('workspaces.projects.milestones.store', [$workspace, $project]), [
            'title' => 'Early Milestone',
            'status' => MilestoneStatus::Pending->value,
            'start_date' => '2026-12-01',
            'due_date' => '2026-12-15',
        ])
        ->assertSessionHasErrors('start_date');

    // Succeeds when allow_date_override is explicitly enabled
    $this->actingAs($owner)
        ->post(route('workspaces.projects.milestones.store', [$workspace, $project]), [
            'title' => 'Override Milestone',
            'status' => MilestoneStatus::Pending->value,
            'start_date' => '2026-12-01',
            'due_date' => '2026-12-28',
            'allow_date_override' => '1',
        ])
        ->assertRedirect(route('workspaces.projects.show', [$workspace, $project]));

    expect($project->milestones()->where('title', 'Override Milestone')->exists())->toBeTrue();
});

test('milestones update project progress dynamically via livewire panel and enforce project scoping', function (): void {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($member->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);

    $projectA = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'created_by' => $owner->id,
        'progress_method' => ProjectProgressMethod::Milestones,
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
    ]);
    $projectB = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'created_by' => $owner->id,
    ]);

    Livewire::actingAs($owner)
        ->test(ProjectMilestonesPanel::class, ['project' => $projectA])
        ->set('title', 'Phase 1 Design')
        ->set('status', MilestoneStatus::Pending->value)
        ->set('start_date', '2026-12-05')
        ->set('due_date', '2026-12-10')
        ->call('createMilestone')
        ->assertDispatched('toast')
        ->set('title', 'Phase 2 Launch')
        ->set('status', MilestoneStatus::Pending->value)
        ->set('start_date', '2026-12-11')
        ->set('due_date', '2026-12-20')
        ->call('createMilestone');

    $firstMilestone = $projectA->milestones()->where('title', 'Phase 1 Design')->firstOrFail();

    expect($projectA->fresh()->progress)->toBe(0);

    Livewire::actingAs($owner)
        ->test(ProjectMilestonesPanel::class, ['project' => $projectA])
        ->call('toggleCompletion', $firstMilestone->id)
        ->assertDispatched('toast');

    expect($firstMilestone->fresh()->isCompleted())->toBeTrue()
        ->and($projectA->fresh()->progress)->toBe(50);

    // Regular member cannot toggle or delete milestones
    $this->actingAs($member)
        ->post(route('workspaces.projects.milestones.toggle', [$workspace, $projectA, $firstMilestone]))
        ->assertForbidden();

    // Cross-project milestone scoping returns 404
    $this->actingAs($owner)
        ->post(route('workspaces.projects.milestones.toggle', [$workspace, $projectB, $firstMilestone]))
        ->assertNotFound();
});
