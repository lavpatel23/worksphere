<x-app-layout>
    <x-slot:title>Projects — {{ $workspace->name }}</x-slot:title>
    <x-slot:header>{{ $workspace->name }} &middot; Projects</x-slot:header>

    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Projects</h1>
                <p class="text-sm text-slate-500">Manage initiatives, timelines, milestones, and project teams inside {{ $workspace->name }}.</p>
            </div>

            @can('create', [\App\Models\Project::class, $workspace])
                <x-button href="{{ route('workspaces.projects.create', $workspace) }}">
                    + New Project
                </x-button>
            @endcan
        </div>

        <livewire:project.project-directory :workspace="$workspace" />
    </div>
</x-app-layout>
