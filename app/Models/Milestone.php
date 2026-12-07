<?php

namespace App\Models;

use App\Enums\MilestoneStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\MilestoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'title',
    'description',
    'status',
    'start_date',
    'due_date',
    'allow_date_override',
])]
class Milestone extends Model
{
    use BelongsToWorkspace;

    /** @use HasFactory<MilestoneFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MilestoneStatus::class,
            'start_date' => 'date',
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'allow_date_override' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope query to overdue incomplete milestones.
     *
     * @param  Builder<Milestone>  $query
     * @return Builder<Milestone>
     */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', '!=', MilestoneStatus::Completed)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today());
    }

    /**
     * @return Attribute<int, never>
     */
    protected function progress(): Attribute
    {
        return Attribute::make(
            get: fn (): int => match ($this->status) {
                MilestoneStatus::Completed => 100,
                MilestoneStatus::InProgress => 50,
                MilestoneStatus::Pending => 0,
            },
        );
    }

    public function isCompleted(): bool
    {
        return $this->status === MilestoneStatus::Completed;
    }
}
