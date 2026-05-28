<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Payroll\DeductionCalculationService;
use App\Services\Payroll\TaxService;

class TestController extends Controller
{
    public function testService(Request $request, DeductionCalculationService $deductionCalculationService, TaxService $taxService)
    {

        // Test DeductionCalculationService
        $grossSalary = 60000;
        // $deductionsResult = $deductionCalculationService->calculateProfessionalTax($grossSalary);
        $deductionsResult += $deductionCalculationService->calculate ProvidentFund($grossSalary, 15);

        // Test TaxService
        $annualGross = $grossSalary * 12;
        $tdsResult = $taxService->calculateTDS($annualGross);

        return response()->json([
            'deductions_result' => $deductionsResult,
            'tds_result' => $tdsResult
        ]);
    }
}
