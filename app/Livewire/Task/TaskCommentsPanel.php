<?php

namespace App\Livewire\Task;

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use App\Services\Collaboration\CommentService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TaskCommentsPanel extends Component
{
    #[Locked]
    public int $taskId;

    public string $body = '';

    public ?int $editingCommentId = null;

    public string $editingBody = '';

    public function mount(Task $task): void
    {
        $task->loadMissing('project.workspace');
        Gate::authorize('view', $task);
        $this->taskId = $task->id;
    }

    #[Computed]
    public function task(): Task
    {
        return Task::query()->with('project.workspace')->findOrFail($this->taskId);
    }

    /**
     * @return Collection<int, Comment>
     */
    #[Computed]
    public function comments(): Collection
    {
        return $this->task
            ->comments()
            ->with(['author', 'workspace'])
            ->oldest()
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function mentionCandidates(): Collection
    {
        return $this->task->project->workspace
            ->members()
            ->where('users.id', '!=', Auth::id())
            ->orderBy('users.name')
            ->get();
    }

    public function addComment(CommentService $commentService): void
    {
        $validated = $this->validate([
            'body' => ['required', 'string', 'min:1', 'max:5000'],
        ]);

        $commentService->addComment(
            $this->task,
            $this->task->project->workspace,
            Auth::user(),
            $validated['body'],
        );

        $this->reset('body');
        unset($this->comments);

        $this->dispatch('toast', type: 'success', message: __('Comment posted.'));
    }

    public function startEdit(int $commentId): void
    {
        $comment = Comment::query()
            ->where('commentable_id', $this->taskId)
            ->where('commentable_type', Task::class)
            ->with('workspace')
            ->findOrFail($commentId);

        Gate::authorize('update', $comment);

        $this->editingCommentId = $comment->id;
        $this->editingBody = $comment->body;
    }

    public function saveEdit(CommentService $commentService): void
    {
        if ($this->editingCommentId === null) {
            return;
        }

        $validated = $this->validate([
            'editingBody' => ['required', 'string', 'min:1', 'max:5000'],
        ]);

        $comment = Comment::query()
            ->where('commentable_id', $this->taskId)
            ->where('commentable_type', Task::class)
            ->with('workspace')
            ->findOrFail($this->editingCommentId);

        $commentService->updateComment($comment, Auth::user(), $validated['editingBody']);

        $this->reset(['editingCommentId', 'editingBody']);
        unset($this->comments);

        $this->dispatch('toast', type: 'success', message: __('Comment updated.'));
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingCommentId', 'editingBody']);
    }

    public function deleteComment(int $commentId, CommentService $commentService): void
    {
        $comment = Comment::query()
            ->where('commentable_id', $this->taskId)
            ->where('commentable_type', Task::class)
            ->with('workspace')
            ->findOrFail($commentId);

        $commentService->deleteComment($comment, Auth::user());

        unset($this->comments);

        $this->dispatch('toast', type: 'success', message: __('Comment deleted.'));
    }

    public function render(): View
    {
        return view('livewire.task.task-comments-panel');
    }
}
