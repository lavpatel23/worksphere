<x-app-layout>
    <x-slot:title>New Project — {{ $workspace->name }}</x-slot:title>
    <x-slot:header>{{ $workspace->name }} &middot; New Project</x-slot:header>

    <div class="max-w-3xl">
        <x-card title="Create Project" description="Configure project scope, timeline, visibility, and progress calculation.">
            <form method="POST" action="{{ route('workspaces.projects.store', $workspace) }}" class="space-y-5">
                @csrf

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <x-input label="Project name" name="name" :value="old('name')" placeholder="e.g., Customer Portal v2" required autofocus />
                    </div>
                    <x-input label="Project code" name="code" :value="old('code')" placeholder="e.g., PORTAL" hint="Optional short key" />
                </div>

                <x-textarea label="Description" name="description" rows="3" placeholder="Project objectives and deliverables...">{{ old('description') }}</x-textarea>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-select label="Status" name="status" required>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', 'planning') === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </x-select>

                    <x-select label="Priority" name="priority" required>
                        @foreach ($priorities as $priority)
                            <option value="{{ $priority->value }}" @selected(old('priority', 'medium') === $priority->value)>
                                {{ $priority->label() }}
                            </option>
                        @endforeach
                    </x-select>

                    <x-select label="Visibility" name="visibility" required>
                        @foreach ($visibilities as $visibility)
                            <option value="{{ $visibility->value }}" @selected(old('visibility', $defaultVisibility) === $visibility->value)>
                                {{ $visibility->label() }}
                            </option>
                        @endforeach
                    </x-select>

                    @if ($canAssignManager)
                        <x-select label="Project Manager" name="project_manager_id" placeholder="Unassigned">
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}" @selected((string) old('project_manager_id') === (string) $member->id)>
                                    {{ $member->name }} ({{ $member->membership->role->label() }})
                                </option>
                            @endforeach
                        </x-select>
                    @endif

                    <x-select label="Progress calculation" name="progress_method" required>
                        @foreach ($progressMethods as $method)
                            <option value="{{ $method->value }}" @selected(old('progress_method', 'milestones') === $method->value)>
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
                        :value="old('manual_progress', 0)"
                        hint="Used when Progress calculation is set to Manual Percentage"
                    />

                    <x-input label="Start date" name="start_date" type="date" :value="old('start_date')" />
                    <x-input label="End date" name="end_date" type="date" :value="old('end_date')" />
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                    <x-button href="{{ route('workspaces.projects.index', $workspace) }}" variant="secondary">Cancel</x-button>
                    <x-button type="submit">Create Project</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
