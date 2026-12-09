<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdminRole
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->rol !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para modificar eventos.',
            ], 403);
        }

        return $next($request);
    }
}
