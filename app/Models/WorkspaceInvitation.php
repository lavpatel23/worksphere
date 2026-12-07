<?php

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Enums\WorkspaceRole;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\WorkspaceInvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'email',
    'role',
    'expires_at',
])]
class WorkspaceInvitation extends Model
{
    use BelongsToWorkspace;

    /** @use HasFactory<WorkspaceInvitationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => WorkspaceRole::class,
            'status' => InvitationStatus::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'rejected_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by_user_id');
    }

    /**
     * Scope query to pending invitations.
     *
     * @param  Builder<WorkspaceInvitation>  $query
     * @return Builder<WorkspaceInvitation>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', InvitationStatus::Pending);
    }

    /**
     * Scope query to pending invitations that have passed their expiry timestamp.
     *
     * @param  Builder<WorkspaceInvitation>  $query
     * @return Builder<WorkspaceInvitation>
     */
    public function scopeExpiredPending(Builder $query): Builder
    {
        return $query->where('status', InvitationStatus::Pending)
            ->where('expires_at', '<=', now());
    }

    /**
     * Scope query to invitations sent to a specific normalized email address.
     *
     * @param  Builder<WorkspaceInvitation>  $query
     * @return Builder<WorkspaceInvitation>
     */
    public function scopeForEmail(Builder $query, string $email): Builder
    {
        return $query->where('email', strtolower(trim($email)));
    }

    public function isPending(): bool
    {
        return $this->status === InvitationStatus::Pending;
    }

    public function isExpired(): bool
    {
        return $this->status === InvitationStatus::Expired
            || ($this->expires_at !== null && $this->expires_at->isPast());
    }

    public function isActionable(): bool
    {
        return $this->isPending() && ! $this->isExpired();
    }

    /**
     * Generate a cryptographically random plaintext token and its SHA-256 hash.
     *
     * @return array{plain: string, hash: string}
     */
    public static function generateTokenPair(): array
    {
        $plain = Str::random(64);

        return [
            'plain' => $plain,
            'hash' => hash('sha256', $plain),
        ];
    }
}
