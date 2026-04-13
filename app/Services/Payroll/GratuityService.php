<?php

namespace App\Services\Payroll;

use Carbon\Carbon;

class GratuityService
{
    /**
     * Calculate Gratuity
     * Formula: (Last Drawn Basic * 15 * Years of Service) / 26
     */
    public function calculateGratuity($basic, $joiningDate, $lastWorkingDate = null)
    {
        $start = Carbon::parse($joiningDate);
        $end = $lastWorkingDate ? Carbon::parse($lastWorkingDate) : Carbon::now();
        
        $yearsOfService = $start->diffInYears($end);

        // Eligible if tenure >= 5 years
        if ($yearsOfService < 5) {
            return 0;
        }

        return round(($basic * 15 * $yearsOfService) / 26, 2);
    }
}
