<x-card title="Private Attachments" description="Files are stored on private disk and served exclusively via authorized download routes.">
    <div class="space-y-3">
        @forelse ($this->attachments as $attachment)
            <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-3.5 py-2.5" wire:key="attachment-{{ $attachment->id }}">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-slate-900">{{ $attachment->original_name }}</p>
                    <p class="text-xs text-slate-500">
                        {{ $attachment->humanSize() }} &middot; {{ $attachment->mime_type }} &middot; by {{ $attachment->uploader->name }}
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <x-button
                        href="{{ route('workspaces.attachments.download', [$this->task->project->workspace, $attachment]) }}"
                        variant="secondary"
                        size="sm"
                    >
                        Download
                    </x-button>

                    @can('delete', $attachment)
                        <x-button
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                            wire:click="deleteAttachment({{ $attachment->id }})"
                            wire:confirm="Delete '{{ $attachment->original_name }}'?"
                        >
                            Delete
                        </x-button>
                    @endcan
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">No attachments uploaded yet.</p>
        @endforelse
    </div>

    @can('create', [\App\Models\Attachment::class, $this->task])
        <form wire:submit="uploadAttachment" class="mt-5 border-t border-slate-100 pt-4 space-y-3">
            <div>
                <input
                    type="file"
                    wire:model="file"
                    class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                >
                <p class="mt-1 text-xs text-slate-400">Max 10 MB. PDF, Office docs, CSV, TXT, PNG/JPG/WEBP, or ZIP.</p>
                @error('file')
                    <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end">
                <x-button type="submit" size="sm">Upload File</x-button>
            </div>
        </form>
    @endcan
</x-card>
