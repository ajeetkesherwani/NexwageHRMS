<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\Payroll\TaxService;
use App\Services\Payroll\TaxConfigurationService;

class TaxServiceTest extends TestCase
{
    public function testLtcgEquityExemptionDoesNotTaxBelowThreshold()
    {
        $taxService = new TaxService(new TaxConfigurationService());

        $breakdown = $taxService->calculateTDS(
            0,
            0,
            12,
            'new',
            0,
            0,
            ['ltcg_equity' => 100000],
            null,
            '2025-2026'
        );

        $this->assertSame(0.0, $breakdown['special_tax']);
        $this->assertSame(0.0, $breakdown['total_annual_tax']);
    }

    public function testLtcgEquityExemptionTaxesOnlyAboveThreshold()
    {
        $taxService = new TaxService(new TaxConfigurationService());

        $breakdown = $taxService->calculateTDS(
            0,
            0,
            12,
            'new',
            0,
            0,
            ['ltcg_equity' => 150000],
            null,
            '2025-2026'
        );

        $this->assertSame(3125.0, $breakdown['special_tax']);
        $this->assertSame(3250.0, $breakdown['total_annual_tax']);
    }
}
