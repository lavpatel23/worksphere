<?php

namespace App\Livewire\Project;

use App\Enums\ProjectPriority;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\Workspace;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ProjectDirectory extends Component
{
    use WithPagination;

    #[Locked]
    public int $workspaceId;

    public string $search = '';

    public string $statusFilter = '';

    public string $priorityFilter = '';

    public string $archiveFilter = 'active';

    public string $sortBy = 'updated_at';

    public function mount(Workspace $workspace): void
    {
        Gate::authorize('viewAny', [Project::class, $workspace]);
        $this->workspaceId = $workspace->id;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPriorityFilter(): void
    {
        $this->resetPage();
    }

    public function updatedArchiveFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function workspace(): Workspace
    {
        return Workspace::query()->findOrFail($this->workspaceId);
    }

    #[Computed]
    public function projects(): LengthAwarePaginator
    {
        $allowedSorts = ['updated_at', 'created_at', 'name', 'end_date'];
        $sortColumn = in_array($this->sortBy, $allowedSorts, true) ? $this->sortBy : 'updated_at';

        return Project::query()
            ->forWorkspace($this->workspace)
            ->visibleTo(Auth::user(), $this->workspace)
            ->with(['projectManager', 'milestones', 'tasks'])
            ->withCount(['members', 'milestones'])
            ->search($this->search)
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->priorityFilter !== '', fn ($q) => $q->where('priority', $this->priorityFilter))
            ->when($this->archiveFilter === 'active', fn ($q) => $q->notArchived())
            ->when($this->archiveFilter === 'archived', fn ($q) => $q->archived())
            ->orderBy($sortColumn, $sortColumn === 'name' ? 'asc' : 'desc')
            ->paginate(9);
    }

    public function render(): View
    {
        return view('livewire.project.project-directory', [
            'statuses' => ProjectStatus::cases(),
            'priorities' => ProjectPriority::cases(),
        ]);
    }
}
