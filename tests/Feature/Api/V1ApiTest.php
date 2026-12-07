<?php

use App\Enums\ProjectPriority;
use App\Enums\ProjectProgressMethod;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\TaskCommentMentionNotification;
use Database\Seeders\PlanSeeder;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(PlanSeeder::class);
});

it('registers a user, logs in, inspects current user, and revokes token on logout', function (): void {
    Event::fake([Registered::class]);

    $registerResponse = $this->postJson('/api/v1/auth/register', [
        'name' => 'API Tester',
        'email' => 'apitester@worksphere.test',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
        'timezone' => 'UTC',
        'device_name' => 'pest-suite',
    ]);

    $registerResponse
        ->assertCreated()
        ->assertJsonStructure([
            'message',
            'token',
            'token_type',
            'user' => ['id', 'name', 'email', 'timezone', 'is_active'],
        ]);

    Event::assertDispatched(Registered::class);

    $token = $registerResponse->json('token');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.email', 'apitester@worksphere.test');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/auth/logout')
        ->assertOk();

    // Clear Sanctum guard cache between in-process requests
    app('auth')->forgetGuards();

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();
});

it('blocks invalid logins, throttles brute force attempts, and rejects suspended users', function (): void {
    $activeUser = User::factory()->create(['email' => 'login@worksphere.test']);
    $suspendedUser = User::factory()->create(['email' => 'suspended@worksphere.test']);
    $suspendedUser->forceFill(['is_active' => false])->save();

    // Suspended user receives 403 on login
    $this->postJson('/api/v1/auth/login', [
        'email' => $suspendedUser->email,
        'password' => 'password',
    ])->assertForbidden();

    // Valid login succeeds
    $this->postJson('/api/v1/auth/login', [
        'email' => $activeUser->email,
        'password' => 'password',
        'device_name' => 'cli',
    ])
        ->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', 'login@worksphere.test');

    // Existing token of a newly suspended user is blocked by active middleware
    $token = $activeUser->createToken('active-device')->plainTextToken;
    $activeUser->forceFill(['is_active' => false])->save();

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/auth/me')
        ->assertForbidden();

    // Failed password attempts trigger throttle after 5 failures
    $targetUser = User::factory()->create(['email' => 'throttle@worksphere.test']);
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/login', [
            'email' => $targetUser->email,
            'password' => 'wrong-password',
        ])->assertUnprocessable();
    }

    $this->postJson('/api/v1/auth/login', [
        'email' => $targetUser->email,
        'password' => 'password',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

it('lists, creates, updates, and deletes workspaces while enforcing multi-tenant isolation', function (): void {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $member = User::factory()->create();

    $workspaceA = Workspace::factory()->create(['owner_id' => $owner->id, 'name' => 'Alpha Corp']);
    $workspaceA->members()->attach($member->id, [
        'role' => WorkspaceRole::Member->value,
        'joined_at' => now(),
    ]);
    $workspaceB = Workspace::factory()->create(['owner_id' => $outsider->id, 'name' => 'Beta Corp']);

    Sanctum::actingAs($owner);

    $this->getJson('/api/v1/workspaces')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', $workspaceA->slug);

    $created = $this->postJson('/api/v1/workspaces', [
        'name' => 'Gamma Labs',
        'description' => 'API created workspace',
        'timezone' => 'UTC',
    ]);

    $created
        ->assertCreated()
        ->assertJsonPath('data.name', 'Gamma Labs')
        ->assertJsonPath('data.plan_slug', 'free');

    $this->patchJson('/api/v1/workspaces/'.$workspaceA->slug, [
        'name' => 'Alpha Renamed',
        'description' => 'Updated via API',
        'timezone' => 'UTC',
        'date_format' => 'Y-m-d',
        'allow_pm_invitations' => true,
        'default_project_visibility' => 'workspace',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Alpha Renamed');

    // Cross-tenant access blocked by workspace middleware
    $this->getJson('/api/v1/workspaces/'.$workspaceB->slug)
        ->assertForbidden();

    // Workspace member cannot update or delete workspace
    Sanctum::actingAs($member);
    $this->patchJson('/api/v1/workspaces/'.$workspaceA->slug, [
        'name' => 'Hijack',
        'timezone' => 'UTC',
        'date_format' => 'Y-m-d',
        'default_project_visibility' => 'workspace',
    ])->assertForbidden();

    $this->deleteJson('/api/v1/workspaces/'.$workspaceA->slug)
        ->assertForbidden();

    // Owner can delete workspace
    Sanctum::actingAs($owner);
    $this->deleteJson('/api/v1/workspaces/'.$workspaceA->slug)
        ->assertOk();

    expect(Workspace::query()->find($workspaceA->id))->toBeNull();
});

it('paginates visible projects, enforces visibility rules, and blocks project creation above free plan limit', function (): void {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($member->id, [
        'role' => WorkspaceRole::Member->value,
        'joined_at' => now(),
    ]);

    $publicProject = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'created_by' => $owner->id,
        'name' => 'Public Roadmap',
        'visibility' => ProjectVisibility::Workspace,
    ]);

    $privateProject = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'created_by' => $owner->id,
        'name' => 'Executive Secret',
        'visibility' => ProjectVisibility::Private,
    ]);

    // Member only sees workspace-visible project and receives 403 on private project
    Sanctum::actingAs($member);
    $this->getJson('/api/v1/workspaces/'.$workspace->slug.'/projects?per_page=10')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', $publicProject->slug)
        ->assertJsonStructure(['data', 'links', 'meta']);

    $this->getJson('/api/v1/workspaces/'.$workspace->slug.'/projects/'.$privateProject->slug)
        ->assertForbidden();

    // Owner already has 2 projects (Free plan limit = 2); creating a 3rd returns 403 JSON
    Sanctum::actingAs($owner);
    $this->postJson('/api/v1/workspaces/'.$workspace->slug.'/projects', [
        'name' => 'Over Quota Project',
        'status' => ProjectStatus::Planning->value,
        'priority' => ProjectPriority::Medium->value,
        'visibility' => ProjectVisibility::Workspace->value,
        'progress_method' => ProjectProgressMethod::Tasks->value,
    ])
        ->assertForbidden()
        ->assertJsonStructure(['message']);

    // Delete 1 project, then creating a new project succeeds, and archive/restore works
    $this->deleteJson('/api/v1/workspaces/'.$workspace->slug.'/projects/'.$privateProject->slug)
        ->assertOk();

    $createdProject = $this->postJson('/api/v1/workspaces/'.$workspace->slug.'/projects', [
        'name' => 'API Deliverable',
        'code' => 'APD',
        'status' => ProjectStatus::InProgress->value,
        'priority' => ProjectPriority::High->value,
        'visibility' => ProjectVisibility::Workspace->value,
        'progress_method' => ProjectProgressMethod::Tasks->value,
    ])->assertCreated();

    $createdSlug = $createdProject->json('data.slug');

    $this->postJson('/api/v1/workspaces/'.$workspace->slug.'/projects/'.$createdSlug.'/archive')
        ->assertOk()
        ->assertJsonPath('data.archived_at', fn ($val): bool => $val !== null);

    $this->postJson('/api/v1/workspaces/'.$workspace->slug.'/projects/'.$createdSlug.'/restore')
        ->assertOk()
        ->assertJsonPath('data.archived_at', null);
});

