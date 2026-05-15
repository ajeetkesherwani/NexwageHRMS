<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CompanyMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }
            return redirect()->route('login');
        }

        $request->merge(['resolved_company_id' => $user->company_id]);

        $routeCompanyId = $request->route('company_id');

        if ($routeCompanyId && (int) $routeCompanyId !== (int) $user->company_id) {
            if (!$user->hasRole('super-admin')) {
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => 'Access denied to this tenant.'], 403);
                }
                abort(403, 'Access denied to this tenant.');
            }
        }

        return $next($request);
    }
}
