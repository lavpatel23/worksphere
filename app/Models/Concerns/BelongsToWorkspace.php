<?php

namespace App\Models\Concerns;

use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToWorkspace
{
    /**
     * Boot the trait to automatically assign workspace_id when creating tenant-owned models.
     */
    protected static function bootBelongsToWorkspace(): void
    {
        static::creating(function (Model $model): void {
            if ($model->getAttribute('workspace_id') === null) {
                $contextWorkspaceId = app(WorkspaceContext::class)->id();

                if ($contextWorkspaceId !== null) {
                    $model->setAttribute('workspace_id', $contextWorkspaceId);
                }
            }
        });
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Restrict the query to records owned by the given workspace.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForWorkspace(Builder $query, Workspace|int $workspace): Builder
    {
        $workspaceId = $workspace instanceof Workspace ? $workspace->id : $workspace;

        return $query->where($this->qualifyColumn('workspace_id'), $workspaceId);
    }
}
