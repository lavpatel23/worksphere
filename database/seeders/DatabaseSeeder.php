<?php

namespace Database\Seeders;

use App\Enums\WorkspaceRole;
use App\Enums\WorkspaceStatus;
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
    }
}
