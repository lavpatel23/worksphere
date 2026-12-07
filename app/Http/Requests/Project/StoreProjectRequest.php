<?php

namespace App\Http\Requests\Project;

use App\Enums\ProjectPriority;
use App\Enums\ProjectProgressMethod;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Models\Project;
use App\Models\Workspace;
use App\Rules\BelongsToWorkspaceMember;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Workspace|null $workspace */
        $workspace = $this->route('workspace');

        return $workspace !== null
            && ($this->user()?->can('create', [Project::class, $workspace]) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'code' => $this->filled('code') ? strtoupper(trim((string) $this->input('code'))) : null,
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
            'project_manager_id' => $this->filled('project_manager_id') ? $this->input('project_manager_id') : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Workspace $workspace */
        $workspace = $this->route('workspace');

        return [
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'code' => ['nullable', 'string', 'max:20', 'alpha_dash'],
            'description' => ['nullable', 'string', 'max:5000'],
            'project_manager_id' => ['nullable', 'integer', new BelongsToWorkspaceMember($workspace)],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'priority' => ['required', Rule::enum(ProjectPriority::class)],
            'visibility' => ['required', Rule::enum(ProjectVisibility::class)],
            'progress_method' => ['required', Rule::enum(ProjectProgressMethod::class)],
            'manual_progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }
}
