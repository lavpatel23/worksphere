<?php

namespace App\Services\Project;

use App\Enums\MilestoneStatus;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MilestoneService
{
    /**
     * Create a new milestone linked to a project after validating date bounds.
     *
     * @param  array{
     *     title: string,
     *     description?: ?string,
     *     status?: string,
     *     start_date?: ?string,
     *     due_date?: ?string,
     *     allow_date_override?: bool
     * }  $data
     */
    public function createMilestone(Project $project, User $actor, array $data): Milestone
    {
        $allowOverride = (bool) ($data['allow_date_override'] ?? false);

        $this->validateMilestoneDates(
            $project,
            $data['start_date'] ?? null,
            $data['due_date'] ?? null,
            $allowOverride,
        );

        $status = MilestoneStatus::from($data['status'] ?? MilestoneStatus::Pending->value);

        $milestone = new Milestone([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => $status,
            'start_date' => $data['start_date'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'allow_date_override' => $allowOverride,
        ]);

        $milestone->forceFill([
            'uuid' => (string) Str::uuid(),
            'workspace_id' => $project->workspace_id,
            'project_id' => $project->id,
            'created_by' => $actor->id,
            'completed_at' => $status === MilestoneStatus::Completed ? now() : null,
        ])->save();

        return $milestone;
    }

    /**
     * Update an existing milestone while enforcing project date boundaries.
     *
     * @param  array{
     *     title: string,
     *     description?: ?string,
     *     status?: string,
     *     start_date?: ?string,
     *     due_date?: ?string,
     *     allow_date_override?: bool
     * }  $data
     */
    public function updateMilestone(Milestone $milestone, array $data): Milestone
    {
        $milestone->loadMissing('project');
        $allowOverride = (bool) ($data['allow_date_override'] ?? false);

        $this->validateMilestoneDates(
            $milestone->project,
            $data['start_date'] ?? null,
            $data['due_date'] ?? null,
            $allowOverride,
        );

        $status = MilestoneStatus::from($data['status'] ?? $milestone->status->value);

        $milestone->fill([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => $status,
            'start_date' => $data['start_date'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'allow_date_override' => $allowOverride,
        ]);

        $milestone->forceFill([
            'completed_at' => $status === MilestoneStatus::Completed
                ? ($milestone->completed_at ?? now())
                : null,
        ])->save();

        return $milestone->refresh();
    }

    /**
     * Toggle milestone completion status cleanly.
     */
    public function toggleCompletion(Milestone $milestone): Milestone
    {
        $nextStatus = $milestone->isCompleted()
            ? MilestoneStatus::Pending
            : MilestoneStatus::Completed;

        $milestone->forceFill([
            'status' => $nextStatus,
            'completed_at' => $nextStatus === MilestoneStatus::Completed ? now() : null,
        ])->save();

        return $milestone->refresh();
    }

    public function deleteMilestone(Milestone $milestone): void
    {
        $milestone->delete();
    }

    /**
     * Ensure milestone dates do not fall outside the parent project's start/end dates unless overridden.
     *
     * @throws ValidationException
     */
    public function validateMilestoneDates(
        Project $project,
        ?string $startDate,
        ?string $dueDate,
        bool $allowOverride,
    ): void {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : null;
        $due = $dueDate ? Carbon::parse($dueDate)->startOfDay() : null;

        if ($start !== null && $due !== null && $due->lt($start)) {
            throw ValidationException::withMessages([
                'due_date' => __('Milestone due date must be on or after its start date.'),
            ]);
        }

        if ($allowOverride) {
            return;
        }

        if ($project->start_date !== null) {
            $projectStart = $project->start_date->copy()->startOfDay();

            if ($start !== null && $start->lt($projectStart)) {
                throw ValidationException::withMessages([
                    'start_date' => __('Milestone start date cannot be earlier than the project start date (:date) unless override is enabled.', [
                        'date' => $projectStart->toDateString(),
                    ]),
                ]);
            }

            if ($due !== null && $due->lt($projectStart)) {
                throw ValidationException::withMessages([
                    'due_date' => __('Milestone due date cannot be earlier than the project start date (:date) unless override is enabled.', [
                        'date' => $projectStart->toDateString(),
                    ]),
                ]);
            }
        }

        if ($project->end_date !== null) {
            $projectEnd = $project->end_date->copy()->startOfDay();

            if ($due !== null && $due->gt($projectEnd)) {
                throw ValidationException::withMessages([
                    'due_date' => __('Milestone due date cannot exceed the project end date (:date) unless override is enabled.', [
                        'date' => $projectEnd->toDateString(),
                    ]),
                ]);
            }

            if ($start !== null && $start->gt($projectEnd)) {
                throw ValidationException::withMessages([
                    'start_date' => __('Milestone start date cannot exceed the project end date (:date) unless override is enabled.', [
                        'date' => $projectEnd->toDateString(),
                    ]),
                ]);
            }
        }
    }
}
