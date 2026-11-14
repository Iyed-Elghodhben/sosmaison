<?php

namespace App\Modules\Common\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role)
    {
        if (! $request->user() || $request->user()->role !== $role) {
            return response()->json([
                'status' => 'error',
                'message' => "This action is restricted to {$role} accounts.",
                'errors' => [],
            ], 403);
        }

        return $next($request);
    }
}
