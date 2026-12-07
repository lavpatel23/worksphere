<?php

namespace App\Enums;

enum WorkspaceRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case ProjectManager = 'project_manager';
    case Member = 'member';

    /**
     * Human-readable label for UI display.
     */
    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::ProjectManager => 'Project Manager',
            self::Member => 'Member',
        };
    }

    /**
     * Badge color variant for UI components.
     */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::Owner => 'brand',
            self::Admin => 'success',
            self::ProjectManager => 'warning',
            self::Member => 'neutral',
        };
    }

    /**
     * Numeric privilege rank for hierarchical role checks.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Owner => 40,
            self::Admin => 30,
            self::ProjectManager => 20,
            self::Member => 10,
        };
    }

    /**
     * Determine whether this role is at least as privileged as the target role.
     */
    public function isAtLeast(self $role): bool
    {
        return $this->rank() >= $role->rank();
    }

    /**
     * Roles that can be assigned directly via member management (excluding Owner).
     *
     * @return array<int, self>
     */
    public static function assignableRoles(): array
    {
        return [
            self::Admin,
            self::ProjectManager,
            self::Member,
        ];
    }

    public function canManageBilling(): bool
    {
        return $this === self::Owner;
    }

    public function canDeleteWorkspace(): bool
    {
        return $this === self::Owner;
    }

    public function canManageSettings(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }

    public function canManageMembers(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }

    public function canManageProjects(): bool
    {
        return in_array($this, [self::Owner, self::Admin, self::ProjectManager], true);
    }
}
