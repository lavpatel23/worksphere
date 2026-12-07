<?php

namespace App\Services\Collaboration;

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\TaskCommentAddedNotification;
use App\Notifications\TaskCommentMentionNotification;
use App\Services\Activity\ActivityLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class CommentService
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Add a discussion comment to a commentable entity and notify any mentioned workspace members.
     */
    public function addComment(Model $commentable, Workspace $workspace, User $author, string $body): Comment
    {
        Gate::forUser($author)->authorize('create', [Comment::class, $commentable]);

        $comment = new Comment(['body' => trim($body)]);
        $comment->forceFill([
            'uuid' => (string) Str::uuid(),
            'workspace_id' => $workspace->id,
            'user_id' => $author->id,
            'commentable_type' => $commentable->getMorphClass(),
            'commentable_id' => $commentable->getKey(),
        ])->save();

        $comment->load('author');

        $this->activityLogger->log(
            workspaceId: $workspace->id,
            actor: $author,
            subject: $commentable,
            event: 'comment.added',
            description: "Commented on {$this->describeSubject($commentable)}",
            properties: ['comment_id' => $comment->id],
        );

        if ($commentable instanceof Task) {
            $mentionedIds = $this->notifyMentionedMembers($comment, $commentable, $workspace, $author);
            $this->notifyTaskParticipants($comment, $commentable, $author, $mentionedIds);
        }

        return $comment;
    }

    public function updateComment(Comment $comment, User $actor, string $body): Comment
    {
        Gate::forUser($actor)->authorize('update', $comment);

        $comment->forceFill([
            'body' => trim($body),
            'edited_at' => now(),
        ])->save();

        return $comment->refresh()->load('author');
    }

    public function deleteComment(Comment $comment, User $actor): void
    {
        Gate::forUser($actor)->authorize('delete', $comment);

        $comment->delete();
    }

    /**
     * Parse @email mentions from comment body and notify matching workspace members.
     *
     * @return array<int, int>
     */
    private function notifyMentionedMembers(Comment $comment, Task $task, Workspace $workspace, User $author): array
    {
        preg_match_all('/@([a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,})/', $comment->body, $matches);

        $emails = array_values(array_unique(array_map('strtolower', $matches[1] ?? [])));

        if ($emails === []) {
            return [];
        }

        $mentionedUsers = $workspace->members()
            ->whereIn('users.email', $emails)
            ->where('users.id', '!=', $author->id)
            ->get();

        foreach ($mentionedUsers as $mentioned) {
            $mentioned->notify(new TaskCommentMentionNotification($comment, $task, $author));
        }

        return $mentionedUsers->pluck('id')->all();
    }

    /**
     * Notify task assignees and creator when a new comment is added (excluding author and already-mentioned users).
     *
     * @param  array<int, int>  $alreadyNotifiedIds
     */
    private function notifyTaskParticipants(Comment $comment, Task $task, User $author, array $alreadyNotifiedIds): void
    {
        $task->loadMissing(['assignees', 'creator']);

        $excludeIds = array_merge([$author->id], $alreadyNotifiedIds);

        $participants = $task->assignees
            ->push($task->creator)
            ->filter(fn (?User $user): bool => $user !== null && ! in_array($user->id, $excludeIds, true))
            ->unique('id');

        foreach ($participants as $participant) {
            $participant->notify(new TaskCommentAddedNotification($comment, $task, $author));
        }
    }

    private function describeSubject(Model $subject): string
    {
        if ($subject instanceof Task) {
            return "task \"{$subject->title}\"";
        }

        return class_basename($subject)." #{$subject->getKey()}";
    }
}
