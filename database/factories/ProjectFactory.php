<?php

namespace Database\Factories;

use App\Enums\ProjectPriority;
use App\Enums\ProjectProgressMethod;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->catchPhrase();

        return [
            'uuid' => (string) Str::uuid(),
            'workspace_id' => Workspace::factory(),
            'created_by' => User::factory(),
            'project_manager_id' => null,
            'name' => $name,
            'code' => Str::upper(Str::random(4)),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => fake()->paragraph(),
            'status' => ProjectStatus::Planning,
            'priority' => ProjectPriority::Medium,
            'visibility' => ProjectVisibility::Workspace,
            'progress_method' => ProjectProgressMethod::Milestones,
            'manual_progress' => 0,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(45)->toDateString(),
            'archived_at' => null,
        ];
    }

    public function private(): static
    {
        return $this->state(fn (array $attributes): array => [
            'visibility' => ProjectVisibility::Private,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'archived_at' => now(),
        ]);
    }
}
