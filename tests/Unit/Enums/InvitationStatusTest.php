<?php

use App\Enums\InvitationStatus;

test('invitation status helpers reflect actionable state correctly', function (): void {
    expect(InvitationStatus::Pending->isActionable())->toBeTrue()
        ->and(InvitationStatus::Accepted->isActionable())->toBeFalse()
        ->and(InvitationStatus::Rejected->isActionable())->toBeFalse()
        ->and(InvitationStatus::Expired->isActionable())->toBeFalse()
        ->and(InvitationStatus::Revoked->isActionable())->toBeFalse()
        ->and(InvitationStatus::Pending->label())->toBe('Pending');
});
