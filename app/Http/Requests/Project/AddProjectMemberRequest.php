<?php

namespace App\Http\Requests\Project;

use App\Models\Project;
use App\Models\Workspace;
use App\Rules\BelongsToWorkspaceMember;
use Illuminate\Foundation\Http\FormRequest;

class AddProjectMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project|null $project */
        $project = $this->route('project');

        return $project !== null && ($this->user()?->can('manageMembers', $project) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Workspace $workspace */
        $workspace = $this->route('workspace');

        return [
            'user_id' => ['required', 'integer', new BelongsToWorkspaceMember($workspace)],
        ];
    }
}
