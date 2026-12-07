<?php

namespace Database\Factories;

use App\Enums\WorkspaceRole;
use App\Enums\WorkspaceStatus;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Workspace>
 */
class WorkspaceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'uuid' => (string) Str::uuid(),
            'owner_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'description' => fake()->sentence(),
            'status' => WorkspaceStatus::Active,
            'settings' => [
                'timezone' => 'UTC',
                'date_format' => 'M j, Y',
                'allow_pm_invitations' => false,
                'default_project_visibility' => 'workspace',
            ],
        ];
    }

    /**
     * Automatically attach the workspace owner to the pivot table after creation.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Workspace $workspace): void {
            if (! $workspace->members()->where('users.id', $workspace->owner_id)->exists()) {
                $workspace->members()->attach($workspace->owner_id, [
                    'role' => WorkspaceRole::Owner->value,
                    'joined_at' => now(),
                ]);
            }
        });
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => WorkspaceStatus::Suspended,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => WorkspaceStatus::Archived,
        ]);
    }
}
