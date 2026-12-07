<?php

use App\Enums\ProjectProgressMethod;
use App\Enums\ProjectVisibility;
use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;
use App\Livewire\Project\ProjectDirectory;
use App\Livewire\Task\KanbanBoard;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(PlanSeeder::class);
});

it('prevents cross-tenant and private-project attachment IDOR downloads with strict lazy loading active', function (): void {
    Storage::fake('local');

    $ownerA = User::factory()->create();
    $memberA = User::factory()->create();
    $outsiderB = User::factory()->create();

    $workspaceA = Workspace::factory()->create(['owner_id' => $ownerA->id]);
    $workspaceA->members()->attach($memberA->id, [
        'role' => WorkspaceRole::Member->value,
        'joined_at' => now(),
    ]);
    $workspaceB = Workspace::factory()->create(['owner_id' => $outsiderB->id]);

    $publicProjectA = Project::factory()->create([
        'workspace_id' => $workspaceA->id,
        'created_by' => $ownerA->id,
        'visibility' => ProjectVisibility::Workspace,
    ]);
    $privateProjectA = Project::factory()->create([
        'workspace_id' => $workspaceA->id,
        'created_by' => $ownerA->id,
        'visibility' => ProjectVisibility::Private,
    ]);

    $privateTaskA = Task::factory()->create([
        'workspace_id' => $workspaceA->id,
        'project_id' => $privateProjectA->id,
        'created_by' => $ownerA->id,
    ]);
    $publicTaskA = Task::factory()->create([
        'workspace_id' => $workspaceA->id,
        'project_id' => $publicProjectA->id,
        'created_by' => $ownerA->id,
    ]);

    Storage::disk('local')->put('attachments/secret.txt', 'confidential');
    Storage::disk('local')->put('attachments/public.txt', 'shared');

    $privateAttachment = Attachment::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'workspace_id' => $workspaceA->id,
        'uploaded_by' => $ownerA->id,
        'attachable_type' => $privateTaskA->getMorphClass(),
        'attachable_id' => $privateTaskA->id,
        'disk' => 'local',
        'path' => 'attachments/secret.txt',
        'original_name' => 'secret.txt',
        'mime_type' => 'text/plain',
        'size_bytes' => 12,
    ]);

    $publicAttachment = Attachment::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'workspace_id' => $workspaceA->id,
        'uploaded_by' => $ownerA->id,
        'attachable_type' => $publicTaskA->getMorphClass(),
        'attachable_id' => $publicTaskA->id,
        'disk' => 'local',
        'path' => 'attachments/public.txt',
        'original_name' => 'public.txt',
        'mime_type' => 'text/plain',
        'size_bytes' => 6,
    ]);

    // Cross-workspace IDOR attempt via Workspace B URL -> 404
    $this->actingAs($outsiderB)
        ->get(route('workspaces.attachments.download', [$workspaceB, $publicAttachment]))
        ->assertNotFound();

    // Cross-workspace delete attempt -> 404
    $this->actingAs($outsiderB)
        ->delete(route('workspaces.attachments.destroy', [$workspaceB, $publicAttachment]))
        ->assertNotFound();

    // Workspace A member NOT assigned to Private Project A cannot download Private Task attachment -> 403
    $this->actingAs($memberA)
        ->get(route('workspaces.attachments.download', [$workspaceA, $privateAttachment]))
        ->assertForbidden();

    // Workspace A member CAN download Workspace-visible task attachment (verifies zero lazy-loading failure)
    $this->actingAs($memberA)
        ->get(route('workspaces.attachments.download', [$workspaceA, $publicAttachment]))
        ->assertOk()
        ->assertDownload('public.txt');
});

it('enforces authorization across workspace reports, billing, and platform admin routes', function (): void {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $adminUser = User::factory()->create();

    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($member->id, [
        'role' => WorkspaceRole::Member->value,
        'joined_at' => now(),
    ]);
    $workspace->members()->attach($adminUser->id, [
        'role' => WorkspaceRole::Admin->value,
        'joined_at' => now(),
    ]);

    // Regular member blocked from reports & PDF export
    $this->actingAs($member)
        ->get(route('workspaces.reports.index', $workspace))
        ->assertForbidden();

    $this->actingAs($member)
        ->get(route('workspaces.reports.export', $workspace))
        ->assertForbidden();

    // Workspace Admin blocked from Owner-only billing routes
    $this->actingAs($adminUser)
        ->get(route('workspaces.billing.index', $workspace))
        ->assertForbidden();

    // Non-platform-admin blocked from every admin route
    $this->actingAs($owner)
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    $this->actingAs($owner)
        ->get(route('admin.webhooks.index'))
        ->assertForbidden();
});

it('keeps ProjectDirectory and KanbanBoard query counts constant without N+1 queries as records scale', function (): void {
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);

    $firstProject = Project::factory()->create([
        'workspace_id' => $workspace->id,
        'created_by' => $owner->id,
        'progress_method' => ProjectProgressMethod::Tasks,
    ]);

    Task::factory()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $firstProject->id,
        'created_by' => $owner->id,
        'status' => TaskStatus::InProgress,
    ]);

    $this->actingAs($owner);

    DB::flushQueryLog();
    DB::enableQueryLog();
    Livewire::test(KanbanBoard::class, ['project' => $firstProject])->assertOk();
    $kanbanQueriesSmall = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Scale out to 6 projects and 15 tasks on the first project
    Project::factory()->count(5)->create([
        'workspace_id' => $workspace->id,
        'created_by' => $owner->id,
        'progress_method' => ProjectProgressMethod::Tasks,
    ]);

    Task::factory()->count(14)->create([
        'workspace_id' => $workspace->id,
        'project_id' => $firstProject->id,
        'created_by' => $owner->id,
        'status' => TaskStatus::InProgress,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();
    Livewire::test(ProjectDirectory::class, ['workspace' => $workspace])
        ->assertOk()
        ->assertSee($firstProject->name);
    $projectDirectoryQueries = count(DB::getQueryLog());
    DB::disableQueryLog();

    $freshProject = $firstProject->fresh();

    DB::flushQueryLog();
    DB::enableQueryLog();
    Livewire::test(KanbanBoard::class, ['project' => $freshProject])->assertOk();
    $kanbanQueriesScaled = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($projectDirectoryQueries)->toBeLessThanOrEqual(8)
        ->and($kanbanQueriesScaled)->toBe($kanbanQueriesSmall);
});

it('renders custom branded error pages for web requests and structured JSON for API requests', function (): void {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);

    // Custom 403 HTML view on web
    $this->actingAs($outsider)
        ->get(route('workspaces.show', $workspace))
        ->assertForbidden()
        ->assertSee('Access Restricted')
        ->assertSee('HTTP 403');

    // Custom 404 HTML view on web
    $this->actingAs($owner)
        ->get('/workspaces/non-existent-workspace-slug-xyz')
        ->assertNotFound()
        ->assertSee('Resource Not Found')
        ->assertSee('HTTP 404');

    // JSON 403 and 404 on /api/v1/*
    Sanctum::actingAs($outsider);
    $this->getJson('/api/v1/workspaces/'.$workspace->slug)
        ->assertForbidden()
        ->assertHeader('content-type', 'application/json')
        ->assertJsonStructure(['message']);

    $this->getJson('/api/v1/workspaces/non-existent-workspace-slug-xyz')
        ->assertNotFound()
        ->assertHeader('content-type', 'application/json')
        ->assertJsonStructure(['message']);
});
