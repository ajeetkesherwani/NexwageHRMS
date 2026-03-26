<?php


namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CompanyMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check() || auth()->user()->role_users_id != 11 || auth()->user()->role_users_id != "11") {
            abort(403, 'Unauthorized');
        }

        return $next($request);
    }
}