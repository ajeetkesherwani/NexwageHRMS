<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\EmployeeTaxDeclaration;

$id = $argv[1] ?? null;
if (!$id) {
    echo "Usage: php scripts/print_declaration.php <id>\n";
    exit(1);
}

$dec = EmployeeTaxDeclaration::find($id);
if (!$dec) {
    echo "Declaration not found\n";
    exit(1);
}

echo "ID: {$dec->id}\n";
echo "Employee ID: {$dec->employee_id}\n";
echo "Income Type: {$dec->income_type}\n";
echo "Declared Amount: {$dec->declared_amount}\n";
echo "Approved Amount: {$dec->approved_amount}\n";
echo "Details: {$dec->details}\n";
echo "Description: {$dec->description}\n";
