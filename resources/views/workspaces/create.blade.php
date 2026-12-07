<x-app-layout>
    <x-slot:title>Create Workspace</x-slot:title>
    <x-slot:header>Create Workspace</x-slot:header>

    <div class="max-w-2xl">
        <x-card title="New Workspace" description="Set up an isolated company or team workspace. You will be assigned as the Workspace Owner.">
            <form method="POST" action="{{ route('workspaces.store') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <x-input
                    label="Workspace name"
                    name="name"
                    :value="old('name')"
                    placeholder="e.g., Acme Engineering"
                    required
                    autofocus
                />

                <x-textarea
                    label="Description"
                    name="description"
                    rows="3"
                    placeholder="What does this team or company build?"
                >{{ old('description') }}</x-textarea>

                <x-select label="Default workspace timezone" name="timezone" required>
                    @foreach ($timezones as $tz)
                        <option value="{{ $tz }}" @selected(old('timezone', $defaultTimezone) === $tz)>{{ $tz }}</option>
                    @endforeach
                </x-select>

                <div>
                    <label for="logo" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Workspace logo (optional)
                    </label>
                    <input
                        id="logo"
                        name="logo"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                    >
                    <p class="mt-1 text-xs text-slate-500">JPG, PNG, or WEBP up to 2 MB.</p>
                    <x-input-error :messages="$errors->get('logo')" class="mt-1.5" />
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                    <x-button href="{{ route('workspaces.index') }}" variant="secondary">
                        Cancel
                    </x-button>
                    <x-button type="submit">
                        Create Workspace
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
