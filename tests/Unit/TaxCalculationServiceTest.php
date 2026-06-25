<?php

use PHPUnit\Framework\TestCase;

class TaxCalculationServiceTest extends TestCase
{
    public function testCalculateTax_on_low_income_returns_zero()
    {
        $service = new \App\Services\TaxCalculationService();
        $tax = $service->calculateTax(200000);
        $this->assertEquals(0.0, $tax);
    }

    public function testCalculateTax_applies_slabs_correctly()
    {
        $service = new \App\Services\TaxCalculationService();
        // Income 500,000 => slab portion = 100,000 @5% => 5,000
        $tax = $service->calculateTax(500000);
        $this->assertEquals(5000.0, $tax);

        // Income 1,000,000 => 400k@0, 400k@5% (20k), 200k@10% (20k) => total 40k
        $tax2 = $service->calculateTax(1000000);
        $this->assertEquals(40000.0, $tax2);
    }
}
