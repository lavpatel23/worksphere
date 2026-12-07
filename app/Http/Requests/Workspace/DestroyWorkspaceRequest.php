<?php

namespace App\Http\Requests\Workspace;

use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DestroyWorkspaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Workspace|null $workspace */
        $workspace = $this->route('workspace');

        return $workspace !== null && ($this->user()?->can('delete', $workspace) ?? false);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'confirmation_name' => ['required', 'string'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Workspace|null $workspace */
                $workspace = $this->route('workspace');

                if ($workspace !== null && trim((string) $this->input('confirmation_name')) !== $workspace->name) {
                    $validator->errors()->add(
                        'confirmation_name',
                        __('Please type the exact workspace name ":name" to confirm deletion.', ['name' => $workspace->name])
                    );
                }
            },
        ];
    }
}