it('manages tasks via api, blocks completion with open dependencies, and prevents cross-workspace binding leaks', function (): void {
    $owner = User::factory()->create();
    $member = User::factory()->create();

    $workspaceA = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspaceA->members()->attach($member->id, [
        'role' => WorkspaceRole::Member->value,
        'joined_at' => now(),
    ]);
    $workspaceB = Workspace::factory()->create(['owner_id' => $owner->id]);

    $projectA = Project::factory()->create([
        'workspace_id' => $workspaceA->id,
        'created_by' => $owner->id,
    ]);
    $projectB = Project::factory()->create([
        'workspace_id' => $workspaceB->id,
        'created_by' => $owner->id,
    ]);

    $blocker = Task::factory()->create([
        'workspace_id' => $workspaceA->id,
        'project_id' => $projectA->id,
        'created_by' => $owner->id,
        'status' => TaskStatus::InProgress,
    ]);

    Sanctum::actingAs($owner);

    $taskResponse = $this->postJson('/api/v1/workspaces/'.$workspaceA->slug.'/projects/'.$projectA->slug.'/tasks', [
        'title' => 'Implement API endpoint',
        'description' => 'Build REST handler',
        'status' => TaskStatus::Todo->value,
        'priority' => TaskPriority::High->value,
        'assignee_ids' => [$member->id],
        'dependency_ids' => [$blocker->id],
    ]);

    $taskResponse
        ->assertCreated()
        ->assertJsonPath('data.title', 'Implement API endpoint');

    $taskUuid = $taskResponse->json('data.uuid');

    // Cross-workspace/project scoping returns 404
    $this->getJson('/api/v1/workspaces/'.$workspaceB->slug.'/projects/'.$projectB->slug.'/tasks/'.$taskUuid)
        ->assertNotFound();

    // Assigned member tries to mark task Completed while blocker is still open -> 422
    Sanctum::actingAs($member);
    $this->patchJson('/api/v1/workspaces/'.$workspaceA->slug.'/projects/'.$projectA->slug.'/tasks/'.$taskUuid.'/status', [
        'status' => TaskStatus::Completed->value,
        'sort_order' => 1,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status']);

    // Complete blocker, then assigned member moves task to Completed cleanly
    $blocker->forceFill(['status' => TaskStatus::Completed, 'completed_at' => now()])->save();

    $this->patchJson('/api/v1/workspaces/'.$workspaceA->slug.'/projects/'.$projectA->slug.'/tasks/'.$taskUuid.'/status', [
        'status' => TaskStatus::Completed->value,
        'sort_order' => 1,
    ])
        ->assertOk()
        ->assertJsonPath('data.status', TaskStatus::Completed->value);
});

it('creates, lists, edits, and deletes task comments with mention notifications and author permissions', function (): void {
    Notification::fake();

    $owner = User::factory()->create();
    $teammate = User::factory()->create(['email' => 'mention@worksphere.test']);
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($teammate->id, [
        'role' => WorkspaceRole::Member->value,
        'joined_at' => now(),
    ]);

    $project = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'created_by' => $owner->id,
    ]);
    $task = Task::factory()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $owner->id,
    ]);

    Sanctum::actingAs($owner);
    $baseUrl = '/api/v1/workspaces/'.$workspace->slug.'/projects/'.$project->slug.'/tasks/'.$task->uuid.'/comments';

    $created = $this->postJson($baseUrl, [
        'body' => 'Please review @mention@worksphere.test',
    ]);

    $created
        ->assertCreated()
        ->assertJsonPath('data.body', 'Please review @mention@worksphere.test');

    Notification::assertSentTo($teammate, TaskCommentMentionNotification::class);

    $commentUuid = $created->json('data.uuid');

    $this->getJson($baseUrl)
        ->assertOk()
        ->assertJsonCount(1, 'data');

    // Another member cannot edit owner's comment
    Sanctum::actingAs($teammate);
    $this->patchJson($baseUrl.'/'.$commentUuid, ['body' => 'Tampered'])
        ->assertForbidden();

    // Owner edits and deletes comment
    Sanctum::actingAs($owner);
    $this->patchJson($baseUrl.'/'.$commentUuid, ['body' => 'Edited body'])
        ->assertOk()
        ->assertJsonPath('data.body', 'Edited body');

    $this->deleteJson($baseUrl.'/'.$commentUuid)
        ->assertOk();

    expect(Comment::query()->where('uuid', $commentUuid)->exists())->toBeFalse();
});

