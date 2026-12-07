<?php

namespace App\Livewire\Task;

use App\Models\Attachment;
use App\Models\Task;
use App\Services\Collaboration\AttachmentService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class TaskAttachmentsPanel extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $taskId;

    public mixed $file = null;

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
     * @return Collection<int, Attachment>
     */
    #[Computed]
    public function attachments(): Collection
    {
        return $this->task
            ->attachments()
            ->with(['uploader', 'workspace', 'attachable.project.workspace'])
            ->latest()
            ->get();
    }

    public function uploadAttachment(AttachmentService $attachmentService): void
    {
        $this->validate([
            'file' => [
                'required',
                'file',
                'max:10240',
                'mimes:pdf,doc,docx,xls,xlsx,csv,txt,md,png,jpg,jpeg,webp,zip',
            ],
        ]);

        $attachmentService->upload(
            $this->task,
            $this->task->project->workspace,
            Auth::user(),
            $this->file,
        );

        $this->reset('file');
        unset($this->attachments);

        $this->dispatch('toast', type: 'success', message: __('Attachment uploaded securely.'));
    }

    public function deleteAttachment(int $attachmentId, AttachmentService $attachmentService): void
    {
        $attachment = Attachment::query()
            ->where('attachable_id', $this->taskId)
            ->where('attachable_type', Task::class)
            ->with('workspace')
            ->findOrFail($attachmentId);

        $attachmentService->delete($attachment, Auth::user());

        unset($this->attachments);

        $this->dispatch('toast', type: 'success', message: __('Attachment deleted.'));
    }

    public function render(): View
    {
        return view('livewire.task.task-attachments-panel');
    }
}
