<?php

use App\Enums\MilestoneStatus;
use App\Enums\ProjectProgressMethod;
use App\Enums\ProjectStatus;
use App\Models\Milestone;
use App\Models\Project;

test('project progress accessor computes manual and milestone-based progress accurately', function (): void {
    $manualProject = new Project([
        'progress_method' => ProjectProgressMethod::Manual,
        'manual_progress' => 78,
        'status' => ProjectStatus::InProgress,
    ]);

    expect($manualProject->progress)->toBe(78);

    $milestoneProject = new Project([
        'progress_method' => ProjectProgressMethod::Milestones,
        'status' => ProjectStatus::InProgress,
    ]);
    $milestoneProject->setRelation('milestones', collect([
        new Milestone(['status' => MilestoneStatus::Completed]),
        new Milestone(['status' => MilestoneStatus::Completed]),
        new Milestone(['status' => MilestoneStatus::Pending]),
    ]));

    expect($milestoneProject->progress)->toBe(67);
});
