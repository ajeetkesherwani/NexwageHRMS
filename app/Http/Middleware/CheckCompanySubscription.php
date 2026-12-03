<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckCompanySubscription
{
    /**
     * Validate that the authenticated company/branch user's subscription has not expired.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();
        if (!$user || (int) $user->role_users_id === 1) {
            return $next($request);
        }

        if ($request->routeIs('logout', 'login')) {
            return $next($request);
        }

        $company = $user->company;
        if (!$company) {
            return $next($request);
        }

        if (!$company->is_active) {
            return $this->blocked($request, __('Your company account is currently inactive. Please contact the administrator.'));
        }

        if ($company->subscription_expiry && Carbon::parse($company->subscription_expiry)->endOfDay()->isPast()) {
            return $this->blocked($request, __('Your company subscription expired on :date. Please renew to continue accessing the HRMS portal.', [
                'date' => Carbon::parse($company->subscription_expiry)->format('d M Y'),
            ]));
        }

        // Module access control based on company's active plan / custom modules
        $routeModules = [
            'payroll*' => 'payroll',
            'project-management/projects*' => 'project',
            'project-management/tasks*' => 'task',
            'timesheet/attendances*' => 'attendance',
            'timesheet/date-wise-attendances*' => 'attendance',
            'timesheet/monthly-attendances*' => 'attendance',
            'timesheet/update-attendances*' => 'attendance',
            'timesheet/overtime-requests*' => 'attendance',
            'timesheet/leaves*' => 'leave',
            'timesheet/holidays*' => 'leave',
            'tickets*' => 'tickets',
            'report*' => 'reports',
            'hr/onboarding*' => 'onboarding',
            'hr/form16*' => 'onboarding',
            'hr/performance*' => 'performance',
            'performance*' => 'performance',
            'hr/compliance*' => 'compliance',
        ];

        foreach ($routeModules as $pattern => $module) {
            if ($request->is($pattern) && !\App\Services\SubscriptionService::hasModule($company->id, $module)) {
                return $this->blocked($request, __('The :module module is not included in your current subscription plan.', ['module' => ucfirst(str_replace('_', ' ', $module))]));
            }
        }

        return $next($request);
    }

    protected function blocked(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        return response()->view('errors.subscription_expired', ['message' => $message], 403);
    }
}
