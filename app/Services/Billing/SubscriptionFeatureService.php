<?php

namespace App\Services\Billing;

use App\Exceptions\PlanLimitExceededException;
use App\Models\Attachment;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;

class SubscriptionFeatureService
{
    /**
     * Determine whether the workspace can create another project under its active plan.
     */
    public function canCreateProject(Workspace $workspace): bool
    {
        $maxProjects = $this->effectivePlan($workspace)->limit('max_projects');

        if ($maxProjects === null) {
            return true;
        }

        $currentCount = Project::query()->forWorkspace($workspace)->count();

        return $currentCount < $maxProjects;
    }

    public function ensureCanCreateProject(Workspace $workspace): void
    {
        if (! $this->canCreateProject($workspace)) {
            $plan = $this->effectivePlan($workspace);

            throw new PlanLimitExceededException(
                __("Your {$plan->name} plan allows up to {$plan->limit('max_projects')} projects. Upgrade your workspace plan to create more."),
                'plan',
            );
        }
    }

    /**
     * Determine whether the workspace can invite another team member (active members + pending invites).
     */
    public function canInviteMember(Workspace $workspace): bool
    {
        $maxMembers = $this->effectivePlan($workspace)->limit('max_members');

        if ($maxMembers === null) {
            return true;
        }

        $membersCount = $workspace->members()->count();
        $pendingInvitesCount = WorkspaceInvitation::query()
            ->forWorkspace($workspace)
            ->pending()
            ->where('expires_at', '>', now())
            ->count();

        return ($membersCount + $pendingInvitesCount) < $maxMembers;
    }

    public function ensureCanInviteMember(Workspace $workspace): void
    {
        if (! $this->canInviteMember($workspace)) {
            $plan = $this->effectivePlan($workspace);

            throw new PlanLimitExceededException(
                __("Your {$plan->name} plan allows up to {$plan->limit('max_members')} team members. Upgrade to invite additional teammates."),
                'email',
            );
        }
    }

    /**
     * Determine whether uploading an attachment of $incomingBytes stays within the workspace storage quota.
     */
    public function canUploadAttachment(Workspace $workspace, int $incomingBytes): bool
    {
        $maxStorageMb = $this->effectivePlan($workspace)->limit('max_storage_mb');

        if ($maxStorageMb === null) {
            return true;
        }

        $usedBytes = (int) Attachment::query()
            ->forWorkspace($workspace)
            ->sum('size_bytes');

        $limitBytes = $maxStorageMb * 1024 * 1024;

        return ($usedBytes + $incomingBytes) <= $limitBytes;
    }

    public function ensureCanUploadAttachment(Workspace $workspace, int $incomingBytes): void
    {
        if (! $this->canUploadAttachment($workspace, $incomingBytes)) {
            $plan = $this->effectivePlan($workspace);

            throw new PlanLimitExceededException(
                __("Uploading this file exceeds your {$plan->name} plan storage limit ({$plan->limit('max_storage_mb')} MB). Upgrade your workspace plan for more storage."),
                'file',
            );
        }
    }

    /**
     * Check whether a feature flag is enabled on the workspace's effective plan.
     */
    public function hasFeature(Workspace $workspace, string $feature): bool
    {
        return $this->effectivePlan($workspace)->hasFeature($feature);
    }

    /**
     * Compute current usage vs plan limits for display on the billing dashboard.
     *
     * @return array{
     *     plan: Plan,
     *     projects_used: int,
     *     projects_limit: ?int,
     *     members_used: int,
     *     members_limit: ?int,
     *     storage_used_bytes: int,
     *     storage_used_mb: float,
     *     storage_limit_mb: ?int
     * }
     */
    public function usageSummary(Workspace $workspace): array
    {
        $plan = $this->effectivePlan($workspace);
        $usedBytes = (int) Attachment::query()->forWorkspace($workspace)->sum('size_bytes');

        return [
            'plan' => $plan,
            'projects_used' => Project::query()->forWorkspace($workspace)->count(),
            'projects_limit' => $plan->limit('max_projects'),
            'members_used' => $workspace->members()->count(),
            'members_limit' => $plan->limit('max_members'),
            'storage_used_bytes' => $usedBytes,
            'storage_used_mb' => round($usedBytes / (1024 * 1024), 2),
            'storage_limit_mb' => $plan->limit('max_storage_mb'),
        ];
    }

    public function effectivePlan(Workspace $workspace): Plan
    {
        return $workspace->effectivePlan();
    }
}
