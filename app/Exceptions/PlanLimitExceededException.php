<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PlanLimitExceededException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $limitKey = 'plan',
    ) {
        parent::__construct($message);
    }

    /**
     * Render a consistent response for both JSON APIs and Blade web requests.
     */
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => $this->getMessage(),
                'limit' => $this->limitKey,
            ], 403);
        }

        return back()
            ->withInput()
            ->withErrors([$this->limitKey => $this->getMessage()]);
    }
}
