<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\EmployeeSalaryStructure;
use App\Models\SalaryAllowance;
use App\Models\SalaryBasic;
use App\Models\SalaryOtherPayment;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Builds monthly earnings from Employee → Set Salary (salary_basics) as primary source,
 * then allowances & optional structure extras.
 */
class EmployeeSalaryPackageService
{
    public const PRIMARY_EARNING_CODES = ['BASIC', 'HRA', 'HOUSE_RENT', 'HOUSE_RENT_ALLOWANCE'];

    public function salaryBasicForMonth(int $employeeId, string $monthYear): ?SalaryBasic
    {
        $firstDate = PayrollMonthYearHelper::toFirstDate($monthYear);

        $byMonth = SalaryBasic::where('employee_id', $employeeId)
            ->where('month_year', $monthYear)
            ->orderByDesc('id')
            ->first();

        if ($byMonth) {
            return $byMonth;
        }

        $byDate = SalaryBasic::where('employee_id', $employeeId)
            ->whereNotNull('first_date')
            ->whereDate('first_date', '<=', $firstDate)
            ->orderByDesc('first_date')
            ->orderByDesc('id')
            ->first();

        if ($byDate) {
            return $byDate;
        }

        return SalaryBasic::where('employee_id', $employeeId)
            ->orderByRaw('COALESCE(first_date, created_at) DESC')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return array{earnings: array, basic_salary: float, gross: float, used_salary_basic: bool}
     */
    public function buildEarnings(
        Employee $employee,
        string $monthYear,
        Collection $structures,
        float $prorateFactor
    ): array {
        $salaryBasic = $this->salaryBasicForMonth($employee->id, $monthYear);
        $earnings = [];
        $gross = 0.0;
        $basicSalary = 0.0;
        $usedSalaryBasic = false;

        if ($salaryBasic && (float) $salaryBasic->basic_salary > 0) {
            $usedSalaryBasic = true;
            $basicFixed = (float) $salaryBasic->basic_salary;
            $basicSalary = round($basicFixed * $prorateFactor, 2);
            $gross += $basicSalary;

            $earnings['BASIC'] = [
                'name' => __('Basic Salary'),
                'fixed_amount' => $basicFixed,
                'calculated_amount' => $basicSalary,
                'source' => 'salary_basic',
            ];

            $hraFixed = (float) ($salaryBasic->hra_amount ?? 0);
            if ($hraFixed <= 0) {
                $hraFixed = SalaryBasic::suggestedMonthlyHra(
                    $salaryBasic->hra_city_type,
                    $basicFixed
                );
            }
            if ($hraFixed > 0) {
                $hraCalc = round($hraFixed * $prorateFactor, 2);
                $gross += $hraCalc;
                $earnings['HRA'] = [
                    'name' => __('House Rent Allowance (HRA)'),
                    'fixed_amount' => $hraFixed,
                    'calculated_amount' => $hraCalc,
                    'source' => 'salary_basic',
                ];
            }
        }

        foreach ($this->allowancesForMonth($employee->id, $monthYear) as $allowance) {
            $title = trim((string) $allowance->allowance_title);
            $code = 'ALW_' . $allowance->id;
            $amount = round((float) $allowance->allowance_amount * $prorateFactor, 2);
            if ($amount <= 0) {
                continue;
            }
            if ($this->isDuplicateHraLine($title, $earnings)) {
                continue;
            }
            $earnings[$code] = [
                'name' => $title,
                'fixed_amount' => (float) $allowance->allowance_amount,
                'calculated_amount' => $amount,
                'source' => 'salary_allowance',
                'is_esic_applicable' => (bool) $allowance->is_esic_applicable,
            ];
            $gross += $amount;
        }

        if ($usedSalaryBasic) {
            foreach ($structures->where('salaryComponent.type', 'earning') as $struct) {
                $code = strtoupper((string) $struct->salaryComponent->code);
                if ($this->isPrimaryEarningCode($code)) {
                    continue;
                }
                $amount = round((float) $struct->amount * $prorateFactor, 2);
                if ($amount <= 0) {
                    continue;
                }
                $earnings[$code] = [
                    'name' => $struct->salaryComponent->name,
                    'fixed_amount' => (float) $struct->amount,
                    'calculated_amount' => $amount,
                    'source' => 'salary_structure',
                    'is_pf_applicable' => (bool) $struct->salaryComponent->is_pf_applicable,
                    'is_esic_applicable' => $struct->is_esic_applicable !== null 
                        ? (bool) $struct->is_esic_applicable 
                        : (bool) $struct->salaryComponent->is_esic_applicable,
                ];
                $gross += $amount;
            }
        } else {
            foreach ($structures->where('salaryComponent.type', 'earning') as $struct) {
                $amount = round((float) $struct->amount * $prorateFactor, 2);
                if ($amount <= 0) {
                    continue;
                }
                $code = strtoupper((string) $struct->salaryComponent->code);
                $earnings[$code] = [
                    'name' => $struct->salaryComponent->name,
                    'fixed_amount' => (float) $struct->amount,
                    'calculated_amount' => $amount,
                    'source' => 'salary_structure',
                    'is_pf_applicable' => (bool) $struct->salaryComponent->is_pf_applicable,
                    'is_esic_applicable' => $struct->is_esic_applicable !== null 
                        ? (bool) $struct->is_esic_applicable 
                        : (bool) $struct->salaryComponent->is_esic_applicable,
                ];
                $gross += $amount;
                if ($code === 'BASIC') {
                    $basicSalary = $amount;
                }
            }
        }

        if ($basicSalary <= 0 && isset($earnings['BASIC'])) {
            $basicSalary = $earnings['BASIC']['calculated_amount'];
        }

        foreach ($this->otherPaymentsForMonth($employee->id, $monthYear) as $payment) {
            $amount = round((float) $payment->other_payment_amount, 2);
            if ($amount <= 0) {
                continue;
            }
            $code = 'OTHER_' . $payment->id;
            $earnings[$code] = [
                'name' => $payment->other_payment_title,
                'fixed_amount' => $amount,
                'calculated_amount' => $amount,
                'source' => 'other_payment',
            ];
            $gross += $amount;
        }

        return [
            'earnings' => $earnings,
            'basic_salary' => $basicSalary,
            'gross' => round($gross, 2),
            'used_salary_basic' => $usedSalaryBasic,
            'salary_basic' => $salaryBasic,
        ];
    }

    protected function isPrimaryEarningCode(string $code): bool
    {
        if (in_array($code, self::PRIMARY_EARNING_CODES, true)) {
            return true;
        }

        return Str::startsWith($code, 'HRA');
    }

    protected function isDuplicateHraLine(string $title, array $earnings): bool
    {
        if (!isset($earnings['HRA'])) {
            return false;
        }

        return Str::contains(Str::lower($title), 'hra')
            || Str::contains(Str::lower($title), 'house rent');
    }

    protected function allowancesForMonth(int $employeeId, string $monthYear): Collection
    {
        $exact = SalaryAllowance::where('employee_id', $employeeId)
            ->where('month_year', $monthYear)
            ->get();

        if ($exact->isNotEmpty()) {
            return $exact;
        }

        $firstDate = PayrollMonthYearHelper::toFirstDate($monthYear);
        $latestFirst = SalaryAllowance::where('employee_id', $employeeId)
            ->whereNotNull('first_date')
            ->whereDate('first_date', '<=', $firstDate)
            ->max('first_date');

        if (!$latestFirst) {
            return collect();
        }

        return SalaryAllowance::where('employee_id', $employeeId)
            ->whereDate('first_date', $latestFirst)
            ->get();
    }

    protected function otherPaymentsForMonth(int $employeeId, string $monthYear): Collection
    {
        $firstDate = PayrollMonthYearHelper::toFirstDate($monthYear);

        $payments = SalaryOtherPayment::where('employee_id', $employeeId)
            ->where(function ($q) use ($monthYear, $firstDate) {
                $q->where('month_year', $monthYear)
                    ->orWhere(function ($q2) use ($firstDate) {
                        $q2->whereNotNull('first_date')->whereDate('first_date', '<=', $firstDate);
                    });
            })
            ->get();

        return $payments;
    }
}
