<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Carbon\Carbon;

class CheckPayrollSubscription
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();
        if (!$user) {
            return $next($request);
        }

        $company = $user->company;
        if (!$company) {
             return $next($request);
        }

        // 1. Check if Payroll feature is enabled for this company
        if (!$company->payroll_enabled || !\App\Services\SubscriptionService::hasModule($company->id, 'payroll')) {
            return $this->forbiddenResponse($request, 'Payroll module is not enabled for your company subscription.');
        }

        // 2. Check Subscription Expiry
        if ($company->subscription_expiry && Carbon::parse($company->subscription_expiry)->isPast()) {
            return $this->forbiddenResponse($request, 'Your subscription has expired. Please renew to access Payroll features.');
        }

        return $next($request);
    }

    protected function forbiddenResponse($request, $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }
        return abort(403, $message);
    }
}
