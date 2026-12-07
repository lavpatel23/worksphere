<?php

namespace App\Services\Project;

use App\Enums\ProjectPriority;
use App\Enums\ProjectProgressMethod;
use App\Enums\ProjectStatus;
use App\Enums\WorkspaceRole;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\ProjectAssignedNotification;
use App\Services\Billing\SubscriptionFeatureService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProjectService
{
    public function __construct(
        private readonly SubscriptionFeatureService $featureService,
    ) {}

    /**
     * Create a new project scoped to the workspace and assign initial members.
     *
     * @param  array{
     *     name: string,
     *     code?: ?string,
     *     description?: ?string,
     *     project_manager_id?: ?int,
     *     status?: string,
     *     priority?: string,
     *     visibility?: string,
     *     progress_method?: string,
     *     manual_progress?: int,
     *     start_date?: ?string,
     *     end_date?: ?string
     * }  $data
     */
    public function createProject(Workspace $workspace, User $actor, array $data): Project
    {
        Gate::forUser($actor)->authorize('create', [Project::class, $workspace]);
        $this->featureService->ensureCanCreateProject($workspace);

        $managerId = $data['project_manager_id'] ?? null;

        if ($managerId !== null && (int) $managerId !== (int) $actor->id) {
            Gate::forUser($actor)->authorize('assignManager', [Project::class, $workspace]);
        }

        if ($managerId === null && $actor->workspaceRole($workspace) === WorkspaceRole::ProjectManager) {
            $managerId = $actor->id;
        }

        $manager = $this->resolveValidatedManager($workspace, $managerId);

        $project = DB::transaction(function () use ($workspace, $actor, $data, $manager): Project {
            $defaultVisibility = $workspace->effectiveSettings()['default_project_visibility'];

            $project = new Project([
                'name' => $data['name'],
                'code' => isset($data['code']) ? Str::upper(trim((string) $data['code'])) : null,
                'slug' => $this->generateUniqueSlug($workspace, $data['name']),
                'description' => $data['description'] ?? null,
                'project_manager_id' => $manager?->id,
                'status' => $data['status'] ?? ProjectStatus::Planning->value,
                'priority' => $data['priority'] ?? ProjectPriority::Medium->value,
                'visibility' => $data['visibility'] ?? $defaultVisibility,
                'progress_method' => $data['progress_method'] ?? ProjectProgressMethod::Milestones->value,
                'manual_progress' => (int) ($data['manual_progress'] ?? 0),
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
            ]);

            $project->forceFill([
                'uuid' => (string) Str::uuid(),
                'workspace_id' => $workspace->id,
                'created_by' => $actor->id,
            ])->save();

            $project->members()->syncWithoutDetaching([
                $actor->id => [
                    'workspace_id' => $workspace->id,
                    'role' => 'member',
                    'added_by' => $actor->id,
                ],
            ]);

            if ($manager !== null) {
                $project->members()->syncWithoutDetaching([
                    $manager->id => [
                        'workspace_id' => $workspace->id,
                        'role' => 'manager',
                        'added_by' => $actor->id,
                    ],
                ]);
            }

            return $project->load(['workspace', 'projectManager']);
        });

        if ($manager !== null && (int) $manager->id !== (int) $actor->id) {
            $manager->notify(new ProjectAssignedNotification($project, $actor, 'manager'));
        }

        return $project;
    }

    /**
     * Update an existing project's attributes and optional manager assignment.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProject(Project $project, User $actor, array $data): Project
    {
        Gate::forUser($actor)->authorize('update', $project);

        $workspace = $project->workspace;
        $incomingManagerId = array_key_exists('project_manager_id', $data)
            ? ($data['project_manager_id'] !== null && $data['project_manager_id'] !== '' ? (int) $data['project_manager_id'] : null)
            : $project->project_manager_id;

        $managerChanged = $incomingManagerId !== $project->project_manager_id;

        if ($managerChanged) {
            Gate::forUser($actor)->authorize('assignManager', [Project::class, $workspace]);
        }

        $manager = $managerChanged
            ? $this->resolveValidatedManager($workspace, $incomingManagerId)
            : $project->projectManager;

        $updated = DB::transaction(function () use ($project, $actor, $data, $manager, $workspace): Project {
            $project->fill([
                'name' => $data['name'],
                'code' => isset($data['code']) && $data['code'] !== '' ? Str::upper(trim((string) $data['code'])) : null,
                'description' => $data['description'] ?? null,
                'project_manager_id' => $manager?->id,
                'status' => $data['status'] ?? $project->status->value,
                'priority' => $data['priority'] ?? $project->priority->value,
                'visibility' => $data['visibility'] ?? $project->visibility->value,
                'progress_method' => $data['progress_method'] ?? $project->progress_method->value,
                'manual_progress' => (int) ($data['manual_progress'] ?? $project->manual_progress),
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
            ])->save();

            if ($manager !== null) {
                $project->members()->syncWithoutDetaching([
                    $manager->id => [
                        'workspace_id' => $workspace->id,
                        'role' => 'manager',
                        'added_by' => $actor->id,
                    ],
                ]);
            }

            return $project->refresh()->load(['workspace', 'projectManager']);
        });

        if ($managerChanged && $manager !== null && (int) $manager->id !== (int) $actor->id) {
            $manager->notify(new ProjectAssignedNotification($updated, $actor, 'manager'));
        }

        return $updated;
    }

    public function archiveProject(Project $project): Project
    {
        $project->forceFill(['archived_at' => now()])->save();

        return $project->refresh();
    }

    public function restoreProject(Project $project): Project
    {
        $project->forceFill(['archived_at' => null])->save();

        return $project->refresh();
    }

    public function deleteProject(Project $project): void
    {
        $project->delete();
    }

    /**
     * Add a workspace member to the project while enforcing strict workspace membership.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function addMember(Project $project, User $actor, User $member): void
    {
        if (! $project->workspace->hasMember($member)) {
            throw new AuthorizationException(__('Cannot add a user who does not belong to this workspace.'));
        }

        if ($project->hasMember($member)) {
            throw ValidationException::withMessages([
                'user_id' => __(':name is already a member of this project.', ['name' => $member->name]),
            ]);
        }

        $project->members()->attach($member->id, [
            'workspace_id' => $project->workspace_id,
            'role' => 'member',
            'added_by' => $actor->id,
        ]);

        if ((int) $member->id !== (int) $actor->id) {
            $project->loadMissing('workspace');
            $member->notify(new ProjectAssignedNotification($project, $actor, 'member'));
        }
    }

    /**
     * Remove a member from the project.
     */
    public function removeMember(Project $project, User $member): void
    {
        if ((int) $project->project_manager_id === (int) $member->id) {
            throw ValidationException::withMessages([
                'member' => __('Reassign the Project Manager before removing this user from the project.'),
            ]);
        }

        $project->members()->detach($member->id);
    }

    private function resolveValidatedManager(Workspace $workspace, ?int $managerId): ?User
    {
        if ($managerId === null) {
            return null;
        }

        $manager = User::query()->find($managerId);

        if ($manager === null || ! $workspace->hasMember($manager)) {
            throw ValidationException::withMessages([
                'project_manager_id' => __('The selected Project Manager must belong to this workspace.'),
            ]);
        }

        return $manager;
    }

    private function generateUniqueSlug(Workspace $workspace, string $name): string
    {
        $base = Str::slug($name) ?: 'project';
        $slug = $base;
        $counter = 1;

        while (Project::withTrashed()->where('workspace_id', $workspace->id)->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
