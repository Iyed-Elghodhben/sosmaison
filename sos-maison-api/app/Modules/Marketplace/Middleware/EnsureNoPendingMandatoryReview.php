<?php

namespace App\Modules\Marketplace\Middleware;

use App\Modules\Marketplace\Services\ReviewService;
use Closure;
use Illuminate\Http\Request;

class EnsureNoPendingMandatoryReview
{
    public function __construct(private ReviewService $reviews)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        if ($this->reviews->hasPendingMandatoryReview($request->user()->id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'You must review your completed mission(s) before continuing.',
                'errors' => [],
            ], 409);
        }

        return $next($request);
    }
}
