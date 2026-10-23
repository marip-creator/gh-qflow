<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles)
    {
        // If not logged in, or if the user's role isn't in the allowed list, block them
        if (!auth()->check() || !in_array(auth()->user()->role, $roles)) {
            abort(403, 'Forbidden: You do not have access to this page.');
        }

        return $next($request);
    }
}
