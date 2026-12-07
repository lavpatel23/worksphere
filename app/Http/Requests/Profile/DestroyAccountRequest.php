<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DestroyAccountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        if (! $this->user()?->hasPassword()) {
            return [];
        }

        return [
            'password' => ['required', 'current_password'],
        ];
    }

    /**
     * Ensure users transfer or delete owned workspaces before deleting their account.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->user()?->ownedWorkspaces()->exists()) {
                    $validator->errors()->add(
                        'password',
                        __('You must transfer ownership of or delete your owned workspaces before deleting your account.')
                    );
                }
            },
        ];
    }
}
