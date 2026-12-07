<?php

namespace App\Http\Requests\Profile;

use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountSettingsRequest extends FormRequest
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
        return [
            'timezone' => ['required', 'string', Rule::in(DateTimeZone::listIdentifiers())],
            'email_notifications' => ['nullable', 'boolean'],
            'security_alerts' => ['nullable', 'boolean'],
            'product_updates' => ['nullable', 'boolean'],
        ];
    }
}
