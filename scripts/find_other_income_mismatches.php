<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\EmployeeTaxDeclaration;

$rows = EmployeeTaxDeclaration::where('income_type', 'other_income')->get();
$mismatches = [];
foreach ($rows as $r) {
    if (!$r->details) continue;
    $details = json_decode($r->details, true);
    if (!is_array($details)) continue;
    $sum = 0;
    foreach ($details as $v) { $sum += (float)$v; }
    $declared = (float) $r->declared_amount;
    if (abs($sum - $declared) > 0.01) {
        $mismatches[] = ['id' => $r->id, 'employee_id' => $r->employee_id, 'declared' => $declared, 'components_sum' => $sum];
    }
}

echo "Found " . count($mismatches) . " mismatches for other_income declarations\n";
foreach ($mismatches as $m) {
    echo "ID: {$m['id']} | Employee: {$m['employee_id']} | declared: {$m['declared']} | components_sum: {$m['components_sum']}\n";
}
