<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\TaskCommentController;
use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Controllers\Api\V1\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->middleware('throttle:api')
    ->group(function (): void {
        // Authentication
        Route::prefix('auth')->name('auth.')->group(function (): void {
            Route::post('/register', [AuthController::class, 'register'])->name('register');
            Route::post('/login', [AuthController::class, 'login'])->name('login');

            Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
                Route::get('/me', [AuthController::class, 'me'])->name('me');
                Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
            });
        });

        // Authenticated endpoints
        Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
            // User notifications
            Route::prefix('notifications')->name('notifications.')->group(function (): void {
                Route::get('/', [NotificationController::class, 'index'])->name('index');
                Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
                Route::post('/{notificationId}/read', [NotificationController::class, 'markAsRead'])->name('read');
            });

            // Workspaces
            Route::get('/workspaces', [WorkspaceController::class, 'index'])->name('workspaces.index');
            Route::post('/workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');

            // Tenant-scoped workspace resources
            Route::prefix('workspaces/{workspace:slug}')
                ->middleware('workspace')
                ->scopeBindings()
                ->group(function (): void {
                    Route::get('/', [WorkspaceController::class, 'show'])->name('workspaces.show');
                    Route::match(['put', 'patch'], '/', [WorkspaceController::class, 'update'])->name('workspaces.update');
                    Route::delete('/', [WorkspaceController::class, 'destroy'])->name('workspaces.destroy');

                    Route::get('/subscription', [WorkspaceController::class, 'subscriptionStatus'])
                        ->name('workspaces.subscription');

                    // Projects
                    Route::prefix('projects')->name('projects.')->group(function (): void {
                        Route::get('/', [ProjectController::class, 'index'])->name('index');
                        Route::post('/', [ProjectController::class, 'store'])->name('store');
                        Route::get('/{project:slug}', [ProjectController::class, 'show'])->name('show');
                        Route::match(['put', 'patch'], '/{project:slug}', [ProjectController::class, 'update'])->name('update');
                        Route::delete('/{project:slug}', [ProjectController::class, 'destroy'])->name('destroy');
                        Route::post('/{project:slug}/archive', [ProjectController::class, 'archive'])->name('archive');
                        Route::post('/{project:slug}/restore', [ProjectController::class, 'restore'])->name('restore');

                        // Tasks
                        Route::prefix('{project:slug}/tasks')->name('tasks.')->group(function (): void {
                            Route::get('/', [TaskController::class, 'index'])->name('index');
                            Route::post('/', [TaskController::class, 'store'])->name('store');
                            Route::get('/{task:uuid}', [TaskController::class, 'show'])->name('show');
                            Route::match(['put', 'patch'], '/{task:uuid}', [TaskController::class, 'update'])->name('update');
                            Route::patch('/{task:uuid}/status', [TaskController::class, 'updateStatus'])->name('status');
                            Route::delete('/{task:uuid}', [TaskController::class, 'destroy'])->name('destroy');

                            // Task Comments
                            Route::prefix('{task:uuid}/comments')->name('comments.')->group(function (): void {
                                Route::get('/', [TaskCommentController::class, 'index'])->name('index');
                                Route::post('/', [TaskCommentController::class, 'store'])->name('store');
                                Route::match(['put', 'patch'], '/{comment:uuid}', [TaskCommentController::class, 'update'])->name('update');
                                Route::delete('/{comment:uuid}', [TaskCommentController::class, 'destroy'])->name('destroy');
                            });
                        });
                    });
                });
        });
    });
