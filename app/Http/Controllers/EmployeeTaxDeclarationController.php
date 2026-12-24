<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\EmployeeTaxDeclaration;
use Illuminate\Support\Facades\Validator;
use Exception;

class EmployeeTaxDeclarationController extends Controller
{
    public function calculateTax(Request $request)
    {
        $incomes = $request->input('incomes', []);
        $taxService = new \App\Services\TaxCalculationService();
        $taxes = [];
        
        // Sum all income components first
        $totalIncome = 0;
        foreach ($incomes as $income) {
            $totalIncome += (float) $income;
        }
        
        // Apply tax slab to the total income
        $totalTax = $taxService->calculateTax($totalIncome);
        
        // Calculate individual tax percentages for breakdown (optional)
        foreach ($incomes as $key => $income) {
            $incomeValue = (float) $income;
            if ($totalIncome > 0) {
                // Distribute the total tax proportionally
                $taxes[$key] = ($incomeValue / $totalIncome) * $totalTax;
            } else {
                $taxes[$key] = 0;
            }
        }

        return response()->json([
            'taxes' => $taxes,
            'total_tax' => $totalTax,
            'total_income' => $totalIncome
        ]);
    }

    public function index(Employee $employee)
    {
        $declarations = EmployeeTaxDeclaration::where('employee_id', $employee->id)->get();
        return response()->json(['data' => $declarations]);
    }

    public function store(Request $request, $employee)
    {
        $logged_user = auth()->user();

        if ($logged_user->can('modify-details-employee') || $logged_user->id == Employee::find($employee)->id) {
            if (request()->ajax()) {
                $validator = Validator::make($request->all(), [
                    'income_type' => 'required|in:pgbp,house_property,capital_gains,other_income',
                    'income_subtype' => 'nullable|string|max:255',
                    'description' => 'nullable|string',
                    'declared_amount' => 'required|numeric',
                    'document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
                ]);

                if ($validator->fails()) {
                    return response()->json(['errors' => $validator->errors()->all()]);
                }

                if ($request->income_type === 'house_property' && $request->has('details')) {
                    $hpErrors = $this->validateHousePropertyDetails($request->details);
                    if (!empty($hpErrors)) {
                        return response()->json(['errors' => $hpErrors]);
                    }
                }

                try {
                    $taxDeclaration = new EmployeeTaxDeclaration();
                    $taxDeclaration->employee_id = $employee;
                    $taxDeclaration->income_type = $request->income_type;
                    $taxDeclaration->income_subtype = $request->income_subtype;
                    $taxDeclaration->description = $request->description;
                    if ($request->has('details')) {
                        $taxDeclaration->details = $this->normalizeJsonDetails($request->details);
                    }
                    $taxDeclaration->declared_amount = $request->declared_amount;
                    $taxDeclaration->status = 'pending';

                    if ($request->hasFile('document')) {
                        $file = $request->file('document');
                        $filename = time() . '_' . $file->getClientOriginalName();
                        $file->storeAs('tax_declarations', $filename);
                        $taxDeclaration->document_path = $filename;
                    }

                    $taxDeclaration->save();

                    return response()->json(['success' => __('Declaration added successfully.')]);
                } catch (Exception $e) {
                    return response()->json(['error' => $e->getMessage()]);
                }
            }
        }

        return response()->json(['error' => __('You are not authorized')]);
    }

    public function update(Request $request, $id)
    {
        $logged_user = auth()->user();

        try {
            $taxDeclaration = EmployeeTaxDeclaration::findOrFail($id);
            $employee = Employee::find($taxDeclaration->employee_id);

            if ($logged_user->can('modify-details-employee') || $logged_user->id == $employee->id) {
                if (!$logged_user->can('modify-details-employee') && !in_array($taxDeclaration->status, ['draft', 'pending'])) {
                    return response()->json(['error' => __('Cannot edit submitted declarations.')]);
                }

                if (request()->ajax()) {
                    $validator = Validator::make($request->all(), [
                        'income_subtype' => 'nullable|string|max:255',
                        'description' => 'nullable|string',
                        'declared_amount' => 'required|numeric',
                        'document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
                    ]);

                    if ($validator->fails()) {
                        return response()->json(['errors' => $validator->errors()->all()]);
                    }

                    if ($taxDeclaration->income_type === 'house_property' && $request->has('details')) {
                        $hpErrors = $this->validateHousePropertyDetails($request->details);
                        if (!empty($hpErrors)) {
                            return response()->json(['errors' => $hpErrors]);
                        }
                    }

                    $taxDeclaration->income_subtype = $request->income_subtype;
                    $taxDeclaration->description = $request->description;
                    if ($request->has('details')) {
                        $taxDeclaration->details = $this->normalizeJsonDetails($request->details);
                    }
                    $taxDeclaration->declared_amount = $request->declared_amount;

                    if ($logged_user->can('modify-details-employee')) {
                        if ($request->has('approved_amount')) {
                            $taxDeclaration->approved_amount = $request->approved_amount;
                        }
                        if ($request->has('status')) {
                            $taxDeclaration->status = $request->status;
                        }
                        if ($request->has('hr_remark')) {
                            $taxDeclaration->hr_remark = $request->hr_remark;
                        }
                    }

                    if ($request->hasFile('document')) {
                        $file = $request->file('document');
                        $filename = time() . '_' . $file->getClientOriginalName();
                        $file->storeAs('tax_declarations', $filename);
                        $taxDeclaration->document_path = $filename;
                    }

                    $taxDeclaration->save();

                    return response()->json(['success' => __('Declaration updated successfully.')]);
                }
            }
            return response()->json(['error' => __('You are not authorized')]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()]);
        }
    }

    protected function normalizeJsonDetails($details): ?string
    {
        if (is_array($details)) {
            return json_encode($details);
        }

        if (!is_string($details)) {
            return null;
        }

        $decoded = html_entity_decode($details, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $json = json_decode($decoded, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }

    private function validateHousePropertyDetails(?string $details): array
    {
        if (!$details) {
            return [];
        }
        $decoded = html_entity_decode($details, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $data = json_decode($decoded, true);
        if (!is_array($data)) {
            return [];
        }

        $errors = [];
        if (isset($data['rental']) && (float) $data['rental'] < 0) {
            $errors[] = __('Rental Income cannot be negative.');
        }
        if (isset($data['tax']) && (float) $data['tax'] < 0) {
            $errors[] = __('Property Tax Paid cannot be negative.');
        }
        if (isset($data['interest']) && (float) $data['interest'] < 0) {
            $errors[] = __('Interest on Home Loan cannot be negative.');
        }

        return $errors;
    }

    public function destroy($id)
    {
        $logged_user = auth()->user();

        try {
            $taxDeclaration = EmployeeTaxDeclaration::findOrFail($id);
            $employee = Employee::find($taxDeclaration->employee_id);

            if ($logged_user->can('modify-details-employee') || $logged_user->id == $employee->id) {
                if (!in_array($taxDeclaration->status, ['draft', 'pending'])) {
                    return response()->json(['error' => __('Cannot delete submitted declarations.')]);
                }

                $taxDeclaration->delete();
                return response()->json(['success' => __('Declaration deleted successfully.')]);
            }
            return response()->json(['error' => __('You are not authorized')]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()]);
        }
    }
}
