<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$hasStates = Illuminate\Support\Facades\Schema::hasTable('states');
echo "Has states table: " . ($hasStates ? "yes" : "no") . "\n";

if ($hasStates) {
    try {
        $state = Illuminate\Support\Facades\DB::table('states')->first();
        echo "State table columns: \n";
        print_r($state);
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage();
    }
} else {
    $country = Illuminate\Support\Facades\DB::table('countries')->first();
    echo "Country table columns: \n";
    print_r($country);
}
