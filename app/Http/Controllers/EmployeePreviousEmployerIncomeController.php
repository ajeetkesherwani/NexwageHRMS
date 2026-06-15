<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\EmployeePreviousEmployerIncome;
use Illuminate\Support\Facades\Validator;
use Exception;

class EmployeePreviousEmployerIncomeController extends Controller
{
    public function index(Employee $employee)
    {
        $incomes = EmployeePreviousEmployerIncome::where('employee_id', $employee->id)->get();
        return response()->json(['data' => $incomes]);
    }

    public function store(Request $request, $employee)
    {
        $logged_user = auth()->user();

        if ($logged_user->can('modify-details-employee') || $logged_user->id == Employee::find($employee)->id) {
            if (request()->ajax()) {
                $validator = Validator::make($request->all(), [
                    'company_name' => 'required|string|max:255',
                    'start_date' => 'required|date',
                    'end_date' => 'required|date|after_or_equal:start_date',
                    'gross_salary' => 'required|numeric',
                    'deductions' => 'nullable|numeric',
                    'exemptions' => 'nullable|numeric',
                    'professional_tax' => 'nullable|numeric',
                    'tds_deducted' => 'nullable|numeric',
                    'remarks' => 'nullable|string',
                    'document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
                ]);

                if ($validator->fails()) {
                    return response()->json(['errors' => $validator->errors()->all()]);
                }

                $start = \Carbon\Carbon::parse($request->start_date);
                $end = \Carbon\Carbon::parse($request->end_date);
                $fyStart = \Carbon\Carbon::parse($start->year . '-04-01');
                if ($start->month < 4) {
                    $fyStart = \Carbon\Carbon::parse(($start->year - 1) . '-04-01');
                }
                $fyEnd = $fyStart->copy()->addYear()->subDay();

                // if ($end->greaterThan($fyEnd)) {
                //     return response()->json(['errors' => ['Previous employment spans multiple FYs. Please enter only the current FY income and TDS.']]);
                // }

                try {
                    $income = new EmployeePreviousEmployerIncome();
                    $income->employee_id = $employee;
                    $income->company_name = $request->company_name;
                    $income->start_date = $request->start_date;
                    $income->end_date = $request->end_date;
                    $income->gross_salary = $request->gross_salary;
                    $income->deductions = $request->deductions ?? 0;
                    $income->exemptions = $request->exemptions ?? 0;
                    $income->professional_tax = $request->professional_tax ?? 0;
                    $income->tds_deducted = $request->tds_deducted ?? 0;
                    $income->remarks = $request->remarks;
                    $income->status = 'pending';

                    if ($request->hasFile('document')) {
                        $file = $request->file('document');
                        $filename = time() . '_prev_emp_' . $file->getClientOriginalName();
                        $file->storeAs('tax_declarations', $filename);
                        $income->document_path = $filename;
                    }

                    $income->save();

                    return response()->json(['success' => __('Previous Employer Income added successfully.')]);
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
            $income = EmployeePreviousEmployerIncome::findOrFail($id);
            $employee = Employee::find($income->employee_id);
            
            if ($logged_user->can('modify-details-employee') || $logged_user->id == $employee->id) {
                // If HR is updating, allow status and hr_remark updates.
                if ($logged_user->can('modify-details-employee') && $request->has('status')) {
                    $income->status = $request->status;
                    $income->hr_remark = $request->hr_remark;
                    $income->save();
                    return response()->json(['success' => __('Status updated successfully.')]);
                }

                if (!in_array($income->status, ['draft', 'pending'])) {
                    return response()->json(['error' => __('Cannot edit submitted declarations.')]);
                }

                if (request()->ajax()) {
                    $validator = Validator::make($request->all(), [
                        'company_name' => 'required|string|max:255',
                        'start_date' => 'required|date',
                        'end_date' => 'required|date|after_or_equal:start_date',
                        'gross_salary' => 'required|numeric',
                        'deductions' => 'nullable|numeric',
                        'exemptions' => 'nullable|numeric',
                        'professional_tax' => 'nullable|numeric',
                        'tds_deducted' => 'nullable|numeric',
                        'remarks' => 'nullable|string',
                        'document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
                    ]);

                    if ($validator->fails()) {
                        return response()->json(['errors' => $validator->errors()->all()]);
                    }

                    $start = \Carbon\Carbon::parse($request->start_date);
                    $end = \Carbon\Carbon::parse($request->end_date);
                    $fyStart = \Carbon\Carbon::parse($start->year . '-04-01');
                    if ($start->month < 4) {
                        $fyStart = \Carbon\Carbon::parse(($start->year - 1) . '-04-01');
                    }
                    $fyEnd = $fyStart->copy()->addYear()->subDay();

                    if ($end->greaterThan($fyEnd)) {
                        return response()->json(['errors' => ['Previous employment spans multiple FYs. Please enter only the current FY income and TDS.']]);
                    }

                    $income->company_name = $request->company_name;
                    $income->start_date = $request->start_date;
                    $income->end_date = $request->end_date;
                    $income->gross_salary = $request->gross_salary;
                    $income->deductions = $request->deductions ?? 0;
                    $income->exemptions = $request->exemptions ?? 0;
                    $income->professional_tax = $request->professional_tax ?? 0;
                    $income->tds_deducted = $request->tds_deducted ?? 0;
                    $income->remarks = $request->remarks;

                    if ($request->hasFile('document')) {
                        $file = $request->file('document');
                        $filename = time() . '_prev_emp_' . $file->getClientOriginalName();
                        $file->storeAs('tax_declarations', $filename);
                        $income->document_path = $filename;
                    }

                    $income->save();
                    return response()->json(['success' => __('Previous Employer Income updated successfully.')]);
                }
            }
            return response()->json(['error' => __('You are not authorized')]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()]);
        }
    }

    public function destroy($id)
    {
        $logged_user = auth()->user();
        
        try {
            $income = EmployeePreviousEmployerIncome::findOrFail($id);
            $employee = Employee::find($income->employee_id);
            
            if ($logged_user->can('modify-details-employee') || $logged_user->id == $employee->id) {
                if (!in_array($income->status, ['draft', 'pending'])) {
                    return response()->json(['error' => __('Cannot delete submitted declarations.')]);
                }
                
                $income->delete();
                return response()->json(['success' => __('Declaration deleted successfully.')]);
            }
            return response()->json(['error' => __('You are not authorized')]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()]);
        }
    }
}
