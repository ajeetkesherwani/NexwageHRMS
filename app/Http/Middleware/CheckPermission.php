<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, $permission): Response
    {
        $user = auth()->user();

        if (!$user) {
            return $this->unauthorized($request);
        }

        // 1. Check if user has permission (assuming Spatie or similar logic exists on User model)
        // If not, we check if the user's role has the permission in the pivot table we saw earlier.
        
        $hasPermission = \DB::table('role_has_permissions')
            ->join('roles', 'role_has_permissions.role_id', '=', 'roles.id')
            ->join('permissions', 'role_has_permissions.permission_id', '=', 'permissions.id')
            ->where('roles.id', $user->role_users_id)
            ->where('permissions.name', $permission)
            ->exists();

        if (!$hasPermission) {
            return $this->unauthorized($request, 'You do not have permission: ' . $permission);
        }

        return $next($request);
    }

    protected function unauthorized($request, $message = 'Access Denied')
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }
        return abort(403, $message);
    }
}
