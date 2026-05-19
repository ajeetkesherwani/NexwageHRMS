<?php

namespace App\Imports;

use App\Http\Controllers\Payroll\DesignationSalaryDefaultController;
use App\Models\Employee;
use App\Models\EmployeeSalaryStructure;
use App\Models\SalaryComponent;
use App\Models\SalaryStructure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class EmployeeSalariesImport implements ToCollection, WithHeadingRow
{
    public array $errors = [];

    public int $imported = 0;

    public function __construct(protected ?int $scopedCompanyId = null) {}

    public function collection(Collection $rows)
    {
        $byEmployee = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $staffId = trim((string) ($row['staff_id'] ?? $row['employee_id'] ?? ''));

            if ($staffId === '') {
                continue;
            }

            $byEmployee[$staffId]['rows'][] = ['line' => $line, 'row' => $row];
        }

        DB::transaction(function () use ($byEmployee) {
            foreach ($byEmployee as $staffId => $bundle) {
                $employee = Employee::query()
                    ->when($this->scopedCompanyId, fn ($q) => $q->where('company_id', $this->scopedCompanyId))
                    ->where(function ($q) use ($staffId) {
                        $q->where('id', $staffId)->orWhere('employee_id', $staffId);
                    })
                    ->first();

                if (! $employee) {
                    $this->errors[] = "Employee {$staffId} not found.";

                    continue;
                }

                $designationDefaults = DesignationSalaryDefaultController::defaultsForEmployee(
                    $employee->company_id,
                    $employee->designation_id
                );

                $structureId = null;
                $effectiveFrom = now()->format('Y-m-d');

                foreach ($bundle['rows'] as $item) {
                    $row = $item['row'];
                    $line = $item['line'];
                    $code = strtoupper(trim((string) ($row['component_code'] ?? '')));
                    $amount = (float) ($row['amount'] ?? 0);

                    if ($code === '' || $amount <= 0) {
                        continue;
                    }

                    $component = SalaryComponent::where('company_id', $employee->company_id)
                        ->where('code', $code)
                        ->first();

                    if (! $component) {
                        $this->errors[] = "Line {$line}: component {$code} not found.";

                        continue;
                    }

                    $max = $designationDefaults[$component->id] ?? null;
                    if ($max !== null && $amount > (float) $max) {
                        $this->errors[] = "Line {$line}: amount {$amount} exceeds designation max {$max} for {$code}.";

                        continue;
                    }

                    if (! empty($row['effective_from'])) {
                        $effectiveFrom = $row['effective_from'];
                    }

                    if (! empty($row['structure_name'])) {
                        $structure = SalaryStructure::where('company_id', $employee->company_id)
                            ->where('name', trim($row['structure_name']))
                            ->first();
                        $structureId = $structure?->id;
                    }

                    EmployeeSalaryStructure::where('employee_id', $employee->id)
                        ->where('salary_component_id', $component->id)
                        ->where('is_active', true)
                        ->update(['is_active' => false, 'effective_to' => now()->subDay()]);

                    EmployeeSalaryStructure::create([
                        'company_id' => $employee->company_id,
                        'employee_id' => $employee->id,
                        'salary_structure_id' => $structureId,
                        'salary_component_id' => $component->id,
                        'amount' => $amount,
                        'designation_max_amount' => $max,
                        'effective_from' => $effectiveFrom,
                        'is_active' => true,
                    ]);

                    $this->imported++;
                }
            }
        });
    }
}
