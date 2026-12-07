<x-card title="Discussion &amp; Comments" description="Collaborate with teammates. Mention colleagues with @email to send instant notifications.">
    <div class="space-y-4">
        @forelse ($this->comments as $comment)
            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-2" wire:key="comment-{{ $comment->id }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <x-user-avatar :user="$comment->author" size="sm" />
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $comment->author->name }}</p>
                            <p class="text-[11px] text-slate-400">
                                {{ $comment->created_at->diffForHumans() }}
                                @if ($comment->isEdited())
                                    &middot; Edited {{ $comment->edited_at->diffForHumans() }}
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        @can('update', $comment)
                            <button
                                type="button"
                                wire:click="startEdit({{ $comment->id }})"
                                class="text-xs font-medium text-indigo-600 hover:text-indigo-500 cursor-pointer"
                            >
                                Edit
                            </button>
                        @endcan
                        @can('delete', $comment)
                            <button
                                type="button"
                                wire:click="deleteComment({{ $comment->id }})"
                                wire:confirm="Delete this comment?"
                                class="text-xs font-medium text-rose-600 hover:text-rose-500 cursor-pointer"
                            >
                                Delete
                            </button>
                        @endcan
                    </div>
                </div>

                @if ($editingCommentId === $comment->id)
                    <form wire:submit="saveEdit" class="space-y-2 pt-1">
                        <textarea
                            rows="3"
                            wire:model="editingBody"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        ></textarea>
                        @error('editingBody')
                            <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                        <div class="flex justify-end gap-2">
                            <x-button type="button" variant="secondary" size="sm" wire:click="cancelEdit">Cancel</x-button>
                            <x-button type="submit" size="sm">Save</x-button>
                        </div>
                    </form>
                @else
                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $comment->body }}</p>
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-500">No comments yet. Start the discussion below.</p>
        @endforelse
    </div>

    @can('create', [\App\Models\Comment::class, $this->task])
        <form wire:submit="addComment" class="mt-6 border-t border-slate-100 pt-5 space-y-3">
            @if ($this->mentionCandidates->isNotEmpty())
                <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                    <span>Mention:</span>
                    @foreach ($this->mentionCandidates->take(6) as $candidate)
                        <button
                            type="button"
                            x-data=""
                            x-on:click="$wire.set('body', ($wire.get('body') || '') + ' @{{ $candidate->email }} '.trimStart())"
                            class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 cursor-pointer"
                        >
                            @{{ $candidate->name }}
                        </button>
                    @endforeach
                </div>
            @endif

            <textarea
                rows="3"
                wire:model="body"
                required
                placeholder="Write a comment... Use @email to notify a workspace teammate."
                class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-xs placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            ></textarea>
            @error('body')
                <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror

            <div class="flex justify-end">
                <x-button type="submit">Post Comment</x-button>
            </div>
        </form>
    @endcan
</x-card>
