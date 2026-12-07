<?php

namespace App\Http\Controllers\Workspace;

use App\Enums\WorkspaceRole;
use App\Http\Controllers\Controller;
use App\Models\Workspace;
use App\Services\Analytics\WorkspaceAnalyticsService;
use App\Services\Billing\SubscriptionFeatureService;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WorkspaceReportController extends Controller
{
    public function __construct(
        private readonly WorkspaceAnalyticsService $analyticsService,
        private readonly SubscriptionFeatureService $featureService,
    ) {}

    /**
     * Display the workspace analytics & reports dashboard with Chart.js visualizations.
     */
    public function index(Request $request, Workspace $workspace): View
    {
        Gate::authorize('view', $workspace);

        $role = $request->user()->workspaceRole($workspace);
        if (! in_array($role, [WorkspaceRole::Owner, WorkspaceRole::Admin, WorkspaceRole::ProjectManager], true)) {
            abort(403, __('Only Owners, Admins, and Project Managers can view workspace reports.'));
        }

        $metrics = $this->analyticsService->metrics($workspace);
        $deadlines = $this->analyticsService->upcomingDeadlines($workspace);
        $recentActivity = $this->analyticsService->recentActivity($workspace);

        return view('reports.workspace', [
            'workspace' => $workspace,
            'metrics' => $metrics,
            'deadlines' => $deadlines,
            'recentActivity' => $recentActivity,
            'hasAdvancedReports' => $this->featureService->hasFeature($workspace, 'advanced_reports'),
            'hasAdvancedAnalytics' => $this->featureService->hasFeature($workspace, 'advanced_analytics'),
        ]);
    }

    /**
     * Export a downloadable PDF summary report of workspace progress and deadlines.
     */
    public function exportPdf(Request $request, Workspace $workspace): Response
    {
        Gate::authorize('view', $workspace);

        $role = $request->user()->workspaceRole($workspace);
        if (! in_array($role, [WorkspaceRole::Owner, WorkspaceRole::Admin, WorkspaceRole::ProjectManager], true)) {
            abort(403);
        }

        $metrics = $this->analyticsService->metrics($workspace);
        $deadlines = $this->analyticsService->upcomingDeadlines($workspace);

        $html = view('reports.workspace-pdf', [
            'workspace' => $workspace,
            'metrics' => $metrics,
            'deadlines' => $deadlines,
            'generatedAt' => now()->timezone($workspace->effectiveSettings()['timezone']),
        ])->render();

        $dompdf = new Dompdf;
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$workspace->slug}-report.pdf\"",
        ]);
    }
}
