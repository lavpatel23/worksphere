<?php

namespace App\Http\Controllers\Task;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\Workspace;
use App\Services\Collaboration\CommentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TaskCommentController extends Controller
{
    public function __construct(
        private readonly CommentService $commentService,
    ) {}

    public function store(StoreCommentRequest $request, Workspace $workspace, Project $project, Task $task): RedirectResponse
    {
        $this->commentService->addComment($task, $workspace, $request->user(), $request->validated('body'));

        return redirect()
            ->route('workspaces.projects.tasks.show', [$workspace, $project, $task])
            ->with('status', __('Comment posted.'));
    }

    public function update(Request $request, Workspace $workspace, Project $project, Task $task, Comment $comment): RedirectResponse
    {
        if ((int) $comment->workspace_id !== (int) $workspace->id || (int) $comment->commentable_id !== (int) $task->id) {
            abort(404);
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:5000'],
        ]);

        $this->commentService->updateComment($comment, $request->user(), $validated['body']);

        return redirect()
            ->route('workspaces.projects.tasks.show', [$workspace, $project, $task])
            ->with('status', __('Comment updated.'));
    }

    public function destroy(Request $request, Workspace $workspace, Project $project, Task $task, Comment $comment): RedirectResponse
    {
        if ((int) $comment->workspace_id !== (int) $workspace->id || (int) $comment->commentable_id !== (int) $task->id) {
            abort(404);
        }

        $this->commentService->deleteComment($comment, $request->user());

        return redirect()
            ->route('workspaces.projects.tasks.show', [$workspace, $project, $task])
            ->with('status', __('Comment deleted.'));
    }
}
