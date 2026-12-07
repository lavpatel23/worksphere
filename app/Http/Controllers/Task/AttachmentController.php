<?php

namespace App\Http\Controllers\Task;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreAttachmentRequest;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\Task;
use App\Models\Workspace;
use App\Services\Collaboration\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function __construct(
        private readonly AttachmentService $attachmentService,
    ) {}

    public function storeOnTask(StoreAttachmentRequest $request, Workspace $workspace, Project $project, Task $task): RedirectResponse
    {
        $this->attachmentService->upload($task, $workspace, $request->user(), $request->file('file'));

        return redirect()
            ->route('workspaces.projects.tasks.show', [$workspace, $project, $task])
            ->with('status', __('File uploaded.'));
    }

    public function storeOnProject(StoreAttachmentRequest $request, Workspace $workspace, Project $project): RedirectResponse
    {
        $this->attachmentService->upload($project, $workspace, $request->user(), $request->file('file'));

        return redirect()
            ->route('workspaces.projects.show', [$workspace, $project])
            ->with('status', __('Project document uploaded.'));
    }

    public function download(Workspace $workspace, Attachment $attachment): StreamedResponse
    {
        if ((int) $attachment->workspace_id !== (int) $workspace->id) {
            abort(404);
        }

        Gate::authorize('view', $attachment);

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    public function destroy(Request $request, Workspace $workspace, Attachment $attachment): RedirectResponse
    {
        if ((int) $attachment->workspace_id !== (int) $workspace->id) {
            abort(404);
        }

        $this->attachmentService->delete($attachment, $request->user());

        return back()->with('status', __('Attachment removed.'));
    }
}
