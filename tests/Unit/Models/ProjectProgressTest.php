<?php

use App\Enums\MilestoneStatus;
use App\Enums\ProjectProgressMethod;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('calculates project progress for manual, milestones, and tasks methods', function (): void {
    $manualProject = new Project([
        'progress_method' => ProjectProgressMethod::Manual,
        'manual_progress' => 135,
        'status' => ProjectStatus::InProgress,
    ]);
    expect($manualProject->calculateProgress())->toBe(100);

    $manualZero = new Project([
        'progress_method' => ProjectProgressMethod::Manual,
        'manual_progress' => 42,
        'status' => ProjectStatus::InProgress,
    ]);
    expect($manualZero->calculateProgress())->toBe(42);

    $milestoneProject = new Project([
        'progress_method' => ProjectProgressMethod::Milestones,
        'status' => ProjectStatus::InProgress,
    ]);
    $milestoneProject->setRelation('milestones', collect([
        new Milestone(['status' => MilestoneStatus::Completed]),
        new Milestone(['status' => MilestoneStatus::Pending]),
        new Milestone(['status' => MilestoneStatus::Completed]),
        new Milestone(['status' => MilestoneStatus::InProgress]),
    ]));
    expect($milestoneProject->calculateProgress())->toBe(50);

    $taskProject = new Project([
        'progress_method' => ProjectProgressMethod::Tasks,
        'status' => ProjectStatus::InProgress,
    ]);
    $taskProject->setRelation('tasks', collect([
        new Task(['status' => TaskStatus::Completed]),
        new Task(['status' => TaskStatus::Completed]),
        new Task(['status' => TaskStatus::Todo]),
    ]));
    expect($taskProject->calculateProgress())->toBe(67);
});

it('uses pre-aggregated withProgressCounts without triggering extra lazy queries', function (): void {
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);

    $project = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'created_by' => $owner->id,
        'progress_method' => ProjectProgressMethod::Tasks,
    ]);

    Task::factory()->completed()->count(3)->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $owner->id,
    ]);

    Task::factory()->count(1)->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $owner->id,
        'status' => TaskStatus::Todo,
    ]);

    $loadedProject = Project::query()
        ->forWorkspace($workspace)
        ->withProgressCounts()
        ->findOrFail($project->id);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $progress = $loadedProject->progress;

    $queriesExecuted = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($progress)->toBe(75)
        ->and($queriesExecuted)->toBe(0);
});

it('identifies overdue tasks and task references accurately', function (): void {
    $project = new Project(['code' => 'WSP']);

    $overdueTask = (new Task([
        'status' => TaskStatus::InProgress,
        'due_date' => now()->subDay()->toDateString(),
    ]))->forceFill(['task_number' => 14]);
    $overdueTask->setRelation('project', $project);

    $completedPastDueTask = (new Task([
        'status' => TaskStatus::Completed,
        'due_date' => now()->subDay()->toDateString(),
    ]))->forceFill(['task_number' => 15]);

    expect($overdueTask->isOverdue())->toBeTrue()
        ->and($overdueTask->reference())->toBe('WSP-14')
        ->and($completedPastDueTask->isOverdue())->toBeFalse()
        ->and($completedPastDueTask->reference())->toBe('#15');
});
