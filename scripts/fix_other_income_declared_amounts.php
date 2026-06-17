<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\EmployeeTaxDeclaration;
use Illuminate\Support\Facades\DB;

$rows = EmployeeTaxDeclaration::where('income_type', 'other_income')->get();
$fixed = [];
foreach ($rows as $r) {
    if (!$r->details) continue;
    $details = json_decode($r->details, true);
    if (!is_array($details)) continue;
    $sum = 0;
    foreach ($details as $v) { $sum += (float)$v; }
    $declared = (float) $r->declared_amount;
    if (abs($sum - $declared) > 0.01) {
        // update declared_amount to component sum
        $r->declared_amount = round($sum, 2);
        $r->save();
        $fixed[] = ['id' => $r->id, 'employee_id' => $r->employee_id, 'old' => $declared, 'new' => $sum];
    }
}

echo "Fixed " . count($fixed) . " records:\n";
foreach ($fixed as $f) {
    echo "ID: {$f['id']} | Employee: {$f['employee_id']} | old: {$f['old']} | new: {$f['new']}\n";
}
