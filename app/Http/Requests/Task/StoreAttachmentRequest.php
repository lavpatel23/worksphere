<?php

namespace App\Http\Requests\Task;

use App\Models\Attachment;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

class StoreAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Task|Project|null $attachable */
        $attachable = $this->route('task') ?? $this->route('project');

        return $attachable !== null && ($this->user()?->can('create', [Attachment::class, $attachable]) ?? false);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:10240',
                'mimes:pdf,doc,docx,xls,xlsx,csv,txt,md,png,jpg,jpeg,webp,zip',
            ],
        ];
    }
}
