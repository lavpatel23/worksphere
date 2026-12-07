<?php

use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;
use App\Livewire\Search\GlobalSearch;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use Livewire\Livewire;

test('workspace reports display accurate aggregations and export pdf while restricting regular members', function (): void {
    $owner = User::factory()->create();
    $pm = User::factory()->create();
    $member = User::factory()->create();

    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($pm->id, ['role' => WorkspaceRole::ProjectManager->value, 'joined_at' => now()]);
    $workspace->members()->attach($member->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);

    $project = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'created_by' => $owner->id,
        'name' => 'Analytics Core',
    ]);

    Task::factory()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $owner->id,
        'task_number' => 1,
        'status' => TaskStatus::InProgress,
        'due_date' => today()->addDays(2)->toDateString(),
        'title' => 'Upcoming Task',
    ]);

    Task::factory()->completed()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $owner->id,
        'task_number' => 2,
        'title' => 'Finished Task',
    ]);

    $this->actingAs($member)
        ->get(route('workspaces.reports.index', $workspace))
        ->assertForbidden();

    $this->actingAs($pm)
        ->get(route('workspaces.reports.index', $workspace))
        ->assertOk()
        ->assertSee('Analytics Core')
        ->assertSee('Upcoming Task');

    $pdfResponse = $this->actingAs($owner)
        ->get(route('workspaces.reports.export', $workspace));

    $pdfResponse->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect(str_starts_with((string) $pdfResponse->getContent(), '%PDF'))->toBeTrue();
});

test('global search isolates results to active workspace and enforces private project visibility', function (): void {
    $owner = User::factory()->create(['name' => 'Alpha Owner']);
    $member = User::factory()->create(['name' => 'Beta Member']);
    $otherOwner = User::factory()->create();

    $workspaceA = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspaceA->members()->attach($member->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);
    $member->forceFill(['current_workspace_id' => $workspaceA->id])->save();

    $workspaceB = Workspace::factory()->create(['owner_id' => $otherOwner->id]);

    $publicProjectA = Project::factory()->create([
        'workspace_id' => $workspaceA->id,
        'created_by' => $owner->id,
        'name' => 'Phoenix Public Launch',
    ]);
    $privateProjectA = Project::factory()->private()->create([
        'workspace_id' => $workspaceA->id,
        'created_by' => $owner->id,
        'name' => 'Phoenix Secret Merger',
    ]);
    $projectInB = Project::factory()->create([
        'workspace_id' => $workspaceB->id,
        'created_by' => $otherOwner->id,
        'name' => 'Phoenix Tenant B',
    ]);

    Task::factory()->create([
        'workspace_id' => $workspaceA->id,
        'project_id' => $publicProjectA->id,
        'created_by' => $owner->id,
        'task_number' => 1,
        'title' => 'Phoenix Public Task',
    ]);
    Task::factory()->create([
        'workspace_id' => $workspaceA->id,
        'project_id' => $privateProjectA->id,
        'created_by' => $owner->id,
        'task_number' => 1,
        'title' => 'Phoenix Secret Task',
    ]);
    Task::factory()->create([
        'workspace_id' => $workspaceB->id,
        'project_id' => $projectInB->id,
        'created_by' => $otherOwner->id,
        'task_number' => 1,
        'title' => 'Phoenix Tenant B Task',
    ]);

    Livewire::actingAs($member)
        ->test(GlobalSearch::class)
        ->set('query', 'Phoenix')
        ->assertSee('Phoenix Public Launch')
        ->assertSee('Phoenix Public Task')
        ->assertDontSee('Phoenix Secret Merger')
        ->assertDontSee('Phoenix Secret Task')
        ->assertDontSee('Phoenix Tenant B')
        ->assertDontSee('Phoenix Tenant B Task');
});
