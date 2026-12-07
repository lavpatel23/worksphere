<?php

namespace App\Console\Commands;

use App\Services\Workspace\WorkspaceInvitationService;
use Illuminate\Console\Command;

class ExpireWorkspaceInvitations extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'worksphere:expire-invitations';

    /**
     * The console command description.
     */
    protected $description = 'Mark pending workspace invitations past their expiration date as expired';

    /**
     * Execute the console command.
     */
    public function handle(WorkspaceInvitationService $invitationService): int
    {
        $expiredCount = $invitationService->expirePendingInvitations();

        $this->info("Expired {$expiredCount} overdue workspace invitation(s).");

        return self::SUCCESS;
    }
}
