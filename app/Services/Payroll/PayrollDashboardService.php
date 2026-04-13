<?php

namespace App\Services\Payroll;

use App\Models\PayrollBatchItem;
use Illuminate\Support\Facades\DB;

class PayrollDashboardService
{
    /**
     * Get Monthly Analytics for a company (with Redis Caching)
     */
    public function getAnalytics($companyId, $monthYear)
    {
        $cacheKey = "payroll_stats_{$monthYear}";

        return \Cache::tags(['company_'.$companyId])->remember($cacheKey, 3600, function() use ($companyId, $monthYear) {
            $items = PayrollBatchItem::whereHas('batch', function($q) use ($companyId, $monthYear) {
                    $q->where('company_id', $companyId)->where('month_year', $monthYear);
                })->get();

            return [
                'total_net_payable' => $items->sum('net_salary'),
                'total_gross' => $items->sum('gross_earnings'),
                'total_deductions' => $items->sum('total_deductions'),
                'employee_count' => $items->count(),
                'statutory_summary' => [
                    'PF' => $items->sum(fn($i) => $i->statutory_breakdown['PF']['amount'] ?? 0),
                    'ESI' => $items->sum(fn($i) => $i->statutory_breakdown['ESI']['amount'] ?? 0),
                    'TDS' => $items->sum(fn($i) => $i->statutory_breakdown['TDS']['amount'] ?? 0),
                ]
            ];
        });
    }

    /**
     * Invalidate Cache (Should be called after payroll locking)
     */
    public function clearCache($companyId)
    {
        \Cache::tags(['company_'.$companyId])->flush();
    }
}
