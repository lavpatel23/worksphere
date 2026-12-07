<x-app-layout>
    <x-slot:title>Settings — {{ $workspace->name }}</x-slot:title>
    <x-slot:header>{{ $workspace->name }} &middot; Settings</x-slot:header>

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <x-button href="{{ route('workspaces.show', $workspace) }}" variant="ghost" size="sm">
                &larr; Back to {{ $workspace->name }}
            </x-button>
        </div>

        <!-- Workspace Profile & Settings -->
        <x-card title="Workspace Profile &amp; Preferences" description="Update workspace identity, logo, and default operational settings.">
            <div class="mb-6 flex flex-col sm:flex-row sm:items-center gap-4 border-b border-slate-100 pb-6">
                <x-workspace-logo :workspace="$workspace" size="lg" />
                <div class="space-y-1">
                    <p class="text-sm font-semibold text-slate-900">{{ $workspace->name }}</p>
                    <p class="text-xs text-slate-500">Slug: <code class="font-mono">{{ $workspace->slug }}</code> &middot; UUID: <code class="font-mono">{{ $workspace->uuid }}</code></p>
                    @if ($workspace->logo_path)
                        <form method="POST" action="{{ route('workspaces.logo.destroy', $workspace) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-500 cursor-pointer">
                                Remove current logo
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <form method="POST" action="{{ route('workspaces.update', $workspace) }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PATCH')

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input
                        label="Workspace name"
                        name="name"
                        :value="old('name', $workspace->name)"
                        required
                    />

                    <x-select label="Workspace timezone" name="timezone" required>
                        @foreach ($timezones as $tz)
                            <option value="{{ $tz }}" @selected(old('timezone', $settings['timezone']) === $tz)>{{ $tz }}</option>
                        @endforeach
                    </x-select>

                    <x-select
                        label="Date display format"
                        name="date_format"
                        :selected="old('date_format', $settings['date_format'])"
                        :options="[
                            'M j, Y' => 'Dec 7, 2026 (M j, Y)',
                            'Y-m-d' => '2026-12-07 (ISO Y-m-d)',
                            'd/m/Y' => '07/12/2026 (d/m/Y)',
                            'm/d/Y' => '12/07/2026 (m/d/Y)',
                        ]"
                        required
                    />

                    <x-select
                        label="Default project visibility"
                        name="default_project_visibility"
                        :selected="old('default_project_visibility', $settings['default_project_visibility'])"
                        :options="[
                            'workspace' => 'All workspace members',
                            'private' => 'Assigned project members only',
                        ]"
                        required
                    />
                </div>

                <x-textarea label="Description" name="description" rows="3">{{ old('description', $workspace->description) }}</x-textarea>

                <label class="flex items-start gap-3 cursor-pointer">
                    <input
                        type="checkbox"
                        name="allow_pm_invitations"
                        value="1"
                        @checked(old('allow_pm_invitations', $settings['allow_pm_invitations']))
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                    >
                    <span>
                        <span class="block text-sm font-medium text-slate-800">Allow Project Managers to invite members</span>
                        <span class="block text-xs text-slate-500">When disabled, only Workspace Owners and Admins can send invitations.</span>
                    </span>
                </label>

                <div>
                    <label for="logo" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Upload new workspace logo
                    </label>
                    <input
                        id="logo"
                        name="logo"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                    >
                    <x-input-error :messages="$errors->get('logo')" class="mt-1.5" />
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4">
                    <x-button type="submit">Save Workspace Settings</x-button>
                </div>
            </form>
        </x-card>

        @can('transferOwnership', $workspace)
            <!-- Ownership Transfer (Owner Only) -->
            <x-card title="Transfer Workspace Ownership" description="Assign another workspace member as Owner. Your role will become Admin.">
                @if ($transferCandidates->isEmpty())
                    <p class="text-sm text-slate-500">
                        Add at least one other team member before transferring workspace ownership.
                    </p>
                @else
                    <form method="POST" action="{{ route('workspaces.transfer-ownership', $workspace) }}" class="flex flex-col sm:flex-row sm:items-end gap-4 max-w-xl">
                        @csrf
                        <div class="flex-1">
                            <x-select label="Select new owner" name="new_owner_id" placeholder="Choose a workspace member" required>
                                @foreach ($transferCandidates as $candidate)
                                    <option value="{{ $candidate->id }}">
                                        {{ $candidate->name }} ({{ $candidate->email }} &middot; {{ $candidate->membership->role->label() }})
                                    </option>
                                @endforeach
                            </x-select>
                        </div>
                        <x-button type="submit" variant="secondary">Transfer Ownership</x-button>
                    </form>
                @endif
            </x-card>
        @endcan

        @can('delete', $workspace)
            <!-- Danger Zone: Delete Workspace (Owner Only) -->
            <x-card title="Delete Workspace" description="Archive and remove this workspace and unlink active member contexts.">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <p class="text-sm text-slate-600 max-w-xl">
                        Deleting <strong>{{ $workspace->name }}</strong> disables workspace access for all members immediately. Type the workspace name to confirm.
                    </p>

                    <x-button
                        type="button"
                        variant="danger"
                        x-data=""
                        x-on:click="$dispatch('open-modal', 'confirm-workspace-deletion')"
                    >
                        Delete Workspace
                    </x-button>
                </div>

                <x-modal name="confirm-workspace-deletion" :show="$errors->has('confirmation_name')">
                    <form method="POST" action="{{ route('workspaces.destroy', $workspace) }}" class="p-6 space-y-4">
                        @csrf
                        @method('DELETE')

                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">Delete "{{ $workspace->name }}"?</h3>
                            <p class="mt-1 text-sm text-slate-500">
                                Please type <strong class="text-slate-800">{{ $workspace->name }}</strong> below to confirm permanent workspace deletion.
                            </p>
                        </div>

                        <x-input
                            label="Workspace name confirmation"
                            name="confirmation_name"
                            placeholder="{{ $workspace->name }}"
                            required
                        />

                        <div class="flex justify-end gap-2.5 pt-2">
                            <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'confirm-workspace-deletion')">
                                Cancel
                            </x-button>
                            <x-button type="submit" variant="danger">
                                Delete Workspace
                            </x-button>
                        </div>
                    </form>
                </x-modal>
            </x-card>
        @endcan
    </div>
</x-app-layout>
