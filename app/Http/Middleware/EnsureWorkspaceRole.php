<?php

namespace App\Http\Middleware;

use App\Enums\WorkspaceRole;
use App\Support\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspaceRole
{
    public function __construct(
        private readonly WorkspaceContext $workspaceContext,
    ) {}

    /**
     * Verify the authenticated user holds at least one of the required workspace roles.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $currentRole = $this->workspaceContext->role();

        if ($currentRole === null) {
            abort(403, __('No active workspace context found.'));
        }

        $allowedRoles = array_map(
            fn (string $role): WorkspaceRole => WorkspaceRole::from($role),
            $roles
        );

        if (! in_array($currentRole, $allowedRoles, true)) {
            abort(403, __('You do not have permission to perform this action in this workspace.'));
        }

        return $next($request);
    }
}
