<?php

use App\Enums\ProjectProgressMethod;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;
use App\Livewire\Task\KanbanBoard;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\TaskAssignedNotification;
use App\Services\Task\TaskService;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

test('project manager creates tasks with assignees, labels, and milestone and notifies assignees', function (): void {
    Notification::fake();

    $owner = User::factory()->create();
    $pm = User::factory()->create();
    $assignee = User::factory()->create();
    $outsider = User::factory()->create();

    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($pm->id, ['role' => WorkspaceRole::ProjectManager->value, 'joined_at' => now()]);
    $workspace->members()->attach($assignee->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);

    $project = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'created_by' => $owner->id,
        'project_manager_id' => $pm->id,
        'code' => 'CORE',
        'progress_method' => ProjectProgressMethod::Tasks,
    ]);
    $milestone = Milestone::factory()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $owner->id,
    ]);
    $label = app(TaskService::class)->createLabel($workspace, 'Backend', 'indigo');

    // Member cannot create a task
    $this->actingAs($assignee)
        ->post(route('workspaces.projects.tasks.store', [$workspace, $project]), [
            'title' => 'Unauthorized Task',
            'status' => TaskStatus::Todo->value,
            'priority' => TaskPriority::Medium->value,
        ])
        ->assertForbidden();

    // Cannot assign outsider from another workspace
    $this->actingAs($pm)
        ->post(route('workspaces.projects.tasks.store', [$workspace, $project]), [
            'title' => 'Bad Assignee',
            'status' => TaskStatus::Todo->value,
            'priority' => TaskPriority::Medium->value,
            'assignee_ids' => [$outsider->id],
        ])
        ->assertSessionHasErrors('assignee_ids');

    $response = $this->actingAs($pm)->post(route('workspaces.projects.tasks.store', [$workspace, $project]), [
        'title' => 'Build Kanban persistence',
        'description' => 'Persist drag-and-drop moves safely.',
        'status' => TaskStatus::InProgress->value,
        'priority' => TaskPriority::High->value,
        'milestone_id' => $milestone->id,
        'assignee_ids' => [$assignee->id],
        'label_ids' => [$label->id],
    ]);

    $task = Task::query()->with(['project', 'labels'])->where('project_id', $project->id)->first();
    expect($task)->not->toBeNull()
        ->and($task->task_number)->toBe(1)
        ->and($task->reference())->toBe('CORE-1')
        ->and($task->isAssignedTo($assignee))->toBeTrue()
        ->and($task->labels->pluck('id')->all())->toBe([$label->id]);

    $response->assertRedirect(route('workspaces.projects.tasks.show', [$workspace, $project, $task]));
    Notification::assertSentTo($assignee, TaskAssignedNotification::class);
});

test('kanban board supports moving tasks, enforces dependencies, and restricts unassigned members', function (): void {
    $owner = User::factory()->create();
    $assignedMember = User::factory()->create();
    $otherMember = User::factory()->create();

    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($assignedMember->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);
    $workspace->members()->attach($otherMember->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);

    $project = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'created_by' => $owner->id,
        'progress_method' => ProjectProgressMethod::Tasks,
    ]);

    $blocker = Task::factory()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $owner->id,
        'task_number' => 1,
        'status' => TaskStatus::InProgress,
        'title' => 'Database Schema',
    ]);

    $dependent = Task::factory()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $owner->id,
        'task_number' => 2,
        'status' => TaskStatus::Todo,
        'title' => 'Seed Data',
    ]);
    $dependent->dependencies()->attach($blocker->id, ['workspace_id' => $workspace->id]);
    $dependent->assignees()->attach($assignedMember->id, ['workspace_id' => $workspace->id, 'assigned_by' => $owner->id]);

    // Unassigned member cannot update task status
    $this->actingAs($otherMember)
        ->patch(route('workspaces.projects.tasks.status', [$workspace, $project, $dependent]), [
            'status' => TaskStatus::InProgress->value,
        ])
        ->assertForbidden();

    // Assigned member CAN move task to In Progress via KanbanBoard
    Livewire::actingAs($assignedMember)
        ->test(KanbanBoard::class, ['project' => $project])
        ->call('moveTask', $dependent->id, TaskStatus::InProgress->value, 1)
        ->assertDispatched('toast', type: 'success');

    expect($dependent->fresh()->status)->toBe(TaskStatus::InProgress);

    // Moving dependent task to Completed while blocker is open is blocked
    Livewire::actingAs($assignedMember)
        ->test(KanbanBoard::class, ['project' => $project])
        ->call('moveTask', $dependent->id, TaskStatus::Completed->value, 1)
        ->assertDispatched('toast', type: 'error');

    expect($dependent->fresh()->status)->toBe(TaskStatus::InProgress);

    // Complete blocker first, then dependent completes and project progress reaches 100%
    Livewire::actingAs($owner)
        ->test(KanbanBoard::class, ['project' => $project])
        ->call('moveTask', $blocker->id, TaskStatus::Completed->value, 1);

    expect($project->fresh()->progress)->toBe(50);

    Livewire::actingAs($assignedMember)
        ->test(KanbanBoard::class, ['project' => $project])
        ->call('moveTask', $dependent->id, TaskStatus::Completed->value, 1);

    expect($dependent->fresh()->status)->toBe(TaskStatus::Completed)
        ->and($project->fresh()->progress)->toBe(100);
});

test('tasks cannot be accessed across projects or workspaces', function (): void {
    $owner = User::factory()->create();
    $otherOwner = User::factory()->create();

    $workspaceA = Workspace::factory()->create(['owner_id' => $owner->id]);
    $projectA1 = Project::factory()->create(['workspace_id' => $workspaceA->id, 'created_by' => $owner->id]);
    $projectA2 = Project::factory()->create(['workspace_id' => $workspaceA->id, 'created_by' => $owner->id]);

    $workspaceB = Workspace::factory()->create(['owner_id' => $otherOwner->id]);
    $projectB = Project::factory()->create(['workspace_id' => $workspaceB->id, 'created_by' => $otherOwner->id]);

    $taskInA1 = Task::factory()->create([
        'workspace_id' => $workspaceA->id,
        'project_id' => $projectA1->id,
        'created_by' => $owner->id,
        'task_number' => 1,
    ]);

    $taskInB = Task::factory()->create([
        'workspace_id' => $workspaceB->id,
        'project_id' => $projectB->id,
        'created_by' => $otherOwner->id,
        'task_number' => 1,
    ]);

    // Accessing Project A1's task under Project A2 returns 404
    $this->actingAs($owner)
        ->get(route('workspaces.projects.tasks.show', [$workspaceA, $projectA2, $taskInA1]))
        ->assertNotFound();

    // Accessing Workspace B's task under Workspace A returns 404/403
    $this->actingAs($owner)
        ->get(route('workspaces.projects.tasks.show', [$workspaceA, $projectA1, $taskInB]))
        ->assertNotFound();

    $this->actingAs($owner)
        ->get(route('workspaces.projects.tasks.show', [$workspaceB, $projectB, $taskInB]))
        ->assertForbidden();
});
