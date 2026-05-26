<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\SalaryBasic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SalaryBasicController extends Controller
{
    protected function currentMonthYear(): string
    {
        return date('M-Y');
    }

    protected function firstDateForMonthYear(string $monthYear): string
    {
        return date('Y-m-d', strtotime('first day of '.$monthYear));
    }

    public function show(Employee $employee)
    {
        $logged_user = auth()->user();
        if ($logged_user->can('view-details-employee')) {
            if (request()->ajax()) {
                $salary_basics = SalaryBasic::with('payslipMonthYear')
                    ->where('employee_id', $employee->id)
                    ->orderByRaw('DATE_FORMAT(first_date, "%y-%m") DESC')
                    ->get();

                return datatables()->of($salary_basics)
                    ->setRowId(function ($row) {
                        return $row->id;
                    })
                    ->addColumn('hra_city_label', function ($row) {
                        $t = $row->hra_city_type ?? 'non_metro';

                        return $t === 'metro' ? __('Metro') : __('Non-metro');
                    })
                    ->addColumn('hra_display', function ($row) {
                        return number_format($row->resolvedHraAmount(), 2, '.', '');
                    })
                    ->addColumn('ctc_display', function ($row) {
                        if ($row->ctc === null) {
                            return '';
                        }

                        return number_format((float) $row->ctc, 2, '.', '');
                    })
                    ->addColumn('action', function ($row) {
                        if (auth()->user()->can('modify-details-employee')) {
                            $paid = 0;
                            foreach ($row->payslipMonthYear as $key => $value) {
                                if ($row->month_year == $value->month_year) {
                                    $paid = 1;
                                }
                            }
                            if ($paid == 1) {
                                $button = '<button type="button" name="edit" data-id="'.$row->id.'" disabled class="salary_basic_edit btn btn-primary btn-sm" title="Can not edit"><i class="dripicons-pencil"></i></button>';
                                $button .= '&nbsp;&nbsp;';
                                $button .= '<button type="button" name="delete" data-id="'.$row->id.'" disabled class="salary_basic_delete btn btn-danger btn-sm" title="Can not delete"><i class="dripicons-trash"></i></button>';
                            } else {
                                $button = '<button type="button" name="edit" data-id="'.$row->id.'" class="salary_basic_edit btn btn-primary btn-sm" title="Edit"><i class="dripicons-pencil"></i></button>';
                                $button .= '&nbsp;&nbsp;';
                                $button .= '<button type="button" name="delete" data-id="'.$row->id.'" class="salary_basic_delete btn btn-danger btn-sm" title="Delete"><i class="dripicons-trash"></i></button>';
                            }

                            return $button;
                        } else {
                            return '';
                        }
                    })
                    ->rawColumns(['action'])
                    ->make(true);
            }

            return view('employee.salary.basic.index', compact('employee'));
        }

        return response()->json(['success' => __('You are not authorized')]);
    }

    public function store(Request $request, Employee $employee)
    {
        $logged_user = auth()->user();
        if ($logged_user->can('store-details-employee')) {
            $validator = Validator::make($request->only('month_year', 'payslip_type', 'basic_salary', 'lop_basic', 'ctc', 'hra_city_type', 'hra_amount', 'total_primary_allowances'), [
                'month_year' => 'required',
                'payslip_type' => 'required',
                'basic_salary' => 'required|numeric|min:0',
                'lop_basic' => 'nullable|numeric|min:0',
                'ctc' => 'nullable|numeric|min:0',
                'hra_city_type' => 'required|in:non_metro,metro',
                'hra_amount' => 'nullable|numeric|min:0',
                'total_primary_allowances' => 'nullable|numeric|min:0',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()->all()]);
            }

            $monthYear = date('M-Y', strtotime($request->month_year));

            if (SalaryBasic::where('month_year', $monthYear)->where('employee_id', $employee->id)->exists()) {
                return response()->json(['check_month_year' => __('Salary for the selected month is already set. Edit the existing row or delete it first.')]);
            }

            $basic = round((float) $request->basic_salary, 2);
            $ctc = $request->filled('ctc') ? round((float) $request->ctc, 2) : null;
            if ($ctc !== null && $ctc > 0 && $basic > $ctc + 0.009) {
                return response()->json(['errors' => [__('Basic salary cannot be greater than CTC.')]]);
            }

            $hraCityType = $this->employeeHraCityType($employee);
            $hraAmount = $request->filled('hra_amount')
                ? round((float) $request->hra_amount, 2)
                : SalaryBasic::suggestedMonthlyHra($hraCityType, $basic);

            $salary_basic = new SalaryBasic;
            $salary_basic->employee_id = $employee->id;
            $salary_basic->month_year = $monthYear;
            $salary_basic->first_date = $this->firstDateForMonthYear($monthYear);
            $salary_basic->payslip_type = $request->payslip_type;
            $salary_basic->ctc = $ctc;
            $salary_basic->hra_city_type = $hraCityType;
            $salary_basic->basic_salary = $basic;
            $salary_basic->lop_basic = $request->filled('lop_basic') ? round((float) $request->lop_basic, 2) : null;
            $salary_basic->hra_amount = $hraAmount;
            $salary_basic->total_primary_allowances = $request->filled('total_primary_allowances') ? round((float) $request->total_primary_allowances, 2) : null;
            $salary_basic->save();

            $this->syncEmployeeFromLatestSalary($employee->id);

            return response()->json(['success' => __('Data Added successfully.')]);
        }

        return response()->json(['success' => __('You are not authorized')]);
    }

    public function edit($id)
    {
        if (request()->ajax()) {
            $data = SalaryBasic::findOrFail($id);

            return response()->json(['data' => $data]);
        }
    }

    public function update(Request $request)
    {
        $logged_user = auth()->user();

        if ($logged_user->can('modify-details-employee')) {
            $id = $request->hidden_id;

            $validator = Validator::make($request->only('month_year', 'payslip_type', 'basic_salary', 'lop_basic', 'ctc', 'hra_city_type', 'hra_amount', 'total_primary_allowances'), [
                'month_year' => 'required',
                'payslip_type' => 'required',
                'basic_salary' => 'required|numeric|min:0',
                'lop_basic' => 'nullable|numeric|min:0',
                'ctc' => 'nullable|numeric|min:0',
                'hra_city_type' => 'required|in:non_metro,metro',
                'hra_amount' => 'nullable|numeric|min:0',
                'total_primary_allowances' => 'nullable|numeric|min:0',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()->all()]);
            }

            $basic = round((float) $request->basic_salary, 2);
            $ctc = $request->filled('ctc') ? round((float) $request->ctc, 2) : null;
            if ($ctc !== null && $ctc > 0 && $basic > $ctc + 0.009) {
                return response()->json(['errors' => [__('Basic salary cannot be greater than CTC.')]]);
            }

            $salary_basic = SalaryBasic::find($id);

            $monthYear = date('M-Y', strtotime($request->month_year));

            if (SalaryBasic::where('month_year', $monthYear)->where('employee_id', $salary_basic->employee_id)->where('id', '!=', $id)->exists()) {
                return response()->json(['check_month_year' => __('Salary for the selected month is already set.')]);
            }

            $employee = Employee::find($salary_basic->employee_id);
            $hraCityType = $this->employeeHraCityType($employee);

            $hraAmount = $request->filled('hra_amount')
                ? round((float) $request->hra_amount, 2)
                : SalaryBasic::suggestedMonthlyHra($hraCityType, $basic);

            $salary_basic->month_year = $monthYear;
            $salary_basic->first_date = $this->firstDateForMonthYear($monthYear);
            $salary_basic->payslip_type = $request->payslip_type;
            $salary_basic->ctc = $ctc;
            $salary_basic->hra_city_type = $hraCityType;
            $salary_basic->basic_salary = $basic;
            $salary_basic->lop_basic = $request->filled('lop_basic') ? round((float) $request->lop_basic, 2) : null;
            $salary_basic->hra_amount = $hraAmount;
            $salary_basic->total_primary_allowances = $request->filled('total_primary_allowances') ? round((float) $request->total_primary_allowances, 2) : null;
            $salary_basic->update();

            $this->syncEmployeeFromLatestSalary($salary_basic->employee_id);

            return response()->json(['success' => __('Data is successfully updated')]);
        }

        return response()->json(['success' => __('You are not authorized')]);
    }

    public function destroy($id)
    {
        $logged_user = auth()->user();

        if ($logged_user->can('modify-details-employee')) {
            $salary_basic = SalaryBasic::find($id);
            $employeeId = $salary_basic->employee_id;
            $salary_basic->delete();

            $salary_basic_latest = SalaryBasic::where('employee_id', $employeeId)
                ->select('payslip_type', 'basic_salary')
                ->orderByRaw('DATE_FORMAT(first_date, "%y-%m") DESC')
                ->first();
            $employee = Employee::find($employeeId);
            if ($salary_basic_latest) {
                $employee->payslip_type = $salary_basic_latest->payslip_type;
                $employee->basic_salary = $salary_basic_latest->basic_salary;
            } else {
                $employee->payslip_type = null;
                $employee->basic_salary = 0;
            }
            $employee->update();

            return response()->json(['success' => __('Data is successfully deleted')]);
        }

        return response()->json(['success' => __('You are not authorized')]);
    }

    protected function syncEmployeeFromLatestSalary(int $employeeId): void
    {
        $salary_latest = SalaryBasic::where('employee_id', $employeeId)
            ->select('payslip_type', 'basic_salary')
            ->orderByRaw('DATE_FORMAT(first_date, "%y-%m") DESC')
            ->first();

        $emp = Employee::find($employeeId);
        if ($salary_latest && $emp) {
            $emp->payslip_type = $salary_latest->payslip_type;
            $emp->basic_salary = $salary_latest->basic_salary;
            $emp->update();
        }
    }

    protected function employeeHraCityType(?Employee $employee): string
    {
        $type = $employee->hra_residence_city_type ?? 'non_metro';

        return in_array($type, ['metro', 'non_metro'], true) ? $type : 'non_metro';
    }
}
