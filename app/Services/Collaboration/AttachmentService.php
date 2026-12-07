<?php

namespace App\Services\Collaboration;

use App\Models\Attachment;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Activity\ActivityLogger;
use App\Services\Billing\SubscriptionFeatureService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachmentService
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly SubscriptionFeatureService $featureService,
    ) {}

    /**
     * Store an uploaded file on private local storage and attach metadata to the model.
     */
    public function upload(Model $attachable, Workspace $workspace, User $uploader, UploadedFile $file): Attachment
    {
        Gate::forUser($uploader)->authorize('create', [Attachment::class, $attachable]);
        $this->featureService->ensureCanUploadAttachment($workspace, (int) $file->getSize());

        $disk = 'local';
        $directory = "workspaces/{$workspace->id}/attachments";
        $storedPath = Storage::disk($disk)->putFile($directory, $file);

        $attachment = new Attachment;
        $attachment->forceFill([
            'uuid' => (string) Str::uuid(),
            'workspace_id' => $workspace->id,
            'uploaded_by' => $uploader->id,
            'attachable_type' => $attachable->getMorphClass(),
            'attachable_id' => $attachable->getKey(),
            'disk' => $disk,
            'path' => $storedPath,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => (string) ($file->getMimeType() ?: 'application/octet-stream'),
            'size_bytes' => (int) $file->getSize(),
        ])->save();

        $subjectTitle = $attachable instanceof Task ? "task \"{$attachable->title}\"" : class_basename($attachable);

        $this->activityLogger->log(
            workspaceId: $workspace->id,
            actor: $uploader,
            subject: $attachable,
            event: 'attachment.uploaded',
            description: "Uploaded \"{$attachment->original_name}\" to {$subjectTitle}",
            properties: ['attachment_id' => $attachment->id, 'size_bytes' => $attachment->size_bytes],
        );

        return $attachment->load('uploader');
    }

    public function delete(Attachment $attachment, User $actor): void
    {
        Gate::forUser($actor)->authorize('delete', $attachment);

        Storage::disk($attachment->disk)->delete($attachment->path);

        $this->activityLogger->log(
            workspaceId: $attachment->workspace_id,
            actor: $actor,
            subject: $attachment,
            event: 'attachment.deleted',
            description: "Deleted attachment \"{$attachment->original_name}\"",
        );

        $attachment->delete();
    }
}
