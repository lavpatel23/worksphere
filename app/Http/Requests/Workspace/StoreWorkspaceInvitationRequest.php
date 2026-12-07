<?php

namespace App\Http\Requests\Workspace;

use App\Enums\WorkspaceRole;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreWorkspaceInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Workspace|null $workspace */
        $workspace = $this->route('workspace');

        if ($workspace === null || $this->user() === null) {
            return false;
        }

        $role = WorkspaceRole::tryFrom((string) $this->input('role', ''));

        return Gate::forUser($this->user())->allows('create', [
            WorkspaceInvitation::class,
            $workspace,
            $role,
        ]);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email', ''))),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'role' => [
                'required',
                'string',
                Rule::in(array_map(fn (WorkspaceRole $role): string => $role->value, WorkspaceRole::assignableRoles())),
            ],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:30'],
        ];
    }
}
