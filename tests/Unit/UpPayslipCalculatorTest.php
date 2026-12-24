<?php

namespace Tests\Unit;

use App\Services\Payslip\IndianNumberToWords;
use App\Services\Payslip\UpPayslipCalculator;
use InvalidArgumentException;
use Tests\TestCase;

class UpPayslipCalculatorTest extends TestCase
{
    private UpPayslipCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new UpPayslipCalculator();
    }

    public function test_exact_reference_test_case(): void
    {
        $result = $this->calculator->calculate([
            'wage_period' => '2026-10',
            'pay_date' => '2026-10-31',
            'days_in_month' => 31,
            'paid_days' => 31,
            'basic' => 20000,
            'hra' => 8000,
            'special_allowance' => 2000,
            'tds' => 0,
            'state' => 'UP',
            'is_eps_eligible' => true,
            'is_disabled' => false,
        ]);

        $this->assertSame(22000.0, $result['code_wages']);
        $this->assertSame(2640.0, $result['pf_employee']);
        $this->assertSame(1833.0, $result['pf_employer_eps']);
        $this->assertSame(807.0, $result['pf_employer_epf']);
        $this->assertFalse($result['esi_applicable']);
        $this->assertSame(0.0, $result['esi_employee']);
        $this->assertSame(0.0, $result['esi_employer']);
        $this->assertSame(0.0, $result['professional_tax']);
        $this->assertSame(27360.0, $result['net_pay']);
        $this->assertSame('Rupees Twenty Seven Thousand Three Hundred Sixty Only', $result['net_pay_words']);
    }

    public function test_fifty_percent_exclusion_rule_adds_excess_to_wages(): void
    {
        // Basic 10,000 + HRA 12,000 + Conveyance 4,000 = 26,000 total.
        // Excluded = 16,000; 50% cap = 13,000; excess = 3,000 -> Wages = 13,000.
        $result = $this->calculator->calculate([
            'wage_period' => '2026-10',
            'pay_date' => '2026-10-31',
            'days_in_month' => 31,
            'paid_days' => 31,
            'basic' => 10000,
            'hra' => 12000,
            'conveyance' => 4000,
            'state' => 'UP',
        ]);

        $this->assertSame(3000.0, $result['excess_excluded_wages']);
        $this->assertSame(13000.0, $result['code_wages']);
    }

    public function test_pf_ceiling_switches_on_17_september_2026(): void
    {
        $before = $this->calculator->calculate([
            'wage_period' => '2026-09',
            'pay_date' => '2026-09-16',
            'days_in_month' => 30,
            'paid_days' => 30,
            'basic' => 20000,
            'hra' => 8000,
            'special_allowance' => 2000,
            'pf_on_actual_wages' => false,
            'is_eps_eligible' => true,
        ]);

        $this->assertSame(15000.0, $before['pf_ceiling']);
        $this->assertSame(15000.0, $before['pf_wages']);
        $this->assertSame(1800.0, $before['pf_employee']);
        $this->assertSame(1250.0, $before['pf_employer_eps']);
        $this->assertSame(550.0, $before['pf_employer_epf']);

        $onDate = $this->calculator->calculate([
            'wage_period' => '2026-09',
            'pay_date' => '2026-09-17',
            'days_in_month' => 30,
            'paid_days' => 30,
            'basic' => 20000,
            'hra' => 8000,
            'special_allowance' => 2000,
            'pf_on_actual_wages' => false,
            'is_eps_eligible' => true,
        ]);

        $this->assertSame(25000.0, $onDate['pf_ceiling']);
        $this->assertSame(22000.0, $onDate['pf_wages']);
        $this->assertSame(2640.0, $onDate['pf_employee']);
        $this->assertSame(1833.0, $onDate['pf_employer_eps']);
        $this->assertSame(807.0, $onDate['pf_employer_epf']);
    }

    public function test_pf_on_actual_wages_caps_eps_at_ceiling(): void
    {
        $result = $this->calculator->calculate([
            'wage_period' => '2026-10',
            'pay_date' => '2026-10-31',
            'days_in_month' => 31,
            'paid_days' => 31,
            'basic' => 30000,
            'pf_on_actual_wages' => true,
            'is_eps_eligible' => true,
        ]);

        $this->assertSame(30000.0, $result['pf_wages']);
        $this->assertSame(3600.0, $result['pf_employee']);
        $this->assertSame(2083.0, $result['pf_employer_eps']); // 25,000 * 8.33% = 2082.5 -> 2083
        $this->assertSame(1517.0, $result['pf_employer_epf']); // 3,600 - 2,083
    }

    public function test_esi_disability_threshold_daily_wage_exemption_and_period_continuity(): void
    {
        // 1. Disabled employee with 24,000 wages (<= 25,000) is covered
        $disabled = $this->calculator->calculate([
            'wage_period' => '2026-10',
            'pay_date' => '2026-10-31',
            'days_in_month' => 31,
            'paid_days' => 31,
            'basic' => 24000,
            'is_disabled' => true,
        ]);
        $this->assertTrue($disabled['esi_applicable']);
        $this->assertGreaterThan(0.0, $disabled['esi_employee']);

        // 2. Average daily wage <= 176 -> employee ESI = 0, employer ESI > 0
        $lowWage = $this->calculator->calculate([
            'wage_period' => '2026-10',
            'pay_date' => '2026-10-31',
            'days_in_month' => 30,
            'paid_days' => 30,
            'basic' => 5100, // 170/day <= 176
        ]);
        $this->assertTrue($lowWage['esi_applicable']);
        $this->assertSame(0.0, $lowWage['esi_employee']);
        $this->assertGreaterThan(0.0, $lowWage['esi_employer']);

        // 3. Contribution period continuity (2026-08 is in 2026-H1)
        $continued = $this->calculator->calculate([
            'wage_period' => '2026-08',
            'pay_date' => '2026-08-31',
            'days_in_month' => 31,
            'paid_days' => 31,
            'basic' => 24000,
            'is_disabled' => false,
            'esi_covered_period' => '2026-H1',
        ]);
        $this->assertTrue($continued['esi_applicable']);
    }

    public function test_negative_net_pay_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculate([
            'wage_period' => '2026-10',
            'pay_date' => '2026-10-31',
            'days_in_month' => 31,
            'paid_days' => 31,
            'basic' => 10000,
            'loan_advance' => 15000,
        ]);
    }

    public function test_indian_lakh_crore_number_to_words(): void
    {
        $this->assertSame('Rupees One Lakh Twenty Five Thousand Only', IndianNumberToWords::convert(125000));
        $this->assertSame('Rupees One Crore Two Lakh Three Thousand Four Hundred Five Only', IndianNumberToWords::convert(10203405));
    }
}
