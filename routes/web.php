<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\Billing\StripeWebhookController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Profile\ProfileController;
use App\Http\Controllers\Project\MilestoneController;
use App\Http\Controllers\Project\ProjectController;
use App\Http\Controllers\Project\ProjectMemberController;
use App\Http\Controllers\Task\AttachmentController;
use App\Http\Controllers\Task\TaskCommentController;
use App\Http\Controllers\Task\TaskController;
use App\Http\Controllers\Workspace\InvitationResponseController;
use App\Http\Controllers\Workspace\WorkspaceController;
use App\Http\Controllers\Workspace\WorkspaceInvitationController;
use App\Http\Controllers\Workspace\WorkspaceMemberController;
use App\Http\Controllers\Workspace\WorkspaceReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/pricing', [BillingController::class, 'publicPricing'])->name('pricing');

Route::post('/stripe/webhook', [StripeWebhookController::class, 'handleWebhook'])
    ->name('cashier.webhook');

Route::middleware(['auth', 'active', 'verified', 'workspace'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('workspaces')->name('workspaces.')->group(function (): void {
        Route::get('/', [WorkspaceController::class, 'index'])->name('index');
        Route::get('/create', [WorkspaceController::class, 'create'])->name('create');
        Route::post('/', [WorkspaceController::class, 'store'])->name('store');

        Route::prefix('{workspace}')->group(function (): void {
            Route::get('/', [WorkspaceController::class, 'show'])->name('show');
            Route::post('/switch', [WorkspaceController::class, 'switch'])->name('switch');
            Route::get('/reports', [WorkspaceReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/export', [WorkspaceReportController::class, 'exportPdf'])->name('reports.export');

            Route::get('/members', [WorkspaceMemberController::class, 'index'])->name('members.index');
            Route::post('/leave', [WorkspaceMemberController::class, 'leave'])->name('leave');

            Route::middleware('workspace.role:owner,admin')->group(function (): void {
                Route::get('/settings', [WorkspaceController::class, 'edit'])->name('edit');
                Route::patch('/settings', [WorkspaceController::class, 'update'])->name('update');
                Route::delete('/logo', [WorkspaceController::class, 'destroyLogo'])->name('logo.destroy');

                Route::patch('/members/{member}', [WorkspaceMemberController::class, 'update'])->name('members.update');
                Route::delete('/members/{member}', [WorkspaceMemberController::class, 'destroy'])->name('members.destroy');
            });

            Route::post('/invitations', [WorkspaceInvitationController::class, 'store'])->name('invitations.store');
            Route::post('/invitations/{invitation}/resend', [WorkspaceInvitationController::class, 'resend'])->name('invitations.resend');
            Route::delete('/invitations/{invitation}', [WorkspaceInvitationController::class, 'revoke'])->name('invitations.revoke');

            Route::scopeBindings()->prefix('projects')->name('projects.')->group(function (): void {
                Route::get('/', [ProjectController::class, 'index'])->name('index');
                Route::get('/create', [ProjectController::class, 'create'])->name('create');
                Route::post('/', [ProjectController::class, 'store'])->name('store');
                Route::get('/{project}', [ProjectController::class, 'show'])->name('show');
                Route::get('/{project}/edit', [ProjectController::class, 'edit'])->name('edit');
                Route::patch('/{project}', [ProjectController::class, 'update'])->name('update');
                Route::post('/{project}/archive', [ProjectController::class, 'archive'])->name('archive');
                Route::post('/{project}/restore', [ProjectController::class, 'restore'])->name('restore');
                Route::delete('/{project}', [ProjectController::class, 'destroy'])->name('destroy');

                Route::post('/{project}/members', [ProjectMemberController::class, 'store'])->name('members.store');
                Route::delete('/{project}/members/{member}', [ProjectMemberController::class, 'destroy'])->name('members.destroy');

                Route::post('/{project}/milestones', [MilestoneController::class, 'store'])->name('milestones.store');
                Route::patch('/{project}/milestones/{milestone}', [MilestoneController::class, 'update'])->name('milestones.update');
                Route::post('/{project}/milestones/{milestone}/toggle', [MilestoneController::class, 'toggle'])->name('milestones.toggle');
                Route::delete('/{project}/milestones/{milestone}', [MilestoneController::class, 'destroy'])->name('milestones.destroy');

                Route::post('/{project}/documents', [AttachmentController::class, 'storeOnProject'])->name('documents.store');

                Route::prefix('/{project}/tasks')->name('tasks.')->group(function (): void {
                    Route::get('/', [TaskController::class, 'index'])->name('index');
                    Route::get('/create', [TaskController::class, 'create'])->name('create');
                    Route::post('/', [TaskController::class, 'store'])->name('store');
                    Route::get('/{task}', [TaskController::class, 'show'])->name('show');
                    Route::get('/{task}/edit', [TaskController::class, 'edit'])->name('edit');
                    Route::patch('/{task}', [TaskController::class, 'update'])->name('update');
                    Route::patch('/{task}/status', [TaskController::class, 'updateStatus'])->name('status');
                    Route::delete('/{task}', [TaskController::class, 'destroy'])->name('destroy');

                    Route::post('/{task}/comments', [TaskCommentController::class, 'store'])->name('comments.store');
                    Route::patch('/{task}/comments/{comment}', [TaskCommentController::class, 'update'])->name('comments.update');
                    Route::delete('/{task}/comments/{comment}', [TaskCommentController::class, 'destroy'])->name('comments.destroy');

                    Route::post('/{task}/attachments', [AttachmentController::class, 'storeOnTask'])->name('attachments.store');
                });
            });

            Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');
            Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

            Route::middleware('workspace.role:owner')->group(function (): void {
                Route::post('/transfer-ownership', [WorkspaceController::class, 'transferOwnership'])->name('transfer-ownership');
                Route::delete('/', [WorkspaceController::class, 'destroy'])->name('destroy');

                Route::prefix('billing')->name('billing.')->group(function (): void {
                    Route::get('/', [BillingController::class, 'index'])->name('index');
                    Route::get('/pricing', [BillingController::class, 'pricing'])->name('pricing');
                    Route::post('/checkout', [BillingController::class, 'checkout'])->name('checkout');
                    Route::get('/success', [BillingController::class, 'success'])->name('success');
                    Route::get('/cancel', [BillingController::class, 'cancel'])->name('cancel');
                    Route::post('/swap', [BillingController::class, 'swap'])->name('swap');
                    Route::post('/cancel-subscription', [BillingController::class, 'cancelSubscription'])->name('cancel-subscription');
                    Route::post('/resume-subscription', [BillingController::class, 'resumeSubscription'])->name('resume-subscription');
                    Route::get('/portal', [BillingController::class, 'portal'])->name('portal');
                    Route::get('/invoices/{invoice}', [BillingController::class, 'downloadInvoice'])->name('invoices.download');
                });
            });
        });
    });
});

Route::middleware(['auth', 'active', 'verified', 'platform.admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/users', [AdminDashboardController::class, 'users'])->name('users.index');
        Route::post('/users/{user}/toggle-active', [AdminDashboardController::class, 'toggleUserActive'])->name('users.toggle-active');
        Route::get('/workspaces', [AdminDashboardController::class, 'workspaces'])->name('workspaces.index');
        Route::post('/workspaces/{workspace}/suspend', [AdminDashboardController::class, 'suspendWorkspace'])->name('workspaces.suspend');
        Route::post('/workspaces/{workspace}/reactivate', [AdminDashboardController::class, 'reactivateWorkspace'])->name('workspaces.reactivate');
        Route::get('/plans', [AdminDashboardController::class, 'plans'])->name('plans.index');
        Route::patch('/plans/{plan}', [AdminDashboardController::class, 'updatePlan'])->name('plans.update');
        Route::get('/webhooks', [AdminDashboardController::class, 'webhooks'])->name('webhooks.index');
    });

Route::middleware(['auth', 'active'])->prefix('notifications')->name('notifications.')->group(function (): void {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
    Route::post('/{notification}/read', [NotificationController::class, 'markAsRead'])->name('read');
});

Route::middleware(['auth', 'active'])->prefix('profile')->name('profile.')->group(function (): void {
    Route::get('/', [ProfileController::class, 'edit'])->name('edit');
    Route::patch('/', [ProfileController::class, 'update'])->name('update');
    Route::delete('/avatar', [ProfileController::class, 'destroyAvatar'])->name('avatar.destroy');
    Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password.update');
    Route::patch('/settings', [ProfileController::class, 'updateSettings'])->name('settings.update');
    Route::delete('/', [ProfileController::class, 'destroy'])->name('destroy');
});

Route::get('/invitations/{token}', [InvitationResponseController::class, 'show'])
    ->middleware('signed')
    ->name('invitations.show');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/invitations/{token}/accept', [InvitationResponseController::class, 'accept'])
        ->middleware('verified')
        ->name('invitations.accept');

    Route::post('/invitations/{token}/reject', [InvitationResponseController::class, 'reject'])
        ->name('invitations.reject');
});

require __DIR__.'/auth.php';
