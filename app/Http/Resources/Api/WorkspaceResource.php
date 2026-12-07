<?php

namespace App\Http\Resources\Api;

use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Workspace
 */
class WorkspaceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'status' => $this->status->value,
            'logo_url' => $this->logo_url,
            'owner_id' => $this->owner_id,
            'plan_slug' => $this->whenLoaded('plan', fn (): string => $this->plan?->slug ?? 'free'),
            'members_count' => $this->whenCounted('members'),
            'projects_count' => $this->whenCounted('projects'),
            'my_role' => $this->whenPivotLoaded('workspace_user', fn (): string => $this->membership->role->value),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
