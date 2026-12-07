<?php

namespace App\Rules;

use App\Models\User;
use App\Models\Workspace;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class BelongsToWorkspaceMember implements ValidationRule
{
    public function __construct(
        private readonly Workspace $workspace,
    ) {}

    /**
     * Validate that the referenced user ID belongs to the target workspace.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $user = User::query()->find($value);

        if ($user === null || ! $this->workspace->hasMember($user)) {
            $fail(__('The selected user must be an active member of :workspace.', [
                'workspace' => $this->workspace->name,
            ]));
        }
    }
}
