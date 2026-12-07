<x-app-layout>
    <x-slot:title>Kanban — {{ $project->name }}</x-slot:title>
    <x-slot:header>{{ $workspace->name }} &middot; {{ $project->name }} &middot; Kanban</x-slot:header>

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <x-button href="{{ route('workspaces.projects.show', [$workspace, $project]) }}" variant="ghost" size="sm">
                    &larr; Project Overview
                </x-button>
                <h1 class="text-xl font-bold text-slate-900">Task Board</h1>
            </div>
        </div>

        <livewire:task.kanban-board :project="$project" />
    </div>
</x-app-layout>
