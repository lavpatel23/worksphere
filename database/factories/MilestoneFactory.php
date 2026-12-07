<?php

namespace Database\Factories;

use App\Enums\MilestoneStatus;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Milestone>
 */
class MilestoneFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'workspace_id' => fn (array $attributes): int => Project::query()->findOrFail($attributes['project_id'])->workspace_id,
            'project_id' => Project::factory(),
            'created_by' => User::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'status' => MilestoneStatus::Pending,
            'start_date' => now()->addDay()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'allow_date_override' => false,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => MilestoneStatus::Completed,
            'completed_at' => now(),
        ]);
    }
}
