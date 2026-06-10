<?php
require 'vendor/autoload.php';
use Carbon\Carbon;

$peStart = Carbon::parse('2025-05-05');
$peEnd = Carbon::parse('2026-05-04');
$fyStart = Carbon::parse('2026-04-01');
$fyEnd = Carbon::parse('2027-03-31');

$overlapStart = $peStart->max($fyStart);
$overlapEnd = $peEnd->min($fyEnd);

echo "peStart: " . $peStart->toDateString() . "\n";
echo "peEnd: " . $peEnd->toDateString() . "\n";
echo "overlapStart: " . $overlapStart->toDateString() . "\n";
echo "overlapEnd: " . $overlapEnd->toDateString() . "\n";

$totalMonths = round($peStart->floatDiffInMonths($peEnd));
$overlapMonths = round($overlapStart->floatDiffInMonths($overlapEnd));

echo "totalMonths: $totalMonths\n";
echo "overlapMonths: $overlapMonths\n";
