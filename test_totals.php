<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$p = app(\App\Services\Payroll\PayrollService::class)->previewByEmployeeId(307, 'August-2026');
echo "Total Deductions: " . $p['total_deductions'] . "\n";
echo "LOP Deduction: " . $p['lop_deduction_amount'] . "\n";
echo "TDS: " . $p['deduction_result']['statutory']['TDS']['amount'] . "\n";
echo "Statutory Total: " . $p['deduction_result']['total'] . "\n";
