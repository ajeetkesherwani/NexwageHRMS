<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    $employees = \App\Models\Employee::orderBy('id')->limit(20)->get(['id','first_name','last_name','staff_id','email']);
    foreach ($employees as $e) {
        echo sprintf("%4d | %s %s | staff_id: %s | email: %s\n", $e->id, $e->first_name, $e->last_name, $e->staff_id ?? '-', $e->email ?? '-');
    }
} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
