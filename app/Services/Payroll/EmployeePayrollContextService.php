<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\EmployeeSalaryStructure;
use App\Models\SalaryBasic;
use App\Models\State;
use App\Models\location;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Resolves payroll inputs from employee ID (SaaS-style single source).
 */
class EmployeePayrollContextService
{
    public function resolve(Employee $employee, ?string $monthYear = null): array
    {
        $employee->loadMissing(['company:id,company_name', 'location:id,state,city']);

        $monthYear = $monthYear ?: PayrollMonthYearHelper::formatFromDate(now());
        $firstDate = PayrollMonthYearHelper::toFirstDate($monthYear);

        $salaryBasic = app(EmployeeSalaryPackageService::class)
            ->salaryBasicForMonth($employee->id, $monthYear);
        $basicFromStructure = $this->basicFromActiveStructure($employee->id);
        $basicSalary = $this->resolveBasicAmount($employee, $salaryBasic, $basicFromStructure);

        $hraCityType = $this->resolveHraCityType($employee, $salaryBasic);
        $ptState = $this->resolveProfessionalTaxState($employee);

        return [
            'employee_id' => $employee->id,
            'staff_id' => $employee->staff_id,
            'company_id' => (int) $employee->company_id,
            'month_year' => $monthYear,
            'basic_salary' => $basicSalary,
            'basic_source' => $this->basicSource($employee, $salaryBasic, $basicFromStructure, $basicSalary),
            'hra_residence_city_type' => $hraCityType,
            'hra_rule_pct' => $hraCityType === 'metro' ? 50.0 : 40.0,
            'professional_tax_state' => $ptState,
            'tax_regime' => $employee->tax_regime ?? 'new',
            'pf_enabled' => (bool) ($employee->pf_enabled ?? true),
            'pf_wage_basis' => $employee->pf_wage_basis ?? StatutoryService::PF_WAGE_BASIS_CEILING,
            'pf_deduct_lop' => (bool) ($employee->pf_deduct_lop ?? false),
            'esi_enabled' => (bool) ($employee->esi_enabled ?? true),
            'esi_deduct_lop' => (bool) ($employee->esi_deduct_lop ?? false),
            'uan_number' => $employee->uan_number,
            'esic_number' => $employee->esic_number,
            'pan_number' => $employee->pan_number,
            'address_state' => trim((string) $employee->state),
            'address_city' => trim((string) $employee->city),
            'location_state' => $employee->location?->state,
            'payslip_type' => $salaryBasic?->payslip_type ?? $employee->payslip_type ?? 'Monthly',
            'hra_amount' => $salaryBasic ? round((float) ($salaryBasic->hra_amount ?? 0), 2) : 0,
            'ctc' => $salaryBasic ? round((float) ($salaryBasic->ctc ?? 0), 2) : 0,
            'has_salary_basic' => $salaryBasic && (float) $salaryBasic->basic_salary > 0,
            'salary_basic_id' => $salaryBasic?->id,
        ];
    }

    /**
     * Persist derived PT state / HRA type when profile fields are empty (keeps SaaS data consistent).
     */
    public function syncDerivedFields(Employee $employee, ?string $monthYear = null): Employee
    {
        $ctx = $this->resolve($employee, $monthYear);
        $dirty = false;

        if (empty(trim((string) $employee->professional_tax_state)) && $ctx['professional_tax_state'] !== 'default') {
            $employee->professional_tax_state = $ctx['professional_tax_state'];
            $dirty = true;
        }

        if (empty($employee->hra_residence_city_type) || ! in_array($employee->hra_residence_city_type, ['metro', 'non_metro'], true)) {
            $employee->hra_residence_city_type = $ctx['hra_residence_city_type'];
            $dirty = true;
        }

        if ($dirty) {
            $employee->save();
        }

        return $employee->fresh();
    }

    public function resolveBasicAmount(Employee $employee, ?SalaryBasic $salaryBasic, float $fromStructure): float
    {
        if ($salaryBasic && (float) $salaryBasic->basic_salary > 0) {
            return round((float) $salaryBasic->basic_salary, 2);
        }

        if ((float) $employee->basic_salary > 0) {
            return round((float) $employee->basic_salary, 2);
        }

        if ($fromStructure > 0) {
            return round($fromStructure, 2);
        }

        return 0.0;
    }

    protected function basicSource(Employee $employee, ?SalaryBasic $salaryBasic, float $fromStructure, float $resolved): string
    {
        if ($salaryBasic && (float) $salaryBasic->basic_salary > 0 && abs((float) $salaryBasic->basic_salary - $resolved) < 0.01) {
            return 'salary_basic';
        }
        if ((float) $employee->basic_salary > 0 && abs((float) $employee->basic_salary - $resolved) < 0.01) {
            return 'employee_profile';
        }
        if ($fromStructure > 0 && abs($fromStructure - $resolved) < 0.01) {
            return 'salary_structure';
        }

        return 'none';
    }

    protected function basicFromActiveStructure(int $employeeId): float
    {
        $row = EmployeeSalaryStructure::query()
            ->where('employee_id', $employeeId)
            ->where('is_active', true)
            ->whereHas('salaryComponent', fn ($q) => $q->where('code', 'BASIC')->where('type', 'earning'))
            ->with('salaryComponent:id,code,type')
            ->first();

        return $row ? round((float) $row->amount, 2) : 0.0;
    }

    public function resolveHraCityType(Employee $employee, ?SalaryBasic $salaryBasic = null): string
    {
        if (in_array($employee->hra_residence_city_type, ['metro', 'non_metro'], true)) {
            return $employee->hra_residence_city_type;
        }

        if ($salaryBasic && in_array($salaryBasic->hra_city_type, ['metro', 'non_metro'], true)) {
            return $salaryBasic->hra_city_type;
        }

        if ($this->cityIsMetro($employee->city)) {
            return 'metro';
        }

        if ($employee->location && $this->cityIsMetro($employee->location->city)) {
            return 'metro';
        }

        return 'non_metro';
    }

    protected function cityIsMetro(?string $city): bool
    {
        $city = Str::lower(trim((string) $city));
        if ($city === '') {
            return false;
        }

        foreach (config('payroll.metro_cities', []) as $metro) {
            if (Str::contains($city, Str::lower($metro))) {
                return true;
            }
        }

        return false;
    }

    public function resolveProfessionalTaxState(Employee $employee): string
    {
        $candidates = [
            trim((string) $employee->professional_tax_state),
            trim((string) $employee->state),
            trim((string) $employee->location?->state),
        ];

        foreach ($candidates as $raw) {
            $normalized = $this->normalizeStateName($raw);
            if ($normalized !== '') {
                return $normalized;
            }
        }

        return 'default';
    }

    public function normalizeStateName(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }

        static $stateMap = null;
        if ($stateMap === null) {
            $stateMap = State::where('country_id', 99)->pluck('name')
                ->mapWithKeys(fn ($name) => [Str::lower($name) => $name])
                ->all();
        }

        $key = Str::lower($raw);
        if (isset($stateMap[$key])) {
            return $stateMap[$key];
        }

        foreach ($stateMap as $lower => $canonical) {
            if (Str::contains($key, $lower) || Str::contains($lower, $key)) {
                return $canonical;
            }
        }

        return $raw;
    }
}
