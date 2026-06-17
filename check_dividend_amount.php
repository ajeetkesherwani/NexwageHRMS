<?php
require __DIR__ . '/vendor/autoload.php';

$dotenv = \Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

$mysqli = new mysqli(getenv('DB_HOST'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'), getenv('DB_DATABASE'));

if ($mysqli->connect_error) {
    die('Connection failed: ' . $mysqli->connect_error);
}

// Get employee name
$empQuery = "SELECT id, name FROM employees WHERE id = 110 LIMIT 1";
$empResult = $mysqli->query($empQuery);
if ($empResult->num_rows > 0) {
    $emp = $empResult->fetch_assoc();
    echo "Employee: " . $emp['name'] . " (ID: " . $emp['id'] . ")\n";
    echo str_repeat("=", 60) . "\n\n";
}

// Get other_income declaration
$query = "SELECT id, income_type, declared_amount, approved_amount, details FROM employee_tax_declarations WHERE employee_id = 110 AND income_type = 'other_income' ORDER BY created_at DESC LIMIT 1";

$result = $mysqli->query($query);
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "Declaration ID: " . $row['id'] . "\n";
    echo "Income Type: " . $row['income_type'] . "\n";
    echo "Declared Amount: ₹" . number_format($row['declared_amount'], 2) . "\n";
    echo "Approved Amount: ₹" . number_format($row['approved_amount'], 2) . "\n";
    echo "\nOther Income Components:\n";
    echo str_repeat("-", 40) . "\n";
    
    $details = json_decode($row['details'], true);
    $dividendAmount = 0;
    if (is_array($details)) {
        foreach ($details as $key => $val) {
            $val = (float)$val;
            echo sprintf("  %-15s: ₹%12,.2f\n", ucfirst($key), $val);
            if (strtolower($key) === 'dividend') {
                $dividendAmount = $val;
            }
        }
    }
    echo str_repeat("-", 40) . "\n";
    echo "\n📌 DIVIDEND AMOUNT: ₹" . number_format($dividendAmount, 2) . "\n";
    echo "\n⚠️  This dividend is CURRENTLY added to SLAB GROSS INCOME\n";
    echo "    (taxed at normal slab rates 0-30%, not at 15% special rate)\n";
} else {
    echo "❌ No other_income declaration found for employee 110\n";
}

$mysqli->close();
?>
