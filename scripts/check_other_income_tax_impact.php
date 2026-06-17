<?php
// Usage: php scripts/check_other_income_tax_impact.php <employeeId> <monthYear>
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

if ($argc < 3) {
    echo "Usage: php scripts/check_other_income_tax_impact.php <employeeId> <monthYear>\n";
    exit(1);
}

$employeeId = (int)$argv[1];
$monthYear = $argv[2];

try {
    $payrollService = $app->make(\App\Services\Payroll\PayrollService::class);
    $taxService = $app->make(\App\Services\Payroll\TaxService::class);

    $preview = $payrollService->previewByEmployeeId($employeeId, $monthYear);

    $taxJson = $preview['deduction_result']['tax_breakdown_json'] ?? null;
    if (!$taxJson) {
        echo "No tax_breakdown_json available in preview.\n";
        exit(1);
    }

    $tb = json_decode($taxJson, true);
    $slabGross = $tb['slab_gross_income'] ?? ($tb['gross_income'] ?? null);

    $declaredDetails = $tb['declared_income_details'] ?? ($tb['breakdown']['declared_income_details'] ?? []);
    $otherIncome = 0;
    foreach ($declaredDetails as $d) {
        if (($d['income_type'] ?? '') === 'other_income') {
            $otherIncome = (float) ($d['amount'] ?? 0);
            break;
        }
    }

    echo "Employee: {$employeeId} | Month: {$monthYear}\n";
    echo "Slab Gross Income (original): " . number_format($slabGross,2) . "\n";
    echo "Other Income aggregated: " . number_format($otherIncome,2) . "\n";

    $totalYtdTds = $preview['deduction_result']['ytd_tax_deducted'] ?? 0;
    $remainingMonths = $preview['deduction_result']['remaining_months'] ?? 12;
    $regime = $preview['context']['tax_regime'] ?? 'new';
    $companyId = $preview['context']['company_id'] ?? null;

    // Try to extract deductions and special incomes from breakdown if present
    $deductions80C = $tb['deductions_80c'] ?? ($tb['breakdown']['deductions_80c'] ?? 0);
    $otherDeductions = $tb['other_deductions'] ?? ($tb['breakdown']['other_deductions'] ?? 0);
    $specialIncomes = $tb['special_incomes'] ?? ($tb['breakdown']['special_incomes'] ?? []);

    // Calculate with other income
    $calcWith = $taxService->calculateTDS($slabGross, $totalYtdTds, $remainingMonths, $regime, $deductions80C, $otherDeductions, $specialIncomes, $companyId, null);

    // Calculate without other income
    $slabWithout = $slabGross - $otherIncome;
    $calcWithout = $taxService->calculateTDS($slabWithout, $totalYtdTds, $remainingMonths, $regime, $deductions80C, $otherDeductions, $specialIncomes, $companyId, null);

    echo "\n-- With Other Income --\n";
    echo "Projected Annual Tax: " . number_format($calcWith['total_annual_tax'] ?? 0,2) . " | Monthly TDS: " . number_format($calcWith['monthly_tds'] ?? 0,2) . "\n";

    echo "\n-- Without Other Income --\n";
    echo "Projected Annual Tax: " . number_format($calcWithout['total_annual_tax'] ?? 0,2) . " | Monthly TDS: " . number_format($calcWithout['monthly_tds'] ?? 0,2) . "\n";

    echo "\n-- Difference (Impact of Other Income) --\n";
    echo "Annual Tax Delta: " . number_format(($calcWith['total_annual_tax'] ?? 0) - ($calcWithout['total_annual_tax'] ?? 0),2) . "\n";
    echo "Monthly TDS Delta: " . number_format(($calcWith['monthly_tds'] ?? 0) - ($calcWithout['monthly_tds'] ?? 0),2) . "\n";

} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
