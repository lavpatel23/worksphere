<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\CheckoutRequest;
use App\Http\Requests\Billing\SwapPlanRequest;
use App\Models\Plan;
use App\Models\Workspace;
use App\Services\Billing\BillingService;
use App\Services\Billing\SubscriptionFeatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __construct(
        private readonly BillingService $billingService,
        private readonly SubscriptionFeatureService $featureService,
    ) {}

    /**
     * Display the public or workspace-scoped pricing page.
     */
    public function publicPricing(): View
    {
        return view('billing.pricing', [
            'plans' => Plan::query()->active()->orderBy('sort_order')->get(),
            'workspace' => null,
            'currentPlan' => null,
            'subscription' => null,
        ]);
    }

    /**
     * Display the workspace-scoped pricing page with current plan comparison.
     */
    public function pricing(Workspace $workspace): View
    {
        Gate::authorize('manageBilling', $workspace);

        return view('billing.pricing', [
            'plans' => Plan::query()->active()->orderBy('sort_order')->get(),
            'workspace' => $workspace,
            'currentPlan' => $workspace->effectivePlan(),
            'subscription' => $workspace->subscription('default'),
        ]);
    }

    /**
     * Display the workspace billing, subscription lifecycle, usage, and invoice history page.
     */
    public function index(Workspace $workspace): View
    {
        Gate::authorize('manageBilling', $workspace);

        $workspace->loadMissing(['plan', 'subscriptions']);
        $subscription = $workspace->subscription('default');
        $usage = $this->featureService->usageSummary($workspace);
        $plans = Plan::query()->active()->orderBy('sort_order')->get();

        $invoices = ($workspace->hasStripeId() && filled(config('cashier.secret')))
            ? rescue(fn () => $workspace->invoices(), collect(), report: false)
            : collect();

        $billingEvents = $workspace->billingEvents()
            ->latest('created_at')
            ->limit(15)
            ->get();

        $currentInterval = 'monthly';
        if ($subscription !== null && $usage['plan']->stripe_annual_price_id === $subscription->stripe_price) {
            $currentInterval = 'annual';
        }

        return view('billing.index', [
            'workspace' => $workspace,
            'subscription' => $subscription,
            'usage' => $usage,
            'plans' => $plans,
            'invoices' => $invoices,
            'billingEvents' => $billingEvents,
            'currentInterval' => $currentInterval,
            'stripeConfigured' => filled(config('cashier.secret')),
        ]);
    }

    /**
     * Initiate a Stripe Checkout session for the selected server-validated plan.
     */
    public function checkout(CheckoutRequest $request, Workspace $workspace): mixed
    {
        $plan = Plan::query()->active()->where('slug', $request->validated('plan'))->firstOrFail();

        return $this->billingService->createCheckoutSession(
            $workspace,
            $plan,
            $request->validated('interval'),
            $request->user(),
        );
    }

    /**
     * Handle checkout return without prematurely activating paid features (webhooks are authoritative).
     */
    public function success(Workspace $workspace): RedirectResponse
    {
        Gate::authorize('manageBilling', $workspace);

        return redirect()
            ->route('workspaces.billing.index', $workspace)
            ->with('status', __('Checkout completed. Your subscription will sync automatically once Stripe confirms the payment webhook.'));
    }

    public function cancel(Workspace $workspace): RedirectResponse
    {
        Gate::authorize('manageBilling', $workspace);

        return redirect()
            ->route('workspaces.billing.pricing', $workspace)
            ->with('status', __('Checkout was cancelled. No charges were made.'));
    }

    /**
     * Upgrade or downgrade an existing Cashier subscription.
     */
    public function swap(SwapPlanRequest $request, Workspace $workspace): RedirectResponse
    {
        $plan = Plan::query()->active()->where('slug', $request->validated('plan'))->firstOrFail();

        $this->billingService->swapPlan(
            $workspace,
            $plan,
            $request->validated('interval'),
            $request->user(),
        );

        return redirect()
            ->route('workspaces.billing.index', $workspace)
            ->with('status', __('Subscription plan updated to :plan.', ['plan' => $plan->name]));
    }

    public function cancelSubscription(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->billingService->cancelSubscription($workspace, $request->user());

        return redirect()
            ->route('workspaces.billing.index', $workspace)
            ->with('status', __('Subscription cancelled. Access continues until the end of the billing period.'));
    }

    public function resumeSubscription(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->billingService->resumeSubscription($workspace, $request->user());

        return redirect()
            ->route('workspaces.billing.index', $workspace)
            ->with('status', __('Subscription resumed successfully.'));
    }

    /**
     * Redirect the workspace owner to Stripe's Customer Billing Portal to update payment methods.
     */
    public function portal(Workspace $workspace): RedirectResponse
    {
        Gate::authorize('manageBilling', $workspace);

        $this->billingService->ensureStripeCustomer($workspace);

        return $workspace->redirectToBillingPortal(route('workspaces.billing.index', $workspace));
    }

    /**
     * Download a workspace invoice PDF via Cashier.
     */
    public function downloadInvoice(Workspace $workspace, string $invoiceId): Response
    {
        Gate::authorize('manageBilling', $workspace);

        return $workspace->downloadInvoice($invoiceId, [
            'vendor' => 'WorkSphere',
            'product' => "{$workspace->name} Workspace Subscription",
        ]);
    }
}
