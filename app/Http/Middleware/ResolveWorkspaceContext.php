<?php

namespace App\Http\Middleware;

use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveWorkspaceContext
{
    public function __construct(
        private readonly WorkspaceContext $workspaceContext,
    ) {}

    /**
     * Resolve and authorize the active tenant workspace for the current request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $hasSession = $request->hasSession();
        $routeWorkspace = $request->route('workspace');

        if ($routeWorkspace instanceof Workspace) {
            $role = $user->workspaceRole($routeWorkspace);

            if ($role === null) {
                abort(403, __('You do not have access to this workspace.'));
            }

            if ($routeWorkspace->isSuspended()) {
                abort(403, __('This workspace is currently suspended.'));
            }

            $this->workspaceContext->set($routeWorkspace, $role);

            if (! $request->is('api/*') && (int) $user->current_workspace_id !== (int) $routeWorkspace->id) {
                $user->forceFill(['current_workspace_id' => $routeWorkspace->id])->saveQuietly();
            }

            if ($hasSession) {
                $request->session()->put('current_workspace_id', $routeWorkspace->id);
            }

            return $next($request);
        }

        $workspaceId = ($hasSession ? $request->session()->get('current_workspace_id') : null)
            ?? $user->current_workspace_id;
        $resolved = null;

        if ($workspaceId !== null) {
            $resolved = $user->workspaces()
                ->active()
                ->where('workspaces.id', $workspaceId)
                ->first();
        }

        if ($resolved === null) {
            $resolved = $user->workspaces()
                ->active()
                ->orderBy('workspaces.name')
                ->first();
        }

        if ($resolved !== null) {
            $this->workspaceContext->set($resolved, $resolved->membership->role);

            if ($hasSession) {
                $request->session()->put('current_workspace_id', $resolved->id);
            }

            if (! $request->is('api/*') && (int) $user->current_workspace_id !== (int) $resolved->id) {
                $user->forceFill(['current_workspace_id' => $resolved->id])->saveQuietly();
            }
        } else {
            $this->workspaceContext->clear();
            if ($hasSession) {
                $request->session()->forget('current_workspace_id');
            }
        }

        return $next($request);
    }
}
