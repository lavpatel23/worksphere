<?php

namespace App\Http\Requests\Billing;

use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SwapPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Workspace|null $workspace */
        $workspace = $this->route('workspace');

        return $workspace !== null && ($this->user()?->can('manageBilling', $workspace) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'plan' => ['required', 'string', Rule::exists('plans', 'slug')->where('is_active', true)],
            'interval' => ['required', 'string', Rule::in(['monthly', 'annual'])],
        ];
    }
}
