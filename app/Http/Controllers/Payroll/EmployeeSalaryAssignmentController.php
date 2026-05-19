<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Imports\EmployeeSalariesImport;
use App\Models\Employee;
use App\Models\EmployeeSalaryStructure;
use App\Models\SalaryComponent;
use App\Models\SalaryStructure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeSalaryAssignmentController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
    }

    public function index()
    {
        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        $companyId = auth()->user()->company_id;
        $structures = SalaryStructure::when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'company_id']);

        return view('settings.payroll.employee_salary.index', compact('structures'));
    }

    public function preview(Request $request)
    {
        $request->validate(['employee_id' => 'required|exists:employees,id']);

        $employee = Employee::with('designation:id,designation_name')
            ->findOrFail($request->employee_id);

        $designationDefaults = DesignationSalaryDefaultController::defaultsForEmployee(
            $employee->company_id,
            $employee->designation_id
        );

        $components = SalaryComponent::where('company_id', $employee->company_id)
            ->where('is_active', true)
            ->where('type', 'earning')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'category']);

        $existing = EmployeeSalaryStructure::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->get()
            ->keyBy('salary_component_id');

        $rows = $components->map(function ($component) use ($designationDefaults, $existing) {
            $max = isset($designationDefaults[$component->id])
                ? (float) $designationDefaults[$component->id]
                : null;
            $current = $existing->get($component->id);

            return [
                'salary_component_id' => $component->id,
                'name' => $component->name,
                'code' => $component->code,
                'designation_max' => $max,
                'amount' => $current ? (float) $current->amount : $max,
                'effective_from' => $current?->effective_from?->format('Y-m-d') ?? now()->format('Y-m-d'),
            ];
        })->filter(fn ($row) => $row['designation_max'] !== null || $row['amount'] !== null);

        return response()->json([
            'employee' => [
                'id' => $employee->id,
                'name' => trim($employee->first_name.' '.$employee->last_name),
                'designation' => $employee->designation?->designation_name,
            ],
            'rows' => $rows->values(),
        ]);
    }

    public function store(Request $request)
    {
        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'salary_structure_id' => 'nullable|exists:salary_structures,id',
            'effective_from' => 'required|date',
            'components' => 'required|array',
            'components.*.salary_component_id' => 'required|exists:salary_components,id',
            'components.*.amount' => 'required|numeric|min:0',
        ]);

        $employee = Employee::findOrFail($request->employee_id);
        $designationDefaults = DesignationSalaryDefaultController::defaultsForEmployee(
            $employee->company_id,
            $employee->designation_id
        );

        $errors = [];
        foreach ($request->components as $i => $row) {
            $max = $designationDefaults[$row['salary_component_id']] ?? null;
            if ($max !== null && (float) $row['amount'] > (float) $max) {
                $errors[] = __('Row :n: amount cannot exceed designation default (:max)', [
                    'n' => $i + 1,
                    'max' => number_format((float) $max, 2),
                ]);
            }
        }

        if ($errors) {
            return response()->json(['errors' => $errors]);
        }

        DB::transaction(function () use ($request, $employee, $designationDefaults) {
            EmployeeSalaryStructure::where('employee_id', $employee->id)
                ->where('is_active', true)
                ->update(['is_active' => false, 'effective_to' => now()->subDay()]);

            foreach ($request->components as $row) {
                if ((float) $row['amount'] <= 0) {
                    continue;
                }

                $max = $designationDefaults[$row['salary_component_id']] ?? null;

                EmployeeSalaryStructure::create([
                    'company_id' => $employee->company_id,
                    'employee_id' => $employee->id,
                    'salary_structure_id' => $request->salary_structure_id,
                    'salary_component_id' => $row['salary_component_id'],
                    'amount' => $row['amount'],
                    'designation_max_amount' => $max,
                    'effective_from' => $request->effective_from,
                    'is_active' => true,
                ]);
            }
        });

        return response()->json(['success' => __('Employee salary assigned successfully.')]);
    }

    public function import(Request $request)
    {
        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv']);

        $import = new EmployeeSalariesImport(auth()->user()->company_id);
        Excel::import($import, $request->file('file'));

        if ($import->errors) {
            return response()->json(['errors' => $import->errors]);
        }

        return response()->json([
            'success' => __('Imported :count employee salary row(s) successfully.', ['count' => $import->imported]),
        ]);
    }

    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="employee_salary_import_template.csv"',
        ];

        $callback = function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['staff_id', 'component_code', 'amount', 'effective_from', 'structure_name']);
            fputcsv($out, ['EMP001', 'BASIC', '30000', '2026-04-01', '']);
            fputcsv($out, ['EMP001', 'HRA', '12000', '2026-04-01', '']);
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