it('lists and marks notifications as read and exposes subscription status for workspace owners', function (): void {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($otherUser->id, [
        'role' => WorkspaceRole::Admin->value,
        'joined_at' => now(),
    ]);

    $notificationOneId = (string) Str::uuid();
    $notificationTwoId = (string) Str::uuid();
    $otherNotificationId = (string) Str::uuid();

    $owner->notifications()->create([
        'id' => $notificationOneId,
        'type' => TaskCommentMentionNotification::class,
        'data' => ['type' => 'task.mention', 'message' => 'Mention 1'],
    ]);
    $owner->notifications()->create([
        'id' => $notificationTwoId,
        'type' => TaskCommentMentionNotification::class,
        'data' => ['type' => 'task.mention', 'message' => 'Mention 2'],
    ]);
    $otherUser->notifications()->create([
        'id' => $otherNotificationId,
        'type' => TaskCommentMentionNotification::class,
        'data' => ['type' => 'task.mention', 'message' => 'Other'],
    ]);

    Sanctum::actingAs($owner);

    $this->getJson('/api/v1/notifications')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.unread_count', 2);

    // IDOR guard: cannot mark another user's notification
    $this->postJson('/api/v1/notifications/'.$otherNotificationId.'/read')
        ->assertNotFound();

    $this->postJson('/api/v1/notifications/'.$notificationOneId.'/read')
        ->assertOk()
        ->assertJsonPath('data.read_at', fn ($val): bool => $val !== null);

    $this->postJson('/api/v1/notifications/read-all')
        ->assertOk();

    $this->getJson('/api/v1/notifications?unread_only=1')
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.unread_count', 0);

    // Subscription status allowed for Owner, forbidden for Admin
    $this->getJson('/api/v1/workspaces/'.$workspace->slug.'/subscription')
        ->assertOk()
        ->assertJsonPath('data.plan.slug', 'free')
        ->assertJsonPath('data.usage.projects_limit', 2)
        ->assertJsonPath('data.usage.members_used', 2);

    Sanctum::actingAs($otherUser);
    $this->getJson('/api/v1/workspaces/'.$workspace->slug.'/subscription')
        ->assertForbidden();
});

it('enforces api rate limiting and returns 429 json when exceeded', function (): void {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    // Exercise the actual endpoint across 60 permitted requests then assert the 61st returns 429.
    RateLimiter::clear(md5('api'.$user->id));

    for ($i = 0; $i < 60; $i++) {
        $this->getJson('/api/v1/auth/me')->assertOk();
    }

    $this->getJson('/api/v1/auth/me')->assertStatus(429);
});
