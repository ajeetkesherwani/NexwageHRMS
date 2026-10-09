<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\EmployeeTaxDeclaration;
use Illuminate\Support\Facades\DB;

class ComprehensiveTaxCalculationService
{
    protected $taxService;

    public function __construct(TaxService $taxService)
    {
        $this->taxService = $taxService;
    }

    /**
     * Calculate comprehensive tax projection for an employee.
     * 
     * @param Employee $employee
     * @param float $currentMonthTaxableSalary
     * @param float $ytdTaxDeducted
     * @param int $remainingMonths
     * @return array
     */
    public function calculateProjection(Employee $employee, $currentMonthTaxableSalary, $ytdTaxDeducted, $remainingMonths)
    {
        return $this->calculateProjectionFromAnnual($employee, $currentMonthTaxableSalary, $ytdTaxDeducted, $remainingMonths);
    }

    public function calculateProjectionFromAnnual(Employee $employee, $projectedAnnualSalary, $ytdTaxDeducted, $remainingMonths, $monthYear = null, $fyStart = null, $fyEnd = null)
    {
        $regime = $employee->tax_regime ?? 'new';
        $companyId = $employee->company_id;

        $payrollMonth = $monthYear ? \Carbon\Carbon::parse($monthYear) : now();

        if (!$fyStart || !$fyEnd) {
            $fyStart = \Carbon\Carbon::parse($payrollMonth->year . '-04-01');
            if ($payrollMonth->month < 4) {
                $fyStart = \Carbon\Carbon::parse(($payrollMonth->year - 1) . '-04-01');
            }
            $fyEnd = $fyStart->copy()->addYear()->subDay(); // March 31
        }

        $financialYearStr = $fyStart->year . '-' . $fyEnd->year;
        $financialYear = $financialYearStr;

        // 1. Previous Employer Income
        $previousEmployerGross = 0;
        $previousEmployerTds = 0;
        $previousEmployerExemptions = 0;
        $previousEmployerProfessionalTax = 0;

        $previousIncomes = DB::table('employee_previous_employer_incomes')
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->get();

        $previousEmployerProrationDetails = [];

        foreach ($previousIncomes as $pe) {
            $peStart = \Carbon\Carbon::parse($pe->start_date);
            $peEnd = \Carbon\Carbon::parse($pe->end_date);

            // Check if it overlaps the current FY
            $overlapStart = $peStart->max($fyStart);
            $overlapEnd = $peEnd->min($fyEnd);

            if ($overlapStart->lessThanOrEqualTo($overlapEnd)) {
                $proratedGross = round($pe->gross_salary, 2);
                $proratedTds = round($pe->tds_deducted, 2);
                $proratedExemptions = round($pe->exemptions, 2);
                $proratedPT = round($pe->professional_tax, 2);

                \Log::info('--- Previous Employer Calculation Debug ---', [
                    'employee_id' => $employee->id,
                    'pe_start' => $pe->start_date,
                    'pe_end' => $pe->end_date,
                    'fy_start' => $fyStart->toDateString(),
                    'fy_end' => $fyEnd->toDateString(),
                    'gross' => $proratedGross,
                    'tds' => $proratedTds,
                ]);

                $previousEmployerGross += $proratedGross;
                $previousEmployerTds += $proratedTds;
                $previousEmployerExemptions += $proratedExemptions;
                $previousEmployerProfessionalTax += $proratedPT;

                $previousEmployerProrationDetails[] = [
                    'start_date' => $pe->start_date,
                    'end_date' => $pe->end_date,
                    'overlap_start' => $overlapStart->toDateString(),
                    'overlap_end' => $overlapEnd->toDateString(),
                    'gross' => $proratedGross,
                    'tds' => $proratedTds,
                ];
            }
        }

        // Net previous employer taxable salary
        $previousEmployerTaxable = max(0, $previousEmployerGross - $previousEmployerExemptions - $previousEmployerProfessionalTax);

        // 2. House Property
        $houseProperties = DB::table('employee_house_property')
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->get();

        $housePropertyIncome = 0;
        $housePropertyLoss = 0;

        foreach ($houseProperties as $hp) {
            $nav = $hp->gross_rent - $hp->municipal_taxes;
            $stdDed = $hp->property_type === 'let_out' ? ($nav * 0.3) : 0;
            $income = $nav - $stdDed - $hp->loan_interest;
            if ($income < 0) {
                $housePropertyLoss += abs($income);
            } else {
                $housePropertyIncome += $income;
            }
        }

        // 3. Other Incomes & Declarations (80C etc)
        $otherIncomes = DB::table('employee_other_income')
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->get();

        $additionalSlabIncome = 0;
        foreach ($otherIncomes as $oi) {
            $additionalSlabIncome += $oi->amount;
        }

        // Deductions (80C, etc. from legacy table for now, or repurposed)
        // Also include PGBP / other_income declarations as additional taxable income
        $declarations = EmployeeTaxDeclaration::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->get();

        $deductions80C = 0;
        $otherDeductions = 0;
        $declaredIncomeAmount = 0;
        $declaredIncomeDetails = [];
        $specialIncomesFromDeclarations = [];
        $dividendIncome = 0;

        foreach ($declarations as $dec) {
            $amount = (float) ($dec->approved_amount > 0 ? $dec->approved_amount : $dec->declared_amount);
            if (in_array($dec->income_type, ['80c', '80ccc', '80ccd1'])) {
                $deductions80C += $amount;
                continue;
            }

            if ($dec->income_type === 'house_property') {
                $housePropertyIncome += $amount;
                $declaredIncomeDetails[] = [
                    'income_type' => $dec->income_type,
                    'amount' => $amount,
                    'description' => $dec->description,
                ];
                continue;
            }

            if ($dec->income_type === 'other_income') {
                // For other_income, extract actual income components from details JSON
                if ($dec->details) {
                    try {
                        $otherIncomeComponents = json_decode($dec->details, true);
                        if (is_array($otherIncomeComponents)) {
                            $otherIncomeTotal = 0;
                            foreach ($otherIncomeComponents as $key => $val) {
                                $otherIncomeTotal += (float) $val;
                                if (strtolower($key) === 'dividend') {
                                    $dividendIncome += (float) $val;
                                }
                            }
                            $declaredIncomeAmount += $otherIncomeTotal;
                            $declaredIncomeDetails[] = [
                                'income_type' => 'other_income',
                                'amount' => $otherIncomeTotal,
                                'components' => $otherIncomeComponents,
                                'description' => $dec->description,
                            ];
                            continue;
                        }
                    } catch (\Exception $e) {
                        \Log::warning('Failed to parse other_income details', [
                            'declaration_id' => $dec->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
                // Fallback if details are not available
                $declaredIncomeAmount += $amount;
                $declaredIncomeDetails[] = [
                    'income_type' => 'other_income',
                    'amount' => $amount,
                    'description' => $dec->description,
                ];
                continue;
            }
            
            if ($dec->income_type === 'pgbp') {
                $declaredIncomeAmount += $amount;
                $declaredIncomeDetails[] = [
                    'income_type' => $dec->income_type,
                    'amount' => $amount,
                    'description' => $dec->description,
                ];
                continue;
            }
            
            if ($dec->income_type === 'capital_gains') {
                if ($dec->details) {
                    $details = json_decode($dec->details, true);
                    if (is_array($details)) {
                        foreach ($details as $key => $val) {
                            if ($key === 'stcg_other') {
                                $declaredIncomeAmount += (float)$val;
                                $declaredIncomeDetails[] = [
                                    'income_type' => 'stcg_other',
                                    'amount' => (float)$val,
                                    'description' => 'STCG Other (Normal Slab)',
                                ];
                            } else {
                                if (!isset($specialIncomesFromDeclarations[$key])) {
                                    $specialIncomesFromDeclarations[$key] = 0;
                                }
                                $specialIncomesFromDeclarations[$key] += (float)$val;
                            }
                        }
                    }
                }
                continue;
            }

        // Keep other declaration types for manual handling if needed
            $otherDeductions += $amount;
        }

        // --- OLD REGIME DEDUCTIONS (SECTION 80) ---
        $oldRegimeTotalRelief = 0;
        $oldRegimeDetails = [];
        if ($regime === 'old') {
            $oldDeclarations = \App\Models\EmployeeOldRegimeDeclaration::where('employee_id', $employee->id)
                ->where('status', 'approved')
                ->get();
                
            $total80c = 0;
            $total80ccd1 = 0;
            $total80ccd1b = 0;
            $total80ccd2 = 0;
            $total80d = 0;
            $is80dSenior = false;
            $total80dd = 0;
            $total80ddb = 0;
            $is80ddbSenior = false;
            $total80e = 0;
            $total80g = 0;
            $total24bSelf = 0;
            $total24bLetOut = 0;
            
            // Collect TTA / TTB data
            $savingInterest = 0;
            $fdRdInterest = 0;
            foreach ($declarations as $dec) {
                if ($dec->income_type === 'other_income' && $dec->details) {
                    $components = json_decode($dec->details, true);
                    if (is_array($components)) {
                        $savingInterest += (float) ($components['saving'] ?? 0);
                        $fdRdInterest += (float) ($components['fd'] ?? 0) + (float) ($components['rd'] ?? 0);
                    }
                }
            }

            foreach ($oldDeclarations as $dec) {
                $amt = (float) $dec->approved_amount;
                if ($amt <= 0) continue;
                
                $oldRegimeDetails[] = $dec;
                
                if ($dec->section === '80C') $total80c += $amt;
                elseif ($dec->section === '80CCD1') $total80ccd1 += $amt;
                elseif ($dec->section === '80CCD1B') $total80ccd1b += $amt;
                elseif ($dec->section === '80CCD2') $total80ccd2 += $amt;
                elseif ($dec->section === '80D') {
                    $total80d += $amt;
                    if ($dec->is_senior_citizen || $dec->is_family_senior_citizen) $is80dSenior = true;
                }
                elseif ($dec->section === '80DD') $total80dd += $amt;
                elseif ($dec->section === '80DDB') {
                    $total80ddb += $amt;
                    if ($dec->is_senior_citizen) $is80ddbSenior = true;
                }
                elseif ($dec->section === '80E') $total80e += $amt;
                elseif (str_starts_with($dec->section, '80G')) {
                    $pct = ($dec->section === '80G100' || $dec->section === '80G100OTHER') ? 1.0 : 0.5;
                    $cash = (float) $dec->donation_cash;
                    $other = (float) $dec->donation_other_mode;
                    $total80g += ($cash + $other) * $pct;
                }
                elseif ($dec->section === '24B') {
                    if ($dec->description === 'self_occupied') $total24bSelf += $amt;
                    else $total24bLetOut += $amt;
                }
            }
            
            $relief80c = min($total80c + $total80ccd1, 150000);
            $relief80ccd1b = min($total80ccd1b, 50000);
            $relief80ccd2 = $total80ccd2;
            $relief80d = min($total80d, $is80dSenior ? 50000 : 25000);
            $relief80dd = $total80dd;
            $relief80ddb = min($total80ddb, $is80ddbSenior ? 100000 : 40000);
            $relief80e = $total80e;
            $relief80g = $total80g; // assuming HR approves within AGI cap
            $relief24bSelf = min($total24bSelf, 200000);
            $relief24bLetOut = $total24bLetOut;
            
            $employeeAge = $employee->date_of_birth ? \Carbon\Carbon::parse($employee->date_of_birth)->age : 30;
            $reliefTta = 0;
            $reliefTtb = 0;
            if ($employeeAge < 60 && $savingInterest > 0) {
                $reliefTta = min($savingInterest, 10000);
            } elseif ($employeeAge >= 60) {
                $totalInterest = $savingInterest + $fdRdInterest;
                if ($totalInterest > 0) {
                    $reliefTtb = min($totalInterest, 50000);
                }
            }
            
            // Add home loan relief as house property loss if applicable, but if we do, it affects gross. So we'll subtract it directly as otherDeductions to keep logic simple and match user's request:
            $oldRegimeTotalRelief = $relief80c + $relief80ccd1b + $relief80ccd2 + $relief80d + $relief80dd + $relief80ddb + $relief80e + $relief80g + $relief24bSelf + $relief24bLetOut + $reliefTta + $reliefTtb;
            
            $otherDeductions += $oldRegimeTotalRelief;
        }

        // 4. Capital Gains / Special Rates
        $capitalGains = DB::table('employee_capital_gains')
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->get();

        $specialIncomes = $specialIncomesFromDeclarations;
        foreach ($capitalGains as $cg) {
            if (!isset($specialIncomes[$cg->type])) {
                $specialIncomes[$cg->type] = 0;
            }
            $specialIncomes[$cg->type] += $cg->amount;
        }

        // dump($projectedAnnualSalary, $previousEmployerTaxable, $housePropertyIncome, $additionalSlabIncome, "Total Annual Slab Gross", );
        // 5. Aggregate Gross Slab Income
        $totalAnnualSlabGross = $projectedAnnualSalary + $previousEmployerTaxable + $housePropertyIncome + $additionalSlabIncome + $declaredIncomeAmount;

        // 🔍 DEBUG: Log comprehensive aggregation
        \Log::debug('📊 COMPREHENSIVE TAX CALCULATION - ANNUAL SALARY AGGREGATION', [
            'employee_id' => $employee->id,
            'month_year' => $monthYear,
            '---STEP_1_CURRENT_EMPLOYER---' => [
                'parameter_name' => 'projectedAnnualSalary',
                'description' => 'Calculated in DeductionCalculationService (includes PT adjustment)',
                'amount' => $projectedAnnualSalary,
            ],
            '---STEP_2_PREVIOUS_EMPLOYER---' => [
                'gross_salary' => $previousEmployerGross,
                'exemptions' => $previousEmployerExemptions,
                'pt_deducted' => $previousEmployerProfessionalTax,
                'net_taxable' => $previousEmployerTaxable,
                'count' => count($previousIncomes),
            ],
            '---STEP_3_HOUSE_PROPERTY---' => [
                'property_count' => count($houseProperties),
                'net_income' => $housePropertyIncome,
            ],
            '---STEP_4_OTHER_INCOME---' => [
                'other_income_count' => count($otherIncomes),
                'amount' => $additionalSlabIncome,
            ],
            '---STEP_5_DECLARED_INCOME---' => [
                'declared_income_count' => count($declaredIncomeDetails),
                'amount' => $declaredIncomeAmount,
                'details' => $declaredIncomeDetails,
            ],
            '---FORMULA---' => 'Current_Employer + Previous_Employer_Taxable + House_Property_Income + Other_Income + Declared_Income',
            '---CALCULATION---' => "{$projectedAnnualSalary} + {$previousEmployerTaxable} + {$housePropertyIncome} + {$additionalSlabIncome} + {$declaredIncomeAmount} = {$totalAnnualSlabGross}",
            'TOTAL_ANNUAL_SLAB_GROSS_BEFORE_LOSS' => $totalAnnualSlabGross,
        ]);

        // Apply House Property Loss setoff (max 2L in Old Regime)
        if ($regime === 'old' && $housePropertyLoss > 0) {
            $allowableLoss = min($housePropertyLoss, 200000);
            $totalAnnualSlabGross = max(0, $totalAnnualSlabGross - $allowableLoss);
        }

        // 🔍 DEBUG: After loss setoff
        \Log::debug('📊 COMPREHENSIVE TAX CALCULATION - AFTER HOUSE PROPERTY LOSS SETOFF', [
            'employee_id' => $employee->id,
            'tax_regime' => $regime,
            'house_property_loss' => $housePropertyLoss,
            'is_loss_applicable' => $regime === 'old' && $housePropertyLoss > 0,
            'allowable_loss_applied' => ($regime === 'old') ? min($housePropertyLoss, 200000) : 0,
            'total_annual_slab_gross_before_loss' => $totalAnnualSlabGross + (($regime === 'old') ? min($housePropertyLoss, 200000) : 0),
            'total_annual_slab_gross_after_loss' => $totalAnnualSlabGross,
        ]);

        // 6. Total YTD TDS
        $totalYtdTds = $ytdTaxDeducted + $previousEmployerTds;

        // 🔍 DEBUG: Final aggregation before tax service
        \Log::debug('📊 COMPREHENSIVE TAX CALCULATION - FINAL AGGREGATION BEFORE TAX CALCULATION', [
            'employee_id' => $employee->id,
            'financial_year' => $financialYear,
            '---TAXABLE_INCOME_COMPONENTS---' => [
                'current_employer' => $projectedAnnualSalary,
                'previous_employer_net' => $previousEmployerTaxable,
                'house_property_net' => $housePropertyIncome,
                'other_income' => $additionalSlabIncome,
                'declared_income' => $declaredIncomeAmount,
                'declared_income_details' => $declaredIncomeDetails,
                'house_property_loss_applied' => ($regime === 'old') ? min($housePropertyLoss, 200000) : 0,
            ],
            'TOTAL_ANNUAL_SLAB_GROSS' => $totalAnnualSlabGross,
            '---DEDUCTIONS---' => [
                'deductions_80c' => $deductions80C,
                'other_deductions' => $otherDeductions,
            ],
            '---TAX_DEDUCTED_SUMMARY---' => [
                'ytd_tax_deducted_current_employer' => $ytdTaxDeducted,
                'ytd_tax_deducted_previous_employer' => $previousEmployerTds,
                'total_ytd_tds' => $totalYtdTds,
            ],
            '---PROJECTION_INFO---' => [
                'remaining_months' => $remainingMonths,
            ],
        ]);
        
        // 7. Calculate via Tax Service
        $taxBreakdown = $this->taxService->calculateTDS(
            $totalAnnualSlabGross,
            $totalYtdTds,
            $remainingMonths,
            $regime,
            $deductions80C,
            $otherDeductions,
            $specialIncomes,
            $companyId,
            $financialYear,
            $dividendIncome
        );

        // 8. Attach detailed debug info
        $taxBreakdown['breakdown'] = [
            'projected_salary' => $projectedAnnualSalary,
            'previous_employer_taxable' => $previousEmployerTaxable,
            'previous_employer_details' => $previousIncomes,
            'previous_employer_proration_details' => $previousEmployerProrationDetails,
            'house_property_income' => $housePropertyIncome,
            'house_property_loss_applied' => ($regime === 'old') ? min($housePropertyLoss, 200000) : 0,
            'house_property_details' => $houseProperties,
            'additional_slab_income' => $additionalSlabIncome,
            'additional_slab_income_details' => $otherIncomes,
            'declared_income_amount' => $declaredIncomeAmount,
            'declared_income_details' => $declaredIncomeDetails,
            'previous_employer_tds' => $previousEmployerTds,
            'deductions_80c' => $deductions80C,
            'other_deductions' => $otherDeductions,
            'old_regime_total_relief' => $oldRegimeTotalRelief ?? 0,
            'old_regime_declarations_details' => $oldRegimeDetails ?? [],
            'declarations_details' => $declarations,
            'capital_gains_details' => $capitalGains,
            'total_annual_slab_gross' => $totalAnnualSlabGross,
            'total_ytd_tds' => $totalYtdTds,
        ];

        // dump('Comprehensive Aggregation Debug:', $taxBreakdown['breakdown']);

        \Log::info('--- Comprehensive Tax Aggregation Debug ---', [
            'employee_id' => $employee->id,
            'projected_current_salary' => $projectedAnnualSalary,
            'net_previous_employer_taxable' => $previousEmployerTaxable,
            'total_annual_slab_gross' => $totalAnnualSlabGross,
            'current_ytd_tds' => $ytdTaxDeducted,
            'previous_employer_tds' => $previousEmployerTds,
            'total_ytd_tds_combined' => $totalYtdTds,
            'remaining_months' => $remainingMonths,
            'calculated_monthly_tds' => $taxBreakdown['monthly_tds'] ?? 0,
        ]);

        return $taxBreakdown;
    }
}
