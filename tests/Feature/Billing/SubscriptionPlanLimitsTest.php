<?php

use App\Enums\ProjectPriority;
use App\Enums\ProjectProgressMethod;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Enums\WorkspaceRole;
use App\Exceptions\PlanLimitExceededException;
use App\Models\Attachment;
use App\Models\Plan;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Billing\SubscriptionFeatureService;
use App\Services\Project\ProjectService;
use App\Services\Workspace\WorkspaceInvitationService;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->seed(PlanSeeder::class);
});

test('free workspace enforces maximum project and member limits server-side', function (): void {
    Mail::fake();

    $owner = User::factory()->create();
    $freePlan = Plan::freePlan();
    $workspace = Workspace::factory()->create([
        'owner_id' => $owner->id,
        'plan_id' => $freePlan->id,
    ]);

    $projectService = app(ProjectService::class);

    $projectService->createProject($workspace, $owner, ['name' => 'Project One']);
    $projectService->createProject($workspace, $owner, ['name' => 'Project Two']);

    // 3rd project on Free tier throws PlanLimitExceededException
    expect(fn () => $projectService->createProject($workspace, $owner, ['name' => 'Project Three']))
        ->toThrow(PlanLimitExceededException::class);

    // HTTP POST also enforces the limit cleanly
    $this->actingAs($owner)
        ->post(route('workspaces.projects.store', $workspace), [
            'name' => 'Project Three HTTP',
            'status' => ProjectStatus::Planning->value,
            'priority' => ProjectPriority::Medium->value,
            'visibility' => ProjectVisibility::Workspace->value,
            'progress_method' => ProjectProgressMethod::Milestones->value,
        ])
        ->assertSessionHasErrors('plan');

    // Member limit on Free tier = 3 (owner + 2 pending invitations allowed, 4th blocked)
    $invitationService = app(WorkspaceInvitationService::class);
    $invitationService->sendInvitation($workspace, $owner, 'one@worksphere.test', WorkspaceRole::Member);
    $invitationService->sendInvitation($workspace, $owner, 'two@worksphere.test', WorkspaceRole::Member);

    expect(fn () => $invitationService->sendInvitation($workspace, $owner, 'three@worksphere.test', WorkspaceRole::Member))
        ->toThrow(PlanLimitExceededException::class);
});

test('pro and enterprise plans unlock higher limits and feature flags', function (): void {
    $owner = User::factory()->create();
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();
    $enterprisePlan = Plan::query()->where('slug', 'enterprise')->firstOrFail();

    $workspace = Workspace::factory()->create([
        'owner_id' => $owner->id,
        'plan_id' => $proPlan->id,
    ]);

    $featureService = app(SubscriptionFeatureService::class);

    expect($featureService->hasFeature($workspace, 'advanced_reports'))->toBeTrue()
        ->and($featureService->hasFeature($workspace, 'advanced_analytics'))->toBeFalse();

    // Pro allows creating a 3rd project cleanly
    Project::factory()->count(2)->create(['workspace_id' => $workspace->id, 'created_by' => $owner->id]);
    expect($featureService->canCreateProject($workspace))->toBeTrue();

    // Storage quota check (500 MB on Free vs 10 GB on Pro)
    $freePlan = Plan::freePlan();
    $workspace->forceFill(['plan_id' => $freePlan->id])->save();
    $workspace->refresh();

    Attachment::query()->insert([
        'uuid' => (string) Str::uuid(),
        'workspace_id' => $workspace->id,
        'uploaded_by' => $owner->id,
        'attachable_type' => Workspace::class,
        'attachable_id' => $workspace->id,
        'disk' => 'local',
        'path' => 'test/large.bin',
        'original_name' => 'large.bin',
        'mime_type' => 'application/octet-stream',
        'size_bytes' => 500 * 1024 * 1024,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect($featureService->canUploadAttachment($workspace, 1024))->toBeFalse();

    // Upgrading to Enterprise unlocks unlimited projects & advanced analytics
    $workspace->forceFill(['plan_id' => $enterprisePlan->id])->save();
    $workspace->refresh();

    expect($featureService->canUploadAttachment($workspace, 1024))->toBeTrue()
        ->and($featureService->hasFeature($workspace, 'advanced_analytics'))->toBeTrue();
});
