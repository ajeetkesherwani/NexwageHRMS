<?php

namespace App\Http\Middleware;

use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Support\Facades\Auth;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  $guard
     * @return mixed
     */
    public function handle($request, Closure $next, $guard = null)
    {
		if (Auth::guard($guard)->check()) {
			$roleId = (int) $request->user()->role_users_id;
			if ($roleId === 1)
			{
				return redirect('/admin/dashboard');
			}
			elseif ($roleId === 11)
			{
				return redirect('/company/dashboard');
			}
			elseif ($roleId === 3)
			{
				return redirect('/client/dashboard');
			}
			else
			{
				return redirect('/employee/dashboard');
			}
		}
		return $next($request);
    }
}
