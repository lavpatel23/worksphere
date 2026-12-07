<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WorkspaceStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BillingEvent;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Analytics\PlatformAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly PlatformAnalyticsService $analyticsService,
    ) {}

    public function index(): View
    {
        $metrics = $this->analyticsService->metrics();

        $recentBillingEvents = BillingEvent::query()
            ->with('workspace')
            ->latest('created_at')
            ->limit(10)
            ->get();

        $recentUsers = User::query()
            ->latest('created_at')
            ->limit(8)
            ->get();

        $platformActivity = ActivityLog::query()
            ->with(['actor', 'workspace'])
            ->latest('created_at')
            ->limit(12)
            ->get();

        return view('admin.dashboard', [
            'metrics' => $metrics,
            'recentBillingEvents' => $recentBillingEvents,
            'recentUsers' => $recentUsers,
            'platformActivity' => $platformActivity,
        ]);
    }

    public function users(Request $request): View
    {
        $search = trim($request->string('search')->toString());

        $users = User::query()
            ->withCount('workspaces')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'search' => $search,
        ]);
    }

    public function toggleUserActive(Request $request, User $user): RedirectResponse
    {
        if ((int) $user->id === (int) $request->user()->id) {
            return back()->withErrors(['user' => __('You cannot suspend your own administrator account.')]);
        }

        $user->forceFill(['is_active' => ! $user->is_active])->save();
        $this->analyticsService->forgetCache();

        $label = $user->is_active ? 'reactivated' : 'suspended';

        return back()->with('status', __("User {$user->name} has been {$label}."));
    }

    public function workspaces(Request $request): View
    {
        $search = trim($request->string('search')->toString());

        $workspaces = Workspace::query()
            ->with(['owner', 'plan', 'subscriptions'])
            ->withCount('members')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.workspaces', [
            'workspaces' => $workspaces,
            'search' => $search,
        ]);
    }

    public function suspendWorkspace(Workspace $workspace): RedirectResponse
    {
        $workspace->forceFill(['status' => WorkspaceStatus::Suspended])->save();
        $this->analyticsService->forgetCache();

        return back()->with('status', __("Workspace \"{$workspace->name}\" has been suspended."));
    }

    public function reactivateWorkspace(Workspace $workspace): RedirectResponse
    {
        $workspace->forceFill(['status' => WorkspaceStatus::Active])->save();
        $this->analyticsService->forgetCache();

        return back()->with('status', __("Workspace \"{$workspace->name}\" has been reactivated."));
    }

    public function plans(): View
    {
        return view('admin.plans', [
            'plans' => Plan::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function updatePlan(Request $request, Plan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'monthly_price_cents' => ['required', 'integer', 'min:0'],
            'annual_price_cents' => ['required', 'integer', 'min:0'],
            'max_projects' => ['nullable', 'integer', 'min:1'],
            'max_members' => ['nullable', 'integer', 'min:1'],
            'max_storage_mb' => ['nullable', 'integer', 'min:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $limits = $plan->limits;
        $limits['max_projects'] = $validated['max_projects'] !== null ? (int) $validated['max_projects'] : null;
        $limits['max_members'] = $validated['max_members'] !== null ? (int) $validated['max_members'] : null;
        $limits['max_storage_mb'] = $validated['max_storage_mb'] !== null ? (int) $validated['max_storage_mb'] : null;

        $plan->forceFill([
            'monthly_price_cents' => (int) $validated['monthly_price_cents'],
            'annual_price_cents' => (int) $validated['annual_price_cents'],
            'limits' => $limits,
            'is_active' => $request->boolean('is_active'),
        ])->save();

        $this->analyticsService->forgetCache();

        return back()->with('status', __("Plan \"{$plan->name}\" limits and pricing updated."));
    }

    public function webhooks(Request $request): View
    {
        $statusFilter = $request->string('status')->toString();

        $events = BillingEvent::query()
            ->with('workspace')
            ->when($statusFilter !== '', fn ($query) => $query->where('status', $statusFilter))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.webhooks', [
            'events' => $events,
            'statusFilter' => $statusFilter,
        ]);
    }
}
