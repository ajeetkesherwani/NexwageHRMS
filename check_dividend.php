<?php
namespace Illuminate\Foundation;

use Illuminate\Support\Facades\DB;

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Get employee info
$emp = \App\Models\Employee::find(110);
if (!$emp) {
    echo "Employee not found\n";
    exit(1);
}

echo "Employee: " . $emp->name . " (ID: " . $emp->id . ")\n";
echo str_repeat("=", 60) . "\n\n";

// Get other_income declaration
$decl = \App\Models\EmployeeTaxDeclaration::where('employee_id', 110)
    ->where('income_type', 'other_income')
    ->latest()
    ->first();

if ($decl) {
    echo "Declaration ID: " . $decl->id . "\n";
    echo "Income Type: " . $decl->income_type . "\n";
    echo "Declared Amount: ₹" . number_format($decl->declared_amount, 2) . "\n";
    echo "Approved Amount: ₹" . number_format($decl->approved_amount, 2) . "\n";
    echo "\nOther Income Components:\n";
    echo str_repeat("-", 40) . "\n";
    
    $details = json_decode($decl->details, true);
    $dividendAmount = 0;
    if (is_array($details)) {
        foreach ($details as $key => $val) {
            $val = (float)$val;
            echo "  " . ucfirst($key) . ": ₹" . number_format($val, 2) . "\n";
            if (strtolower($key) === 'dividend') {
                $dividendAmount = $val;
            }
        }
    }
    echo str_repeat("-", 40) . "\n";
    echo "\n📌 DIVIDEND AMOUNT BEING ADDED: ₹" . number_format($dividendAmount, 2) . "\n";
    echo "\n⚠️  CURRENT TREATMENT:\n";
    echo "    This ₹" . number_format($dividendAmount, 2) . " is added to SLAB GROSS INCOME\n";
    echo "    (taxed at normal slab rates 0-30%)\n";
} else {
    echo "❌ No other_income declaration found for employee 110\n";
}
