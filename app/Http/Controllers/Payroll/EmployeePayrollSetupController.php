<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Payroll\DesignationSalaryDefaultController;
use App\Models\CompanyPerquisiteDefinition;
use App\Models\Employee;
use App\Models\EmployeePerquisiteAssignment;
use App\Models\EmployeeSalaryStructure;
use App\Models\SalaryBasic;
use App\Models\SalaryComponent;
use App\Models\SalaryStructure;
use App\Models\Company;
use App\Services\Payroll\ComponentAmountResolver;
use App\Services\Payroll\EmployeePayrollContextService;
use App\Services\Payroll\PayrollMonthYearHelper;
use App\Services\Payroll\PayrollOrganizationScope;
use App\Services\Payroll\PerquisiteRuleCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeePayrollSetupController extends Controller
{
    public function load(Employee $employee)
    {
        $this->authorizeEmployee($employee);

        $employee->load(['company:id,company_name', 'designation:id,designation_name']);

        $branchCompanyId = $employee->company_id;
        $masterCompanyId = PayrollOrganizationScope::masterCompanyIdForBranch($branchCompanyId)
            ?? $branchCompanyId;

        $designationDefaults = DesignationSalaryDefaultController::defaultsForEmployee(
            $masterCompanyId,
            $employee->designation_id
        );

        $masterCompanyIds = array_values(array_filter(array_unique([
            $masterCompanyId,
            $employee->company_id,
            auth()->user()?->company_id,
        ])));

        $allowanceMasters = SalaryComponent::whereIn('company_id', $masterCompanyIds)
            ->allowances()
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderBy('payslip_order')
            ->orderBy('name')
            ->get();

        $perquisiteMasters = CompanyPerquisiteDefinition::whereIn('company_id', $masterCompanyIds)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get();

        $activeAllowances = EmployeeSalaryStructure::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->get()
            ->keyBy('salary_component_id');

        $activePerquisites = EmployeePerquisiteAssignment::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->get()
            ->keyBy('perquisite_definition_id');

        $structures = SalaryStructure::where('company_id', $masterCompanyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $currentStructureId = EmployeeSalaryStructure::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->whereNotNull('salary_structure_id')
            ->value('salary_structure_id');

        $payrollCtx = app(EmployeePayrollContextService::class)->resolve($employee);
        $basicForHra = (float) $payrollCtx['basic_salary'];
        $latestSalaryRow = SalaryBasic::where('employee_id', $employee->id)->orderByDesc('first_date')->first();
        $hraCity = $payrollCtx['hra_residence_city_type'];
        $hraPct = (float) $payrollCtx['hra_rule_pct'];
        $savedHraAmount = $latestSalaryRow ? $latestSalaryRow->resolvedHraAmount() : null;

        return response()->json([
            'employee' => [
                'id' => $employee->id,
                'name' => trim($employee->first_name . ' ' . $employee->last_name),
                'staff_id' => $employee->staff_id,
                'branch' => $employee->company?->company_name,
                'company' => PayrollOrganizationScope::masterCompanyLabel(),
                'designation' => $employee->designation?->designation_name,
                'hra_residence_city_type' => $hraCity,
                'professional_tax_state' => $payrollCtx['professional_tax_state'],
                'basic_salary_for_hra' => round($basicForHra, 2),
                'basic_salary_source' => $payrollCtx['basic_source'],
                'basic_salary_for_hra_formatted' => $this->formatMoney($basicForHra),
                'hra_rule_pct' => $hraPct,
            ],
            'structures' => $structures,
            'current_structure_id' => $currentStructureId,
            'allowances' => $allowanceMasters->map(function ($master) use ($designationDefaults, $activeAllowances, $basicForHra, $hraPct, $hraCity, $savedHraAmount) {
                $max = $this->allowanceBranchMax($master, $designationDefaults, $basicForHra);
                $current = $activeAllowances->get($master->id);
                $codeUpper = strtoupper(trim((string) $master->code));

                if ($current) {
                    $assigned = (float) $current->amount;
                } elseif ($codeUpper === 'HRA' && $savedHraAmount !== null && $savedHraAmount > 0) {
                    $assigned = round($savedHraAmount, 2);
                } elseif ($codeUpper === 'HRA' && $basicForHra > 0) {
                    $rawHra = round($basicForHra * ($hraPct / 100), 2);
                    $assigned = $rawHra;
                } else {
                    $assigned = $max;
                }

                $hraHint = null;
                if ($codeUpper === 'HRA') {
                    if ($basicForHra > 0 || ($savedHraAmount !== null && $savedHraAmount > 0)) {
                        $rawHra = $savedHraAmount ?? round($basicForHra * ($hraPct / 100), 2);
                        $suggested = $rawHra;
                        $hraHint = __('Suggested HRA: ₹:amt (:pct% of basic :basic).', [
                            'amt' => number_format($suggested, 2),
                            'pct' => rtrim(rtrim(number_format($hraPct, 1), '0'), '.'),
                            'basic' => $this->formatMoney($basicForHra),
                        ]);
                    } else {
                        $hraHint = __('Set monthly basic salary first. HRA suggestion uses :pct% of basic for :city.', [
                            'pct' => rtrim(rtrim(number_format($hraPct, 1), '0'), '.'),
                            'city' => $hraCity === 'metro' ? __('metro city') : __('non-metro city'),
                        ]);
                    }
                }

                $pctNote = null;
                if (ComponentAmountResolver::isPercentageType($master)) {
                    $pct = ComponentAmountResolver::percentageValue($master);
                    if ($basicForHra <= 0) {
                        $pctNote = __(':pct% of basic — set employee basic salary to calculate amount.', [
                            'pct' => rtrim(rtrim(number_format($pct, 2), '0'), '.'),
                        ]);
                    }
                }

                return [
                    'salary_component_id' => $master->id,
                    'code' => $master->code,
                    'name' => $master->name,
                    'category' => $master->category,
                    'calculation_type' => $master->calculation_type,
                    'payment_frequency' => ComponentAmountResolver::paymentFrequencyLabel($master->payment_frequency ?? 'monthly'),
                    'unit_type' => $master->unit_type,
                    'unit_label' => $this->basisLabel($master),
                    'branch_max' => $max,
                    'branch_max_formatted' => ComponentAmountResolver::isPercentageType($master) && $basicForHra > 0
                        ? $this->formatMoney($max).' ('.rtrim(rtrim(number_format(ComponentAmountResolver::percentageValue($master), 2), '0'), '.').'% '.__('of basic').')'
                        : ($pctNote ?: $this->formatMoney($max)),
                    'amount' => $assigned,
                    'is_assigned' => (bool) $current,
                    'is_esic_applicable' => $current && $current->is_esic_applicable !== null ? (bool) $current->is_esic_applicable : (bool) $master->is_esic_applicable,
                    'hra_hint' => $hraHint,
                    'duration_from_month' => $current ? PayrollMonthYearHelper::formatFromDate($current->effective_from) : '',
                    'duration_to_month' => $current && $current->effective_to
                        ? PayrollMonthYearHelper::formatFromDate($current->effective_to)
                        : ($current ? PayrollMonthYearHelper::formatFromDate($current->effective_from) : ''),
                ];
            })->values(),
            'perquisites' => $perquisiteMasters->map(function ($master) use ($activePerquisites, $basicForHra) {
                $max = $this->perquisiteBranchMax($master, $basicForHra);
                $current = $activePerquisites->get($master->id);
                $assigned = $current ? (float) $current->assigned_amount : $max;

                $pctNote = null;
                if (ComponentAmountResolver::isPercentageType($master)) {
                    $pct = ComponentAmountResolver::percentageValue($master);
                    if ($basicForHra <= 0) {
                        $pctNote = __(':pct% of basic — set employee basic salary to calculate amount.', [
                            'pct' => rtrim(rtrim(number_format($pct, 2), '0'), '.'),
                        ]);
                    }
                }

                $rule = null;
                if (PerquisiteRuleCalculator::isRuleBased($master)) {
                    $inputs = PerquisiteRuleCalculator::resolveInputs($master, $current->meta['rule_inputs'] ?? null);
                    $calc = PerquisiteRuleCalculator::calculate($master->category, $inputs, $basicForHra);
                    $rule = ['inputs' => $inputs, 'formula' => $calc['formula']];
                    $max = $calc['amount'];
                    $assigned = $calc['amount'];
                    $pctNote = __('As per IT rule chart');
                }

                return [
                    'perquisite_definition_id' => $master->id,
                    'code' => $master->code,
                    'name' => $master->name,
                    'category' => $master->category,
                    'valuation_method' => $master->valuation_method,
                    'rule_based' => $rule !== null,
                    'rule' => $rule,
                    'basic_salary' => round($basicForHra, 2),
                    'payment_frequency' => ComponentAmountResolver::paymentFrequencyLabel($master->payment_frequency ?? 'monthly'),
                    'unit_type' => $master->unit_type,
                    'unit_label' => $this->basisLabel($master),
                    'branch_max' => $max,
                    'branch_max_formatted' => ComponentAmountResolver::isPercentageType($master) && $basicForHra > 0
                        ? $this->formatMoney($max).' ('.rtrim(rtrim(number_format(ComponentAmountResolver::percentageValue($master), 2), '0'), '.').'% '.__('of basic').')'
                        : ($pctNote ?: $this->formatMoney($max)),
                    'amount' => $assigned,
                    'is_assigned' => (bool) $current,
                    'duration_from_month' => $current ? PayrollMonthYearHelper::formatFromDate($current->effective_from) : '',
                    'duration_to_month' => $current && $current->effective_to
                        ? PayrollMonthYearHelper::formatFromDate($current->effective_to)
                        : ($current ? PayrollMonthYearHelper::formatFromDate($current->effective_from) : ''),
                ];
            })->values(),
        ]);
    }

    public function store(Request $request, Employee $employee)
    {
        $this->authorizeEmployee($employee);

        if (!auth()->user()->can('modify-details-employee')) {
            return response()->json(['errors' => [__('You are not authorized to update payroll mapping.')]]);
        }

        $request->validate([
            'save_section' => 'nullable|in:allowances,perquisites,all',
            'salary_structure_id' => 'nullable|integer',
            'allowances' => 'nullable|array',
            'allowances.*.salary_component_id' => 'required|integer',
            'allowances.*.amount' => 'nullable|numeric|min:0',
            'allowances.*.enabled' => 'nullable',
            'allowances.*.is_esic_applicable' => 'nullable',
            'allowances.*.duration_from_month' => 'nullable|string',
            'allowances.*.duration_to_month' => 'nullable|string',
            'perquisites' => 'nullable|array',
            'perquisites.*.perquisite_definition_id' => 'required|integer',
            'perquisites.*.amount' => 'nullable|numeric|min:0',
            'perquisites.*.enabled' => 'nullable',
            'perquisites.*.duration_from_month' => 'nullable|string',
            'perquisites.*.duration_to_month' => 'nullable|string',
            'perquisites.*.rule_inputs' => 'nullable|array',
        ]);

        $masterCompanyId = PayrollOrganizationScope::masterCompanyIdForBranch($employee->company_id)
            ?? $employee->company_id;

        if ($request->filled('salary_structure_id')) {
            $structureValid = SalaryStructure::where('id', $request->salary_structure_id)
                ->where('company_id', $masterCompanyId)
                ->where('is_active', true)
                ->exists();
            if (!$structureValid) {
                return response()->json(['errors' => [__('Selected salary structure is not valid for this company.')]]);
            }
        }

        $designationDefaults = DesignationSalaryDefaultController::defaultsForEmployee(
            $masterCompanyId,
            $employee->designation_id
        );

        $section = $request->input('save_section', 'all');

        $errors = $this->validateAssignmentAmounts($request, $employee, $designationDefaults, $masterCompanyId, $section);
        if ($errors) {
            return response()->json(['errors' => $errors]);
        }

        DB::transaction(function () use ($request, $employee, $designationDefaults, $masterCompanyId, $section) {
            if (in_array($section, ['all', 'allowances'], true)) {
                $this->saveAllowances($request, $employee, $designationDefaults, $masterCompanyId);
            }
            if (in_array($section, ['all', 'perquisites'], true)) {
                $this->savePerquisites($request, $employee, $masterCompanyId);
            }
        });

        $msg = match ($section) {
            'allowances' => __('Allowances saved successfully.'),
            'perquisites' => __('Perquisites saved successfully.'),
            default => __('Employee payroll mapped successfully for this branch.'),
        };

        return response()->json(['success' => $msg]);
    }

    protected function validateAssignmentAmounts(Request $request, Employee $employee, array $designationDefaults, int $masterCompanyId, string $section = 'all'): array
    {
        $errors = [];

        if (in_array($section, ['all', 'allowances'], true)) {
            foreach ($request->input('allowances', []) as $row) {
                if (!$this->isRowEnabled($row)) {
                    continue;
                }

                $masterCompanyIds = array_values(array_filter(array_unique([$masterCompanyId, $employee->company_id, auth()->user()?->company_id])));
                $component = SalaryComponent::whereIn('company_id', $masterCompanyIds)
                    ->allowances()
                    ->where('is_active', true)
                    ->whereNull('deleted_at')
                    ->find($row['salary_component_id'] ?? null);

                if (!$component) {
                    $errors[] = __('Allowance is not valid for this company.');

                    continue;
                }

                $basic = (float) app(EmployeePayrollContextService::class)->resolve($employee)['basic_salary'];
                $max = $this->allowanceBranchMax($component, $designationDefaults, $basic);
                $amount = round((float) ($row['amount'] ?? 0), 2);

                if ($amount <= 0) {
                    $errors[] = __(':name: enter assigned amount greater than zero.', ['name' => $component->name]);

                    continue;
                }



                $errors = array_merge($errors, $this->validateDurationFields($row, $component->name));
            }
        }

        if (in_array($section, ['all', 'perquisites'], true)) {
            foreach ($request->input('perquisites', []) as $row) {
                if (!$this->isRowEnabled($row)) {
                    continue;
                }

                $masterCompanyIds = array_values(array_filter(array_unique([$masterCompanyId, $employee->company_id, auth()->user()?->company_id])));
                $def = CompanyPerquisiteDefinition::whereIn('company_id', $masterCompanyIds)
                    ->where('is_active', true)
                    ->whereNull('deleted_at')
                    ->find($row['perquisite_definition_id'] ?? null);

                if (!$def) {
                    $errors[] = __('Perquisite is not valid for this company.');

                    continue;
                }

                $basic = (float) app(EmployeePayrollContextService::class)->resolve($employee)['basic_salary'];

                if (PerquisiteRuleCalculator::isRuleBased($def)) {
                    $inputs = PerquisiteRuleCalculator::resolveInputs($def, $row['rule_inputs'] ?? null);
                    if ($def->category === 'accommodation'
                        && $inputs['accommodation_type'] !== 'central_govt'
                        && $basic <= 0) {
                        $errors[] = __(':name: set employee basic salary first (accommodation value is a % of salary).', ['name' => $def->name]);

                        continue;
                    }

                    $errors = array_merge($errors, $this->validateDurationFields($row, $def->name));

                    continue;
                }

                $max = $this->perquisiteBranchMax($def, $basic);
                $amount = round((float) ($row['amount'] ?? 0), 2);

                if ($amount <= 0) {
                    $errors[] = __(':name: enter assigned amount greater than zero.', ['name' => $def->name]);

                    continue;
                }



                $errors = array_merge($errors, $this->validateDurationFields($row, $def->name));
            }
        }

        return $errors;
    }

    protected function validateDurationFields(array $row, string $label): array
    {
        $errors = [];
        $from = trim($row['duration_from_month'] ?? '');
        $to = trim($row['duration_to_month'] ?? '');

        if ($from === '') {
            $errors[] = __(':name: duration from (month-year) is required.', ['name' => $label]);

            return $errors;
        }
        if ($to === '') {
            $errors[] = __(':name: duration to (month-year) is required.', ['name' => $label]);

            return $errors;
        }
        if (!PayrollMonthYearHelper::isValid($from)) {
            $errors[] = __(':name: invalid duration from. Use month-year (e.g. 05-2026).', ['name' => $label]);
        }
        if (!PayrollMonthYearHelper::isValid($to)) {
            $errors[] = __(':name: invalid duration to. Use month-year (e.g. 12-2026).', ['name' => $label]);
        }
        if (
            PayrollMonthYearHelper::isValid($from) && PayrollMonthYearHelper::isValid($to)
            && !PayrollMonthYearHelper::fromNotAfterTo($from, $to)
        ) {
            $errors[] = __(':name: duration from cannot be after duration to.', ['name' => $label]);
        }

        return $errors;
    }

    protected function isRowEnabled(array $row): bool
    {
        $enabled = $row['enabled'] ?? false;

        return filter_var($enabled, FILTER_VALIDATE_BOOLEAN);
    }

    protected function allowanceBranchMax(SalaryComponent $component, array $designationDefaults, float $basicSalary = 0): float
    {
        if (isset($designationDefaults[$component->id])) {
            return round((float) $designationDefaults[$component->id], 2);
        }

        return round(ComponentAmountResolver::resolveMonthlyAmount($component, $basicSalary), 2);
    }

    protected function perquisiteBranchMax(CompanyPerquisiteDefinition $definition, float $basicSalary = 0): float
    {
        return round(ComponentAmountResolver::resolveMonthlyAmount($definition, $basicSalary), 2);
    }

    protected function formatMoney(float $amount): string
    {
        return '₹' . number_format($amount, 2);
    }

    protected function saveAllowances(Request $request, Employee $employee, array $designationDefaults, int $masterCompanyId): void
    {
        EmployeeSalaryStructure::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->update(['is_active' => false, 'effective_to' => now()->subDay()]);

        foreach ($request->input('allowances', []) as $row) {
            if (!$this->isRowEnabled($row) || (float) ($row['amount'] ?? 0) <= 0) {
                continue;
            }

            $componentId = $row['salary_component_id'];
            $masterCompanyIds = array_values(array_filter(array_unique([$masterCompanyId, $employee->company_id, auth()->user()?->company_id])));
            $master = SalaryComponent::whereIn('company_id', $masterCompanyIds)
                ->allowances()
                ->findOrFail($componentId);
            $basic = (float) app(EmployeePayrollContextService::class)->resolve($employee)['basic_salary'];
            $max = $this->allowanceBranchMax($master, $designationDefaults, $basic);
            $amount = round((float) $row['amount'], 2);
            $fromMonth = trim($row['duration_from_month'] ?? '');
            $toMonth = trim($row['duration_to_month'] ?? '');

            EmployeeSalaryStructure::create([
                'company_id' => $employee->company_id,
                'employee_id' => $employee->id,
                'salary_structure_id' => $request->salary_structure_id,
                'salary_component_id' => $componentId,
                'amount' => $amount,
                'designation_max_amount' => $max,
                'effective_from' => PayrollMonthYearHelper::toFirstDate($fromMonth),
                'effective_to' => PayrollMonthYearHelper::toLastDateOfMonth($toMonth),
                'is_active' => true,
                'is_esic_applicable' => $row['is_esic_applicable'] ?? 0,
            ]);
        }
    }

    protected function savePerquisites(Request $request, Employee $employee, int $masterCompanyId): void
    {
        EmployeePerquisiteAssignment::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->update(['is_active' => false, 'effective_to' => now()->subDay()]);

        foreach ($request->input('perquisites', []) as $row) {
            if (!$this->isRowEnabled($row)) {
                continue;
            }

            $masterCompanyIds = array_values(array_filter(array_unique([$masterCompanyId, $employee->company_id, auth()->user()?->company_id])));
            $def = CompanyPerquisiteDefinition::whereIn('company_id', $masterCompanyIds)
                ->findOrFail($row['perquisite_definition_id']);
            $basic = (float) app(EmployeePayrollContextService::class)->resolve($employee)['basic_salary'];
            $meta = null;

            if (PerquisiteRuleCalculator::isRuleBased($def)) {
                // Value is always recalculated on the server from the chart; the posted amount is ignored.
                $inputs = PerquisiteRuleCalculator::resolveInputs($def, $row['rule_inputs'] ?? null);
                $calc = PerquisiteRuleCalculator::calculate($def->category, $inputs, $basic);
                $max = $calc['amount'];
                $amount = $calc['amount'];
                $meta = [
                    'rule_inputs' => $inputs,
                    'formula' => $calc['formula'],
                    'salary_used' => round($basic, 2),
                ];
            } else {
                if ((float) ($row['amount'] ?? 0) <= 0) {
                    continue;
                }
                $max = $this->perquisiteBranchMax($def, $basic);
                $amount = round((float) $row['amount'], 2);
            }
            $fromMonth = trim($row['duration_from_month'] ?? '');
            $toMonth = trim($row['duration_to_month'] ?? '');

            EmployeePerquisiteAssignment::create([
                'company_id' => $employee->company_id,
                'employee_id' => $employee->id,
                'perquisite_definition_id' => $row['perquisite_definition_id'],
                'assigned_amount' => $amount,
                'designation_max_amount' => $max,
                'meta' => $meta,
                'effective_from' => PayrollMonthYearHelper::toFirstDate($fromMonth),
                'effective_to' => PayrollMonthYearHelper::toLastDateOfMonth($toMonth),
                'is_active' => true,
                'status' => 'approved',
            ]);
        }
    }

    protected function authorizeEmployee(Employee $employee): void
    {
        if (!auth()->user()->can('view-details-employee') && !auth()->user()->can('modify-details-employee')) {
            abort(403, __('You are not authorized'));
        }

        $user = auth()->user();
        if ($user->company_id) {
            $allowedIds = \App\Models\Company::accessibleIds($user);
            if ($user->userType === 'company') {
                $allowedIds[] = (int) $user->company_id;
            }
            if (!in_array((int) $employee->company_id, $allowedIds, true)) {
                abort(403, __('Employee does not belong to your branch.'));
            }
        }
    }

    protected function basisLabel(SalaryComponent|CompanyPerquisiteDefinition $item): string
    {
        $calcType = $item->calculation_type ?? $item->valuation_method ?? 'fixed';

        if ($calcType === 'per_unit') {
            $label = ComponentAmountResolver::unitTypeLabel($item->unit_type ?? 'none');
            $rate = (float) ($item->unit_rate ?? 0);
            $units = (float) ($item->units_per_period ?? 0);
            if ($rate > 0 && $units > 0) {
                return $label . ' · ₹' . number_format($rate, 2) . ' × ' . number_format($units, 0);
            }

            return $label;
        }

        if ($calcType === 'percentage') {
            $pct = ComponentAmountResolver::percentageValue($item);

            return rtrim(rtrim(number_format($pct, 2), '0'), '.').'% '.__('of Basic');
        }

        return __('Fixed amount');
    }
}
