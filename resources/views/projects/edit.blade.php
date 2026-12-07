<x-app-layout>
    <x-slot:title>Edit {{ $project->name }}</x-slot:title>
    <x-slot:header>{{ $workspace->name }} &middot; Edit Project</x-slot:header>

    <div class="max-w-3xl space-y-6">
        <x-card title="Update Project" description="Modify project schedule, priority, status, and progress configuration.">
            <form method="POST" action="{{ route('workspaces.projects.update', [$workspace, $project]) }}" class="space-y-5">
                @csrf
                @method('PATCH')

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <x-input label="Project name" name="name" :value="old('name', $project->name)" required />
                    </div>
                    <x-input label="Project code" name="code" :value="old('code', $project->code)" />
                </div>

                <x-textarea label="Description" name="description" rows="3">{{ old('description', $project->description) }}</x-textarea>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-select label="Status" name="status" required>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $project->status->value) === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </x-select>

                    <x-select label="Priority" name="priority" required>
                        @foreach ($priorities as $priority)
                            <option value="{{ $priority->value }}" @selected(old('priority', $project->priority->value) === $priority->value)>
                                {{ $priority->label() }}
                            </option>
                        @endforeach
                    </x-select>

                    <x-select label="Visibility" name="visibility" required>
                        @foreach ($visibilities as $visibility)
                            <option value="{{ $visibility->value }}" @selected(old('visibility', $project->visibility->value) === $visibility->value)>
                                {{ $visibility->label() }}
                            </option>
                        @endforeach
                    </x-select>

                    @if ($canAssignManager)
                        <x-select label="Project Manager" name="project_manager_id" placeholder="Unassigned">
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}" @selected((string) old('project_manager_id', $project->project_manager_id) === (string) $member->id)>
                                    {{ $member->name }} ({{ $member->membership->role->label() }})
                                </option>
                            @endforeach
                        </x-select>
                    @endif

                    <x-select label="Progress calculation" name="progress_method" required>
                        @foreach ($progressMethods as $method)
                            <option value="{{ $method->value }}" @selected(old('progress_method', $project->progress_method->value) === $method->value)>
                                {{ $method->label() }}
                            </option>
                        @endforeach
                    </x-select>

                    <x-input
                        label="Manual progress (%)"
                        name="manual_progress"
                        type="number"
                        min="0"
                        max="100"
                        :value="old('manual_progress', $project->manual_progress)"
                    />

                    <x-input label="Start date" name="start_date" type="date" :value="old('start_date', $project->start_date?->toDateString())" />
                    <x-input label="End date" name="end_date" type="date" :value="old('end_date', $project->end_date?->toDateString())" />
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                    <x-button href="{{ route('workspaces.projects.show', [$workspace, $project]) }}" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Save Changes</x-button>
                </div>
            </form>
        </x-card>

        @can('delete', $project)
            <x-card title="Delete Project" description="Soft-delete this project and remove it from active workspace views.">
                <form method="POST" action="{{ route('workspaces.projects.destroy', [$workspace, $project]) }}" class="flex items-center justify-between gap-4">
                    @csrf
                    @method('DELETE')
                    <p class="text-sm text-slate-600">Only Workspace Owners and Admins can delete projects.</p>
                    <x-button type="submit" variant="danger">Delete Project</x-button>
                </form>
            </x-card>
        @endcan
    </div>
</x-app-layout>
