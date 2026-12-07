<?php

namespace App\Livewire\Search;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $query = '';

    #[Computed]
    public function activeWorkspace(): ?Workspace
    {
        $context = app(WorkspaceContext::class);

        if ($context->hasWorkspace()) {
            return $context->get();
        }

        $workspaceId = session('current_workspace_id') ?? Auth::user()?->current_workspace_id;

        if ($workspaceId === null || Auth::user() === null) {
            return null;
        }

        return Auth::user()->workspaces()->active()->where('workspaces.id', $workspaceId)->first();
    }

    /**
     * Search strictly inside the authenticated user's active workspace while respecting visibility rules.
     *
     * @return array{
     *     projects: Collection<int, Project>,
     *     tasks: Collection<int, Task>,
     *     members: Collection<int, User>
     * }
     */
    #[Computed]
    public function results(): array
    {
        $term = trim($this->query);
        $workspace = $this->activeWorkspace;

        if ($workspace === null || strlen($term) < 2) {
            return [
                'projects' => collect(),
                'tasks' => collect(),
                'members' => collect(),
            ];
        }

        $user = Auth::user();

        $projects = Project::query()
            ->forWorkspace($workspace)
            ->visibleTo($user, $workspace)
            ->search($term)
            ->limit(5)
            ->get();

        $visibleProjectIds = Project::query()
            ->forWorkspace($workspace)
            ->visibleTo($user, $workspace)
            ->pluck('id');

        $tasks = Task::query()
            ->forWorkspace($workspace)
            ->whereIn('project_id', $visibleProjectIds)
            ->with('project')
            ->search($term)
            ->limit(6)
            ->get();

        $members = $workspace->members()
            ->where(function ($q) use ($term): void {
                $q->where('users.name', 'like', "%{$term}%")
                    ->orWhere('users.email', 'like', "%{$term}%");
            })
            ->limit(5)
            ->get();

        return [
            'projects' => $projects,
            'tasks' => $tasks,
            'members' => $members,
        ];
    }

    public function render(): View
    {
        return view('livewire.search.global-search');
    }
}
