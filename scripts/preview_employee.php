<?php

// Usage: php scripts/preview_employee.php <employeeId> <monthYear>

$argv = $_SERVER['argv'];
if (!isset($argv[1]) || !isset($argv[2])) {
    echo "Usage: php scripts/preview_employee.php <employeeId> <monthYear>\n";
    exit(1);
}

$employeeId = (int) $argv[1];
$monthYear = $argv[2];

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';

// Bootstrap the application
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    /** @var \App\Services\Payroll\PayrollService $payrollService */
    $payrollService = $app->make(\App\Services\Payroll\PayrollService::class);

    $result = $payrollService->previewByEmployeeId($employeeId, $monthYear);

    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
    exit(1);
}
