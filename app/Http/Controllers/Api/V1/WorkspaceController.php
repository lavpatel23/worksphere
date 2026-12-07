<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\StoreWorkspaceRequest;
use App\Http\Requests\Workspace\UpdateWorkspaceRequest;
use App\Http\Resources\Api\SubscriptionStatusResource;
use App\Http\Resources\Api\WorkspaceResource;
use App\Models\Workspace;
use App\Services\Workspace\WorkspaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class WorkspaceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Workspace::class);

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $workspaces = $request->user()
            ->workspaces()
            ->with('plan')
            ->withCount(['members', 'projects'])
            ->latest('workspaces.created_at')
            ->paginate($perPage);

        return WorkspaceResource::collection($workspaces);
    }

    public function store(StoreWorkspaceRequest $request, WorkspaceService $workspaceService): JsonResponse
    {
        $workspace = $workspaceService->createWorkspace(
            owner: $request->user(),
            data: $request->validated(),
            logo: $request->file('logo'),
        );

        $workspace->load('plan')->loadCount(['members', 'projects']);

        return response()->json([
            'message' => 'Workspace created successfully.',
            'data' => WorkspaceResource::make($workspace),
        ], 201);
    }

    public function show(Workspace $workspace): JsonResponse
    {
        Gate::authorize('view', $workspace);

        $workspace->load('plan')->loadCount(['members', 'projects']);

        return response()->json([
            'data' => WorkspaceResource::make($workspace),
        ]);
    }

    public function update(
        UpdateWorkspaceRequest $request,
        Workspace $workspace,
        WorkspaceService $workspaceService,
    ): JsonResponse {
        $updated = $workspaceService->updateWorkspace(
            workspace: $workspace,
            data: $request->validated(),
            logo: $request->file('logo'),
        );

        $updated->load('plan')->loadCount(['members', 'projects']);

        return response()->json([
            'message' => 'Workspace updated successfully.',
            'data' => WorkspaceResource::make($updated),
        ]);
    }

    public function destroy(Request $request, Workspace $workspace, WorkspaceService $workspaceService): JsonResponse
    {
        Gate::authorize('delete', $workspace);

        $workspaceService->deleteWorkspace($workspace, $request->user());

        return response()->json([
            'message' => 'Workspace deleted successfully.',
        ]);
    }

    public function subscriptionStatus(Workspace $workspace): JsonResponse
    {
        Gate::authorize('manageBilling', $workspace);

        $workspace->load(['plan', 'subscriptions']);

        return response()->json([
            'data' => SubscriptionStatusResource::make($workspace),
        ]);
    }
}
