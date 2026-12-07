<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreCommentRequest;
use App\Http\Resources\Api\CommentResource;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\Workspace;
use App\Services\Collaboration\CommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class TaskCommentController extends Controller
{
    public function index(
        Request $request,
        Workspace $workspace,
        Project $project,
        Task $task,
    ): AnonymousResourceCollection {
        $project->setRelation('workspace', $workspace);
        $task->setRelation('project', $project);

        Gate::authorize('view', $task);

        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);

        $comments = $task->comments()
            ->with('author')
            ->latest('id')
            ->paginate($perPage);

        return CommentResource::collection($comments);
    }

    public function store(
        StoreCommentRequest $request,
        Workspace $workspace,
        Project $project,
        Task $task,
        CommentService $commentService,
    ): JsonResponse {
        $project->setRelation('workspace', $workspace);
        $task->setRelation('project', $project);

        $comment = $commentService->addComment(
            commentable: $task,
            workspace: $workspace,
            author: $request->user(),
            body: $request->validated('body'),
        );

        $comment->loadMissing('author');

        return response()->json([
            'message' => 'Comment added successfully.',
            'data' => CommentResource::make($comment),
        ], 201);
    }

    public function update(
        Request $request,
        Workspace $workspace,
        Project $project,
        Task $task,
        Comment $comment,
        CommentService $commentService,
    ): JsonResponse {
        $project->setRelation('workspace', $workspace);
        $task->setRelation('project', $project);
        Gate::authorize('view', $task);

        $comment->setRelation('workspace', $workspace);
        abort_if(
            $comment->commentable_type !== $task->getMorphClass() || (int) $comment->commentable_id !== (int) $task->id,
            404,
        );

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:5000'],
        ]);

        $updated = $commentService->updateComment(
            comment: $comment,
            actor: $request->user(),
            body: $validated['body'],
        );

        return response()->json([
            'message' => 'Comment updated successfully.',
            'data' => CommentResource::make($updated),
        ]);
    }

    public function destroy(
        Request $request,
        Workspace $workspace,
        Project $project,
        Task $task,
        Comment $comment,
        CommentService $commentService,
    ): JsonResponse {
        $project->setRelation('workspace', $workspace);
        $task->setRelation('project', $project);
        Gate::authorize('view', $task);

        $comment->setRelation('workspace', $workspace);
        abort_if(
            $comment->commentable_type !== $task->getMorphClass() || (int) $comment->commentable_id !== (int) $task->id,
            404,
        );

        $commentService->deleteComment($comment, $request->user());

        return response()->json([
            'message' => 'Comment deleted successfully.',
        ]);
    }
}
