<?php

namespace App\Livewire\Project;

use App\Enums\MilestoneStatus;
use App\Models\Milestone;
use App\Models\Project;
use App\Services\Project\MilestoneService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProjectMilestonesPanel extends Component
{
    #[Locked]
    public int $projectId;

    public bool $showCreateForm = false;

    public string $title = '';

    public string $description = '';

    public string $status = 'pending';

    public string $start_date = '';

    public string $due_date = '';

    public bool $allow_date_override = false;

    public function mount(Project $project): void
    {
        $project->loadMissing('workspace');
        Gate::authorize('view', $project);
        $this->projectId = $project->id;
    }

    #[Computed]
    public function project(): Project
    {
        return Project::query()
            ->with(['workspace', 'milestones'])
            ->findOrFail($this->projectId);
    }

    /**
     * @return Collection<int, Milestone>
     */
    #[Computed]
    public function milestones(): Collection
    {
        return $this->project
            ->milestones()
            ->with(['project.workspace', 'tasks'])
            ->orderByRaw('due_date IS NULL, due_date ASC')
            ->orderBy('created_at')
            ->get();
    }

    public function createMilestone(MilestoneService $milestoneService): void
    {
        $project = $this->project;
        Gate::authorize('update', $project);

        $validated = $this->validate([
            'title' => ['required', 'string', 'min:2', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::enum(MilestoneStatus::class)],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'allow_date_override' => ['boolean'],
        ]);

        $milestoneService->createMilestone($project, Auth::user(), [
            ...$validated,
            'start_date' => $validated['start_date'] ?: null,
            'due_date' => $validated['due_date'] ?: null,
        ]);

        $this->reset(['title', 'description', 'start_date', 'due_date', 'allow_date_override', 'showCreateForm']);
        $this->status = MilestoneStatus::Pending->value;
        unset($this->milestones, $this->project);

        $this->dispatch('toast', type: 'success', message: __('Milestone created.'));
    }

    public function toggleCompletion(int $milestoneId, MilestoneService $milestoneService): void
    {
        $milestone = Milestone::query()
            ->where('project_id', $this->projectId)
            ->findOrFail($milestoneId);

        Gate::authorize('update', $milestone);

        $milestoneService->toggleCompletion($milestone);
        unset($this->milestones, $this->project);

        $this->dispatch('toast', type: 'success', message: __('Milestone status updated.'));
    }

    public function deleteMilestone(int $milestoneId, MilestoneService $milestoneService): void
    {
        $milestone = Milestone::query()
            ->where('project_id', $this->projectId)
            ->findOrFail($milestoneId);

        Gate::authorize('delete', $milestone);

        $milestoneService->deleteMilestone($milestone);
        unset($this->milestones, $this->project);

        $this->dispatch('toast', type: 'success', message: __('Milestone deleted.'));
    }

    public function render(): View
    {
        return view('livewire.project.project-milestones-panel', [
            'statuses' => MilestoneStatus::cases(),
        ]);
    }
}
