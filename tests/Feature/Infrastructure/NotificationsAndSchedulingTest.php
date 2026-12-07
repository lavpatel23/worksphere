<?php

use App\Enums\TaskStatus;
use App\Enums\WorkspaceRole;
use App\Events\TaskStatusBroadcasted;
use App\Jobs\NotifyTaskAssigneesOfDeadline;
use App\Livewire\Notification\NotificationBell;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\TaskAssignedNotification;
use App\Notifications\TaskCommentAddedNotification;
use App\Notifications\TaskCommentMentionNotification;
use App\Notifications\TaskDeadlineApproachingNotification;
use App\Notifications\TaskOverdueNotification;
use App\Services\Cache\WorkspaceCacheService;
use App\Services\Collaboration\CommentService;
use App\Services\Task\TaskService;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

test('notification center and livewire bell display unread counts and enforce ownership on mark-read', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $user->id]);
    $project = Project::factory()->create(['workspace_id' => $workspace->id, 'created_by' => $user->id]);
    $task = Task::factory()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $user->id,
        'task_number' => 1,
        'title' => 'Review Security Audit',
    ]);

    $user->notifyNow(new TaskAssignedNotification($task, $otherUser), ['database']);
    $user->notifyNow(new TaskDeadlineApproachingNotification($task), ['database']);
    $otherUser->notifyNow(new TaskOverdueNotification($task), ['database']);

    $userNotification = $user->notifications()->firstOrFail();
    $otherNotification = $otherUser->notifications()->firstOrFail();

    expect(app(WorkspaceCacheService::class)->unreadNotificationsCount($user))->toBe(2);

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Review Security Audit');

    // Cannot mark another user's notification as read
    $this->actingAs($user)
        ->post(route('notifications.read', $otherNotification->id))
        ->assertNotFound();

    Livewire::actingAs($user)
        ->test(NotificationBell::class)
        ->assertSee('2')
        ->call('markAsRead', $userNotification->id)
        ->assertSee('1')
        ->call('markAllAsRead')
        ->assertDispatched('toast');

    expect($user->fresh()->unreadNotifications()->count())->toBe(0)
        ->and(app(WorkspaceCacheService::class)->unreadNotificationsCount($user->fresh()))->toBe(0);
});

test('new task comment notifies participants while avoiding duplicate mention alerts and respecting preferences', function (): void {
    Notification::fake();

    $author = User::factory()->create();
    $mentionedAssignee = User::factory()->create(['email' => 'mentioned@worksphere.test']);
    $silentAssignee = User::factory()->create([
        'notification_preferences' => [
            'email_notifications' => false,
            'security_alerts' => true,
            'product_updates' => false,
        ],
    ]);

    $workspace = Workspace::factory()->create(['owner_id' => $author->id]);
    $workspace->members()->attach($mentionedAssignee->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);
    $workspace->members()->attach($silentAssignee->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);

    $project = Project::factory()->create(['workspace_id' => $workspace->id, 'created_by' => $author->id]);
    $task = Task::factory()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $author->id,
        'task_number' => 1,
    ]);
    $task->assignees()->attach([
        $mentionedAssignee->id => ['workspace_id' => $workspace->id, 'assigned_by' => $author->id],
        $silentAssignee->id => ['workspace_id' => $workspace->id, 'assigned_by' => $author->id],
    ]);

    app(CommentService::class)->addComment(
        $task,
        $workspace,
        $author,
        'Ping @mentioned@worksphere.test please check this.',
    );

    Notification::assertSentTo($mentionedAssignee, TaskCommentMentionNotification::class);
    Notification::assertNotSentTo($mentionedAssignee, TaskCommentAddedNotification::class);
    Notification::assertSentTo(
        $silentAssignee,
        TaskCommentAddedNotification::class,
        function (TaskCommentAddedNotification $notification, array $channels): bool {
            return $channels === ['database', 'broadcast'];
        }
    );
});

