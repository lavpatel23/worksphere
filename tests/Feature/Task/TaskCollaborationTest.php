<?php

use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;
use App\Livewire\Task\TaskAttachmentsPanel;
use App\Livewire\Task\TaskCommentsPanel;
use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\TaskCommentMentionNotification;
use App\Services\Task\TaskService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('task comments support editing own comments, authorization, and @email mentions', function (): void {
    Notification::fake();

    $owner = User::factory()->create(['email' => 'owner@worksphere.test']);
    $member = User::factory()->create(['email' => 'dev@worksphere.test']);
    $otherMember = User::factory()->create(['email' => 'qa@worksphere.test']);
    $outsider = User::factory()->create(['email' => 'outsider@other.test']);

    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($member->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);
    $workspace->members()->attach($otherMember->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);

    $project = Project::factory()->create(['workspace_id' => $workspace->id, 'created_by' => $owner->id]);
    $task = Task::factory()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $owner->id,
        'task_number' => 1,
    ]);

    Livewire::actingAs($member)
        ->test(TaskCommentsPanel::class, ['task' => $task])
        ->set('body', 'Please review @owner@worksphere.test and ignore @outsider@other.test')
        ->call('addComment')
        ->assertDispatched('toast');

    Notification::assertSentTo($owner, TaskCommentMentionNotification::class);
    Notification::assertNotSentTo($outsider, TaskCommentMentionNotification::class);

    $comment = Comment::query()->where('commentable_id', $task->id)->firstOrFail();

    // Another regular member cannot edit or delete someone else's comment
    $this->actingAs($otherMember)
        ->patch(route('workspaces.projects.tasks.comments.update', [$workspace, $project, $task, $comment]), [
            'body' => 'Tampered',
        ])
        ->assertForbidden();

    $this->actingAs($otherMember)
        ->delete(route('workspaces.projects.tasks.comments.destroy', [$workspace, $project, $task, $comment]))
        ->assertForbidden();

    // Author can edit and delete their own comment
    Livewire::actingAs($member)
        ->test(TaskCommentsPanel::class, ['task' => $task])
        ->call('startEdit', $comment->id)
        ->set('editingBody', 'Updated review note')
        ->call('saveEdit')
        ->assertDispatched('toast');

    expect($comment->fresh()->body)->toBe('Updated review note')
        ->and($comment->fresh()->isEdited())->toBeTrue();

    Livewire::actingAs($member)
        ->test(TaskCommentsPanel::class, ['task' => $task])
        ->call('deleteComment', $comment->id);

    expect(Comment::query()->find($comment->id))->toBeNull();
});

test('attachments are stored privately, downloaded securely, and isolated across tenants', function (): void {
    Storage::fake('local');

    $owner = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();

    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($member->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);
    $otherWorkspace = Workspace::factory()->create(['owner_id' => $outsider->id]);

    $project = Project::factory()->private()->create(['workspace_id' => $workspace->id, 'created_by' => $owner->id]);
    $task = Task::factory()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $owner->id,
        'task_number' => 1,
    ]);

    $file = UploadedFile::fake()->create('architecture-spec.pdf', 120, 'application/pdf');

    Livewire::actingAs($owner)
        ->test(TaskAttachmentsPanel::class, ['task' => $task])
        ->set('file', $file)
        ->call('uploadAttachment')
        ->assertDispatched('toast');

    $attachment = Attachment::query()->where('attachable_id', $task->id)->firstOrFail();
    expect($attachment->disk)->toBe('local')
        ->and($attachment->original_name)->toBe('architecture-spec.pdf');

    Storage::disk('local')->assertExists($attachment->path);

    // Owner can download
    $this->actingAs($owner)
        ->get(route('workspaces.attachments.download', [$workspace, $attachment]))
        ->assertOk();

    // Unassigned member on a PRIVATE project cannot download
    $this->actingAs($member)
        ->get(route('workspaces.attachments.download', [$workspace, $attachment]))
        ->assertForbidden();

    // Cross-tenant outsider cannot download via their own workspace
    $this->actingAs($outsider)
        ->get(route('workspaces.attachments.download', [$otherWorkspace, $attachment]))
        ->assertNotFound();

    // Project document upload works too
    $doc = UploadedFile::fake()->create('budget.csv', 40, 'text/csv');
    $this->actingAs($owner)
        ->post(route('workspaces.projects.documents.store', [$workspace, $project]), [
            'file' => $doc,
        ])
        ->assertRedirect(route('workspaces.projects.show', [$workspace, $project]));

    expect($project->attachments()->count())->toBe(1);

    // Deleting task attachment removes file from private disk
    Livewire::actingAs($owner)
        ->test(TaskAttachmentsPanel::class, ['task' => $task])
        ->call('deleteAttachment', $attachment->id);

    Storage::disk('local')->assertMissing($attachment->path);
    expect(Attachment::query()->find($attachment->id))->toBeNull();
});

test('task observer and services record activity logs consistently', function (): void {
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $project = Project::factory()->create(['workspace_id' => $workspace->id, 'created_by' => $owner->id]);

    $this->actingAs($owner);

    $task = app(TaskService::class)->createTask($project, $owner, [
        'title' => 'Audit Trail Task',
        'status' => TaskStatus::Todo->value,
        'priority' => 'high',
    ]);

    app(TaskService::class)->moveTask($task, $owner, TaskStatus::InProgress);

    $events = ActivityLog::query()
        ->forWorkspace($workspace)
        ->where('subject_id', $task->id)
        ->pluck('event')
        ->all();

    expect($events)->toContain('task.created')
        ->and($events)->toContain('task.status_changed');

    $statusLog = ActivityLog::query()
        ->forWorkspace($workspace)
        ->where('event', 'task.status_changed')
        ->firstOrFail();

    expect($statusLog->properties)->toEqual([
        'old_status' => 'todo',
        'new_status' => 'in_progress',
    ]);
});
