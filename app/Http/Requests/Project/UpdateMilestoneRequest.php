<?php

namespace App\Http\Requests\Project;

use App\Enums\MilestoneStatus;
use App\Models\Milestone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMilestoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Milestone|null $milestone */
        $milestone = $this->route('milestone');

        return $milestone !== null && ($this->user()?->can('update', $milestone) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::enum(MilestoneStatus::class)],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'allow_date_override' => ['nullable', 'boolean'],
        ];
    }
}
