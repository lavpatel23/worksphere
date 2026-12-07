<?php

namespace Database\Seeders;

use App\Enums\MilestoneStatus;
use App\Enums\ProjectPriority;
use App\Enums\ProjectProgressMethod;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;
use App\Enums\WorkspaceStatus;
use App\Models\Milestone;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskLabel;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(PlanSeeder::class);
        $freePlan = Plan::freePlan();

        $platformAdmin = User::query()->firstOrNew([
            'email' => 'admin@worksphere.test',
        ]);
        $platformAdmin->fill([
            'name' => 'Platform Admin',
            'job_title' => 'SaaS Platform Administrator',
            'timezone' => 'UTC',
            'password' => Hash::make('Password123!'),
        ]);
        $platformAdmin->email_verified_at ??= now();
        $platformAdmin->is_platform_admin = true;
        $platformAdmin->is_active = true;
        $platformAdmin->save();

        $demoMember = User::query()->firstOrNew([
            'email' => 'alex@worksphere.test',
        ]);
        $demoMember->fill([
            'name' => 'Alex Morgan',
            'job_title' => 'Engineering Lead',
            'timezone' => 'America/New_York',
            'password' => Hash::make('Password123!'),
        ]);
        $demoMember->email_verified_at ??= now();
        $demoMember->is_platform_admin = false;
        $demoMember->is_active = true;
        $demoMember->save();

        $acme = Workspace::query()->firstOrNew([
            'slug' => 'acme-engineering',
        ]);

        if (! $acme->exists) {
            $acme->fill([
                'name' => 'Acme Engineering',
                'description' => 'Primary product engineering workspace for Acme Corp.',
                'settings' => [
                    'timezone' => 'America/New_York',
                    'date_format' => 'M j, Y',
                    'allow_pm_invitations' => false,
                    'default_project_visibility' => 'workspace',
                ],
            ]);
            $acme->forceFill([
                'uuid' => (string) Str::uuid(),
                'owner_id' => $demoMember->id,
                'status' => WorkspaceStatus::Active,
                'plan_id' => $freePlan->id,
            ])->save();

            $acme->members()->syncWithoutDetaching([
                $demoMember->id => [
                    'role' => WorkspaceRole::Owner->value,
                    'joined_at' => now(),
                    'invited_by' => $demoMember->id,
                ],
                $platformAdmin->id => [
                    'role' => WorkspaceRole::Member->value,
                    'joined_at' => now(),
                    'invited_by' => $demoMember->id,
                ],
            ]);
        }

        $worksphereCore = Workspace::query()->firstOrNew([
            'slug' => 'worksphere-core',
        ]);

        if (! $worksphereCore->exists) {
            $worksphereCore->fill([
                'name' => 'WorkSphere Core',
                'description' => 'Internal platform operations and roadmap planning workspace.',
                'settings' => [
                    'timezone' => 'UTC',
                    'date_format' => 'Y-m-d',
                    'allow_pm_invitations' => true,
                    'default_project_visibility' => 'workspace',
                ],
            ]);
            $worksphereCore->forceFill([
                'uuid' => (string) Str::uuid(),
                'owner_id' => $platformAdmin->id,
                'status' => WorkspaceStatus::Active,
                'plan_id' => $freePlan->id,
            ])->save();

            $worksphereCore->members()->syncWithoutDetaching([
                $platformAdmin->id => [
                    'role' => WorkspaceRole::Owner->value,
                    'joined_at' => now(),
                    'invited_by' => $platformAdmin->id,
                ],
                $demoMember->id => [
                    'role' => WorkspaceRole::ProjectManager->value,
                    'joined_at' => now(),
                    'invited_by' => $platformAdmin->id,
                ],
            ]);
        }

        if ($demoMember->current_workspace_id === null) {
            $demoMember->forceFill(['current_workspace_id' => $acme->id])->save();
        }

        if ($platformAdmin->current_workspace_id === null) {
            $platformAdmin->forceFill(['current_workspace_id' => $worksphereCore->id])->save();
        }

        $sampleProject = Project::query()->firstOrNew([
            'workspace_id' => $acme->id,
            'slug' => 'worksphere-platform-v1',
        ]);

        if (! $sampleProject->exists) {
            $sampleProject->fill([
                'name' => 'WorkSphere Platform v1',
                'code' => 'WSV1',
                'description' => 'Core multi-tenant SaaS architecture and customer onboarding release.',
                'project_manager_id' => $demoMember->id,
                'status' => ProjectStatus::InProgress,
                'priority' => ProjectPriority::High,
                'visibility' => ProjectVisibility::Workspace,
                'progress_method' => ProjectProgressMethod::Milestones,
                'start_date' => now()->subDays(7)->toDateString(),
                'end_date' => now()->addDays(30)->toDateString(),
            ]);
            $sampleProject->forceFill([
                'uuid' => (string) Str::uuid(),
                'workspace_id' => $acme->id,
                'created_by' => $demoMember->id,
            ])->save();

            $sampleProject->members()->syncWithoutDetaching([
                $demoMember->id => [
                    'workspace_id' => $acme->id,
                    'role' => 'manager',
                    'added_by' => $demoMember->id,
                ],
                $platformAdmin->id => [
                    'workspace_id' => $acme->id,
                    'role' => 'member',
                    'added_by' => $demoMember->id,
                ],
            ]);

            $m1 = new Milestone([
                'title' => 'Tenant Isolation & Auth Foundation',
                'description' => 'Complete workspace boundaries and role policies.',
                'status' => MilestoneStatus::Completed,
                'start_date' => now()->subDays(7)->toDateString(),
                'due_date' => now()->toDateString(),
            ]);
            $m1->forceFill([
                'uuid' => (string) Str::uuid(),
                'workspace_id' => $acme->id,
                'project_id' => $sampleProject->id,
                'created_by' => $demoMember->id,
                'completed_at' => now(),
            ])->save();

            $m2 = new Milestone([
                'title' => 'Kanban Tasks & Collaboration Rollout',
                'description' => 'Launch interactive Kanban board and task discussions.',
                'status' => MilestoneStatus::InProgress,
                'start_date' => now()->addDay()->toDateString(),
                'due_date' => now()->addDays(21)->toDateString(),
            ]);
            $m2->forceFill([
                'uuid' => (string) Str::uuid(),
                'workspace_id' => $acme->id,
                'project_id' => $sampleProject->id,
                'created_by' => $demoMember->id,
            ])->save();

            $backendLabel = TaskLabel::query()->firstOrNew([
                'workspace_id' => $acme->id,
                'name' => 'Backend',
            ]);
            if (! $backendLabel->exists) {
                $backendLabel->fill(['color' => 'indigo'])->forceFill(['workspace_id' => $acme->id])->save();
            }

            $seedTask = new Task([
                'milestone_id' => $m2->id,
                'title' => 'Configure Kanban Drag & Drop Persistence',
                'description' => 'Persist task status moves and record activity audit entries.',
                'status' => TaskStatus::InProgress,
                'priority' => TaskPriority::High,
                'due_date' => now()->addDays(5)->toDateString(),
                'sort_order' => 1,
            ]);
            $seedTask->forceFill([
                'uuid' => (string) Str::uuid(),
                'workspace_id' => $acme->id,
                'project_id' => $sampleProject->id,
                'created_by' => $demoMember->id,
                'task_number' => 1,
            ])->saveQuietly();

            $seedTask->assignees()->syncWithoutDetaching([
                $demoMember->id => ['workspace_id' => $acme->id, 'assigned_by' => $demoMember->id],
            ]);
            $seedTask->labels()->syncWithoutDetaching([$backendLabel->id]);
        }
    }
}
