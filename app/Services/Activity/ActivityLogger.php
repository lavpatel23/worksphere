<?php

namespace App\Services\Activity;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * Record a workspace-scoped audit activity entry.
     *
     * @param  array<string, mixed>  $properties
     */
    public function log(
        int $workspaceId,
        ?User $actor,
        Model $subject,
        string $event,
        string $description,
        array $properties = [],
    ): ActivityLog {
        $log = new ActivityLog;

        $log->forceFill([
            'workspace_id' => $workspaceId,
            'user_id' => $actor?->id,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'event' => $event,
            'description' => $description,
            'properties' => $properties === [] ? null : $properties,
            'created_at' => now(),
        ])->save();

        return $log;
    }
}
