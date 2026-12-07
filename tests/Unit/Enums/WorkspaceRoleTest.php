<?php

use App\Enums\WorkspaceRole;

test('workspace role hierarchy and capability helpers match RBAC rules', function (): void {
    expect(WorkspaceRole::Owner->isAtLeast(WorkspaceRole::Admin))->toBeTrue()
        ->and(WorkspaceRole::Admin->isAtLeast(WorkspaceRole::ProjectManager))->toBeTrue()
        ->and(WorkspaceRole::Member->isAtLeast(WorkspaceRole::Admin))->toBeFalse()
        ->and(WorkspaceRole::Owner->canManageBilling())->toBeTrue()
        ->and(WorkspaceRole::Admin->canManageBilling())->toBeFalse()
        ->and(WorkspaceRole::Admin->canManageMembers())->toBeTrue()
        ->and(WorkspaceRole::ProjectManager->canManageProjects())->toBeTrue()
        ->and(WorkspaceRole::ProjectManager->canManageSettings())->toBeFalse()
        ->and(WorkspaceRole::Member->canManageProjects())->toBeFalse()
        ->and(WorkspaceRole::assignableRoles())->not->toContain(WorkspaceRole::Owner);
});