test('deadline reminder command dispatches batched jobs once per day and sends notifications', function (): void {
    Notification::fake();

    $owner = User::factory()->create();
    $assignee = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $workspace->members()->attach($assignee->id, ['role' => WorkspaceRole::Member->value, 'joined_at' => now()]);
    $project = Project::factory()->create(['workspace_id' => $workspace->id, 'created_by' => $owner->id]);

    $dueTomorrow = Task::factory()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $owner->id,
        'task_number' => 1,
        'status' => TaskStatus::InProgress,
        'due_date' => today()->addDay()->toDateString(),
    ]);
    $overdue = Task::factory()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $owner->id,
        'task_number' => 2,
        'status' => TaskStatus::Todo,
        'due_date' => today()->subDays(2)->toDateString(),
    ]);
    $completedOverdue = Task::factory()->completed()->create([
        'workspace_id' => $workspace->id,
        'project_id' => $project->id,
        'created_by' => $owner->id,
        'task_number' => 3,
        'due_date' => today()->subDay()->toDateString(),
    ]);

    $dueTomorrow->assignees()->attach($assignee->id, ['workspace_id' => $workspace->id, 'assigned_by' => $owner->id]);
    $overdue->assignees()->attach($assignee->id, ['workspace_id' => $workspace->id, 'assigned_by' => $owner->id]);
    $completedOverdue->assignees()->attach($assignee->id, ['workspace_id' => $workspace->id, 'assigned_by' => $owner->id]);

    Cache::flush();

    Bus::fake();

    $this->artisan('worksphere:send-task-reminders')
        ->assertSuccessful()
        ->expectsOutputToContain('Dispatched 2 task deadline reminder job(s).');

    Bus::assertBatched(function ($batch): bool {
        return $batch->jobs->count() === 2;
    });

    // Running again the same day skips duplicates
    $this->artisan('worksphere:send-task-reminders')
        ->assertSuccessful()
        ->expectsOutputToContain('Dispatched 0 task deadline reminder job(s).');

    // Execute jobs directly to confirm notification delivery
    (new NotifyTaskAssigneesOfDeadline($dueTomorrow->id, 'approaching'))->handle();
    (new NotifyTaskAssigneesOfDeadline($overdue->id, 'overdue'))->handle();

    Notification::assertSentTo($assignee, TaskDeadlineApproachingNotification::class);
    Notification::assertSentTo($assignee, TaskOverdueNotification::class);
});

test('moving task broadcasts status event on private workspace channel and invalidates workspace cache', function (): void {
    Event::fake([TaskStatusBroadcasted::class]);

    $owner = User::factory()->create();
    $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
    $project = Project::factory()->create(['workspace_id' => $workspace->id, 'created_by' => $owner->id]);

    $cacheService = app(WorkspaceCacheService::class);
    $initialSummary = $cacheService->workspaceSummary($workspace);
    expect($initialSummary['tasks_total'])->toBe(0);

    $this->actingAs($owner);

    $task = app(TaskService::class)->createTask($project, $owner, [
        'title' => 'Real-time Broadcast Task',
        'status' => TaskStatus::Todo->value,
        'priority' => 'high',
    ]);

    expect($cacheService->workspaceSummary($workspace)['tasks_total'])->toBe(1)
        ->and($cacheService->workspaceSummary($workspace)['tasks_completed'])->toBe(0);

    app(TaskService::class)->moveTask($task, $owner, TaskStatus::Completed);

    Event::assertDispatched(TaskStatusBroadcasted::class, function (TaskStatusBroadcasted $event) use ($workspace, $task): bool {
        $channels = $event->broadcastOn();

        return $event->taskId === $task->id
            && $event->status === TaskStatus::Completed->value
            && $channels[0] instanceof PrivateChannel
            && $channels[0]->name === "private-workspace.{$workspace->id}";
    });

    expect($cacheService->workspaceSummary($workspace)['tasks_completed'])->toBe(1);
});
