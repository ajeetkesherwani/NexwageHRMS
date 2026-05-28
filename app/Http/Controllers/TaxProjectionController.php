<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\Payroll\ComprehensiveTaxCalculationService;
use App\Services\Payroll\TaxableSalaryService;
use Illuminate\Http\Request;

class TaxProjectionController extends Controller
{
    /**
     * Get a detailed tax projection breakdown for an employee.
     */
    public function show(
        Request $request,
        $id,
        ComprehensiveTaxCalculationService $taxService,
        TaxableSalaryService $taxableSalaryService
    ) {
        $employee = Employee::findOrFail($id);
        
        $monthYear = $request->get('month_year', date('Y-m'));
        $remainingMonths = (int) $request->get('remaining_months', 12);
        $ytdTaxDeducted = (float) $request->get('ytd_tax_deducted', 0);
        
        // Calculate a projected monthly taxable salary based on their current structure
        $monthlyTaxable = $taxableSalaryService->calculateTaxableSalary(
            $employee->id,
            $monthYear,
            $employee->tax_regime ?? 'new'
        );
        
        $projectedCurrentEmployerSalary = round($monthlyTaxable * $remainingMonths, 2);

        $projection = $taxService->calculateProjectionFromAnnual(
            $employee,
            $projectedCurrentEmployerSalary,
            $ytdTaxDeducted,
            $remainingMonths
        );

        return response()->json([
            'success' => true,
            'data' => $projection
        ]);
    }
}
