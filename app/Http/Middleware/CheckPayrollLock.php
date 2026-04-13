<?php

namespace App\Http\Middleware;

use App\Models\PayrollBatch;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Carbon\Carbon;

class CheckPayrollLock
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();
        if (!$user) return $next($request);

        // Determine the date/month being modified
        $date = $request->attendance_date ?? $request->start_date ?? $request->filter_month_year ?? now()->toDateString();
        $monthYear = Carbon::parse($date)->format('F-Y');

        $isLocked = PayrollBatch::where('company_id', $user->company_id)
            ->where('month_year', $monthYear)
            ->where('status', 'locked')
            ->exists();

        if ($isLocked) {
            $message = "Actions for {$monthYear} are locked because payroll has been finalized.";
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 423);
            }
            return abort(423, $message);
        }

        return $next($request);
    }
}
