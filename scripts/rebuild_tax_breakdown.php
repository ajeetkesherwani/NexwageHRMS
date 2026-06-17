<?php
// Usage: php scripts/rebuild_tax_breakdown.php <employeeId> <monthYear>
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

if ($argc < 3) {
    echo "Usage: php scripts/rebuild_tax_breakdown.php <employeeId> <monthYear>\n";
    exit(1);
}

$employeeId = (int)$argv[1];
$monthYear = $argv[2];

try {
    $payrollService = $app->make(\App\Services\Payroll\PayrollService::class);
    $taxService = $app->make(\App\Services\Payroll\TaxService::class);

    $preview = $payrollService->previewByEmployeeId($employeeId, $monthYear);
    $previewTbJson = $preview['deduction_result']['tax_breakdown_json'] ?? null;
    $previewTb = $previewTbJson ? json_decode($previewTbJson, true) : null;

    echo "--- Preview Summary ---\n";
    echo "Projected annual taxable (from preview): " . number_format($preview['deduction_result']['projected_annual_taxable'] ?? 0,2) . "\n";
    echo "Total annual tax (from preview): " . number_format($preview['deduction_result']['total_annual_tax'] ?? 0,2) . "\n";

    $slabGross = $previewTb['slab_gross_income'] ?? ($previewTb['slab_gross_income'] ?? null);
    $declaredDetails = $previewTb['declared_income_details'] ?? ($previewTb['breakdown']['declared_income_details'] ?? []);
    $otherIncome = 0;
    foreach ($declaredDetails as $d) {
        if (($d['income_type'] ?? '') === 'other_income') {
            $otherIncome = (float) ($d['amount'] ?? 0);
            break;
        }
    }

    $deductions80C = $previewTb['deductions_80c'] ?? ($previewTb['breakdown']['deductions_80c'] ?? 0);
    $otherDeductions = $previewTb['other_deductions'] ?? ($previewTb['breakdown']['other_deductions'] ?? 0);
    $specialIncomes = $previewTb['special_incomes'] ?? ($previewTb['breakdown']['special_incomes'] ?? []);

    $ytd = $preview['deduction_result']['ytd_tax_deducted'] ?? 0;
    $remainingMonths = $preview['deduction_result']['remaining_months'] ?? 12;
    $regime = $preview['context']['tax_regime'] ?? 'new';
    $companyId = $preview['context']['company_id'] ?? null;

    echo "\nInputs for TaxService:\n";
    echo "Slab Gross Income: " . number_format($slabGross,2) . "\n";
    echo "Other Income: " . number_format($otherIncome,2) . "\n";
    echo "Deductions80C: " . number_format($deductions80C,2) . "\n";
    echo "Other Deductions: " . number_format($otherDeductions,2) . "\n";
    echo "Special Incomes: " . json_encode($specialIncomes) . "\n";

    $calc = $taxService->calculateTDS($slabGross, $ytd, $remainingMonths, $regime, $deductions80C, $otherDeductions, $specialIncomes, $companyId, null);

    echo "\n--- Recomputed TaxService Breakdown ---\n";
    foreach (['slab_gross_income','slab_taxable_income','base_tax','special_tax','rebate_87a','surcharge','marginal_relief','cess','total_annual_tax','monthly_tds'] as $k) {
        $val = $calc[$k] ?? ($calc[$k] ?? 0);
        echo str_pad($k,20) . ": " . number_format($val,2) . "\n";
    }

    if ($previewTb) {
        echo "\n--- Preview's tax_breakdown_json values ---\n";
        foreach (['slab_taxable_income','base_tax','special_tax','rebate_87a','surcharge','marginal_relief','cess','total_annual_tax'] as $k) {
            $val = $previewTb[$k] ?? ($previewTb['breakdown'][$k] ?? null);
            echo str_pad($k,20) . ": " . number_format((float)$val,2) . "\n";
        }

        echo "\nDifferences (recomputed - preview):\n";
        foreach (['base_tax','special_tax','surcharge','marginal_relief','cess','total_annual_tax'] as $k) {
            $re = (float)($calc[$k] ?? 0);
            $pr = (float)($previewTb[$k] ?? ($previewTb['breakdown'][$k] ?? 0));
            $diff = $re - $pr;
            echo str_pad($k,20) . ": " . number_format($re,2) . " - " . number_format($pr,2) . " = " . number_format($diff,2) . "\n";
        }
    }

} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
    exit(1);
}
