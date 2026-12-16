<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Employee;
use App\Models\FinanceBankCash;
use App\Models\FinanceExpense;
use App\Models\FinanceTransaction;
use App\Http\traits\TotalSalaryTrait;
use App\Models\Payslip;
use App\Models\SalaryLoan;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;
use App\Http\traits\MonthlyWorkedHours;
use App\Models\SalaryBasic;
use App\Models\SalaryArrear;
use App\Models\leave;
use App\Models\Holiday;
use App\Models\OvertimeRequest;
use App\Models\Attendance;
use App\Services\AttendancePolicyService;
use App\Services\Payroll\AttendanceIntegrationService;
use Carbon\Carbon;

class PayrollController extends Controller {

	use TotalSalaryTrait;
	use MonthlyWorkedHours;

	public function index(Request $request)
	{
		$logged_user = auth()->user();
		$companies = $logged_user->company_id
			? Company::where('id', $logged_user->company_id)->get()
			: Company::all();

		$selected_date = empty($request->filter_month_year) ? now()->format('F-Y') : $request->filter_month_year;
		$first_date = date('Y-m-d', strtotime('first day of ' . $selected_date));
		$last_date = date('Y-m-d', strtotime('last day of ' . $selected_date));

		if ($logged_user->can('view-paylist'))
		{
			if (request()->ajax())
			{
				$paid_employees = Payslip::where('month_year',$selected_date)->pluck('employee_id');
				$salary_basic_employees = SalaryBasic::where('first_date','<=',$first_date)->distinct()->pluck('employee_id');

				if (!empty($request->filter_company && $request->filter_department))
				{
					$employees = Employee::with(['salaryBasic' => function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'allowances' => function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'commissions'=> function ($query) use ($first_date)
            			{
            				$query->where('first_date', $first_date);
            			},
						'loans'=> function ($query) use ($first_date)
						{
							$query->where('first_date','<=', $first_date)
							->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'deductions'=> function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'otherPayments'=> function ($query) use ($first_date)
						{
							$query->where('first_date', $first_date);
						},
						'overtimes'=> function ($query) use ($selected_date)
						{
							$query->where('month_year', $selected_date);
						},
						'payslips' => function ($query) use ($selected_date)
						{
							$query->where('month_year', $selected_date);
						},
						'employeeAttendance' => function ($query) use ($first_date, $last_date){
							$query->whereBetween('attendance_date', [$first_date, $last_date]);
						}])
						->select('id', 'first_name', 'last_name', 'basic_salary', 'payslip_type','pension_type','pension_amount')
						->where('company_id', $request->filter_company)
						->where('department_id', $request->filter_department)
						->whereIntegerInRaw('id',$salary_basic_employees)
						->whereIntegerNotInRaw('id',$paid_employees)
                        ->where('is_active',1)
                        ->where('exit_date',NULL)
						->get();

				} elseif (!empty($request->filter_company))
				{
					$employees = Employee::with(['salaryBasic' => function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'allowances' => function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'commissions'=> function ($query) use ($first_date)
            			{
            				$query->where('first_date', $first_date);
            			},
						'loans'=> function ($query) use ($first_date)
						{
							$query->where('first_date','<=', $first_date)
							->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'deductions'=> function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'otherPayments'=> function ($query) use ($first_date)
						{
							$query->where('first_date', $first_date);
						},
						'overtimes'=> function ($query) use ($selected_date)
						{
							$query->where('month_year', $selected_date);
						},
						'payslips' => function ($query) use ($selected_date)
						{
							$query->where('month_year', $selected_date);
						},
						'employeeAttendance' => function ($query) use ($first_date, $last_date){
							$query->whereBetween('attendance_date', [$first_date, $last_date]);
						}])
						->select('id', 'first_name', 'last_name', 'basic_salary', 'payslip_type','pension_type','pension_amount')
						->where('company_id', $request->filter_company)
						->whereIntegerInRaw('id',$salary_basic_employees)
						->whereIntegerNotInRaw('id',$paid_employees)
                        ->where('is_active',1)->where('exit_date',NULL)
						->get();
				} else
				{
					$employees = Employee::with(['salaryBasic' => function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'allowances' => function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'commissions'=> function ($query) use ($first_date)
                        {
                            $query->where('first_date', $first_date);
                        },
						'loans'=> function ($query) use ($first_date)
						{
							$query->where('first_date','<=', $first_date)
							->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'deductions'=> function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'otherPayments'=> function ($query) use ($first_date)
						{
							$query->where('first_date', $first_date);
						},
						'overtimes'=> function ($query) use ($selected_date)
						{
							$query->where('month_year', $selected_date);
						},
						'payslips' => function ($query) use ($selected_date)
						{
							$query->where('month_year', $selected_date);
						},
						'employeeAttendance' => function ($query) use ($first_date, $last_date){
							$query->whereBetween('attendance_date', [$first_date, $last_date]);
						}])
						->select('id', 'first_name', 'last_name', 'basic_salary', 'payslip_type','pension_type','pension_amount')
						->when($logged_user->company_id, function ($q) use ($logged_user) {
							$q->where('company_id', $logged_user->company_id);
						})
                        // ->whereIntegerInRaw('id',$salary_basic_employees)
                        // ->whereIntegerNotInRaw('id',$paid_employees)
                        ->whereIntegerInRaw('id',$salary_basic_employees)
						->whereIntegerNotInRaw('id',$paid_employees)
						->where('is_active',1)
                        ->where('exit_date',NULL)
						->get();
				}

				return datatables()->of($employees)
					->setRowId(function ($pay_list)
					{
						return $pay_list->id;
					})
					->addColumn('employee_name', function ($row)
					{
						return $row->full_name;
					})
					->addColumn('payslip_type', function ($row) use ($selected_date)
					{
                        $pkg = $this->resolveMonthSalaryData($row, $selected_date);

						return $pkg['payslip_type'];
					})
					->addColumn('basic_salary', function ($row) use ($selected_date)
					{
                        $pkg = $this->resolveMonthSalaryData($row, $selected_date);

						return number_format($pkg['basic_salary'], 2);
					})
                    ->addColumn('net_salary', function ($row) use ($first_date, $selected_date)
					{
                        $pkg = $this->resolveMonthSalaryData($row, $selected_date);
                        $payslip_type = $pkg['payslip_type'];
                        $basicsalary = $pkg['basic_salary'];

                        if ($basicsalary <= 0) {
                            return 0;
                        }

                        //Pension Amount
                        if ($row->pension_type=="percentage") {
                            $pension_amount =  ($basicsalary * $row->pension_amount) /100;
                        } else {
                            $pension_amount = $row->pension_amount;
                        }

                        $type              = "getAmount";
						$allowance_amount  = $this->allowances($row, $first_date, $type) + $pkg['hra_amount'];
						$deduction_amount  = $this->deductions($row, $first_date, $type);
                        $arrear_amount = $this->monthlyArrears($row->id, $selected_date)->sum('amount');
                        $leave_meta = $this->leaveDeductionMeta($row, $selected_date, (float) $basicsalary);
                        $attendance_ot = $this->monthlyAttendanceOvertime($row, $selected_date, (float) $basicsalary);

						//Net Salary
						if ($payslip_type == 'Monthly'){
							$total_salary = $this->totalSalary(
                                $row,
                                $payslip_type,
                                $basicsalary,
                                $allowance_amount,
                                $deduction_amount,
                                $pension_amount,
                                1,
                                $arrear_amount,
                                $leave_meta['amount']
                            );
						}
						else{
							$total = 0;
							$total_hours = $this->totalWorkedHours($row);
							sscanf($total_hours, '%d:%d', $hour, $min);
                            //converting in minute
                            $total += $hour * 60 + $min;


                            //********** Test *********/
                            // $total_overtime = 0;
							// $total_overtimes = $this->totalOvertimeHours($row);
                            // sscanf($total_overtimes, '%d:%d', $overtimeHour, $overtimeMin);
							// $total_overtime += $overtimeHour * 60 + $overtimeMin;

                            // return $total_overtime;

                            //********** Test End*********/

                            $total_salary = $this->totalSalary(
                                $row,
                                $payslip_type,
                                $basicsalary,
                                $allowance_amount,
                                $deduction_amount,
                                $pension_amount,
                                $total,
                                $arrear_amount,
                                $leave_meta['amount']
                            );


						}

						return round($total_salary + $attendance_ot['amount'], 2);

						// if ($row->payslip_type == 'Monthly')
						// {
						// 	$total_salary = $this->totalSalary($row);
						// } else
						// {
						// 	$total = 0;
						// 	$total_hours = $this->totalWorkedHours($row);

						// 	sscanf($total_hours, '%d:%d', $hour, $min);
						// 	//converting in minute
						// 	$total += $hour * 60 + $min;
						// 	$total_salary = $this->totalSalary($row, $total);
						// }

					})
					->addColumn('status', function ($row)
					{
						foreach ($row->payslips as $payslip)
						{
							$status = $payslip->status;

							return $status;
						}
					})
					->addColumn('action', function ($data)
					{
						if (auth()->user()->can('view-paylist'))
						{
							if (auth()->user()->can('make-payment'))
							{
								$button = '<button type="button" name="view" id="' . $data->id . '" class="details btn btn-primary btn-sm" title="Details"><i class="dripicons-preview"></i></button>';
								$button .= '&nbsp;&nbsp;';
								$button .= '<button type="button" name="payment" id="' . $data->id . '" class="generate_payment btn btn-secondary btn-sm" title="generate_payment"><i class="fa fa-money"></i></button>';
							} else
							{
								$button = '';
							}
							return $button;
						} else
						{
							return '';
						}
					})
					->rawColumns(['action'])
					->make(true);
			}

			return view('salary.pay_list.index', compact('companies'));
		}

		return abort('403', __('You are not authorized'));
	}


    // Details
	public function paySlip(Request $request)
	{
		$month_year = $request->filter_month_year;
		$first_date = date('Y-m-d', strtotime('first day of ' . $month_year));
		$last_date = date('Y-m-d', strtotime('last day of ' . $month_year));

		$employee = Employee::with(['salaryBasic' => function ($query)
			{
				$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
			},
			'allowances' => function ($query)
			{
				$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
			},
			'commissions'=> function ($query) use ($first_date)
            {
                $query->where('first_date', $first_date);
            },
			'loans'=> function ($query) use ($first_date)
            {
                $query->where('first_date','<=', $first_date)
                ->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
            },
			'deductions'=> function ($query)
			{
				$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
			},
			'otherPayments'=> function ($query) use ($first_date)
			{
				$query->where('first_date', $first_date);
			},
			'overtimes'=> function ($query) use ($month_year)
			{
				$query->where('month_year', $month_year);
			},
			'designation', 'department', 'user',
			'employeeAttendance' => function ($query) use ($first_date, $last_date){
				$query->whereBetween('attendance_date', [$first_date, $last_date]);
			}])
			->select('id', 'first_name', 'last_name', 'basic_salary', 'payslip_type','pension_type','pension_amount', 'company_id', 'designation_id', 'department_id', 'joining_date')
			->findOrFail($request->id);

		//payslip_type && salary_basic
        $salaryBasic = $this->salaryBasicForMonth((int) $employee->id, $first_date, $month_year);
        if (! $salaryBasic) {
            return response()->json([
                'error' => __('Basic salary is not set for this employee for the selected month. Please set salary first.'),
            ], 422);
        }
        $basic_salary = (float) $salaryBasic->basic_salary;
        $payslip_type = $salaryBasic->payslip_type ?: 'Monthly';

        //Pension Amount
        if ($employee->pension_type=="percentage") {
            $pension_amount =  ($basic_salary * $employee->pension_amount) /100.00;
        } else {
            $pension_amount = $employee->pension_amount;
        }


        $allowances    = $this->allowancesWithHra($employee, $first_date, $salaryBasic);
        $deductions    = $this->deductions($employee, $first_date, 'getArray') ?? [];
        $attendanceOt = $this->monthlyAttendanceOvertime($employee, $month_year, (float) $basic_salary);
        $arrears = $this->monthlyArrears($employee->id, $month_year)->map(function ($item) {
            return [
                'other_payment_title' => $this->arrearPayslipTitle($item),
                'other_payment_amount' => (float) $item->amount,
            ];
        })->values()->all();
        $leaveMeta = $this->leaveDeductionMeta($employee, $month_year, (float) $basic_salary);
        if ($leaveMeta['amount'] > 0) {
            $deductions[] = [
                'deduction_title' => 'Leave Deduction (LOP '.$leaveMeta['days'].' days)',
                'deduction_amount' => (float) $leaveMeta['amount'],
                'deduction_type' => 'LOP',
            ];
        }
		$data = [];
		$data['basic_salary'] = $basic_salary;
		$data['basic_total']  = $basic_salary;
		$data['allowances']   = $allowances;
		$data['commissions']  = $employee->commissions;
		$data['loans']        = $employee->loans;
		$data['deductions']   = $deductions;
		$data['overtimes']    = array_merge($employee->overtimes->toArray(), $attendanceOt['rows']);
		$data['other_payments'] = array_merge($employee->otherPayments->toArray(), $arrears);
		$data['pension_type']   = $employee->pension_type;
        $data['pension_amount'] = $pension_amount;

		$data['employee_id']          = $employee->id;
		$data['employee_full_name']   = $employee->full_name;
		$data['employee_designation'] = $employee->designation->designation_name ?? '';
		$data['employee_department']  = $employee->department->department_name ?? '';
		$data['employee_join_date']   = $employee->joining_date;
		$data['employee_username']    = $employee->user->username;
		$data['employee_profile_photo']          = $employee->user->profile_photo ?? '';

		$data['payslip_type'] = $payslip_type;

		if ($payslip_type == 'Hourly')
		{
			$total = 0;
			$total_hours_worked = $this->totalWorkedHours($employee);
			$data['monthly_worked_hours'] = $total_hours_worked;
			//formatting in hour:min and separating them
			sscanf($total_hours_worked, '%d:%d', $hour, $min);
			//converting in minute
			$total += $hour * 60 + $min;

			$data['monthly_worked_amount'] = ($basic_salary / 60) * $total;

			$data['basic_total'] = $data['monthly_worked_amount'];
		}

		return response()->json(['data' => $data]);
	}

	public function payslipGenerateInfoShow(Request $request)
	{

		$month_year = $request->filter_month_year;
		$first_date = date('Y-m-d', strtotime('first day of ' . $month_year));
		$last_date = date('Y-m-d', strtotime('last day of ' . $month_year));

		$employee = Employee::with(['salaryBasic' => function ($query)
			{
				$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
			},
			'allowances' => function ($query)
			{
				$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
			},
			'commissions'=> function ($query) use ($first_date)
            {
                $query->where('first_date', $first_date);
            },
			'loans'=> function ($query) use ($first_date)
            {
                $query->where('first_date','<=', $first_date)
                ->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
            },
			'deductions' => function ($query)
			{
				$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
			},
			'otherPayments'=> function ($query) use ($first_date)
			{
				$query->where('first_date', $first_date);
			},
			'overtimes'=> function ($query) use ($month_year)
			{
				$query->where('month_year', $month_year);
			},
			'designation', 'department', 'user',
			'employeeAttendance' => function ($query) use ($first_date, $last_date){
				$query->whereBetween('attendance_date', [$first_date, $last_date]);
			}])
			->select('id', 'first_name', 'last_name', 'basic_salary', 'payslip_type', 'designation_id', 'department_id', 'joining_date', 'company_id', 'pension_type', 'pension_amount')
			->findOrFail($request->id);


		//payslip_type & basic_salary
        $salaryBasic = $this->salaryBasicForMonth((int) $employee->id, $first_date);

        if (! $salaryBasic) {
            return response()->json([
                'error' => __('Basic salary is not set for this employee for the selected month. Please set salary first.'),
            ], 422);
        }

        $basic_salary = (float) $salaryBasic->basic_salary;
        $payslip_type = $salaryBasic->payslip_type;

        //Pension Amount
        if ($employee->pension_type=="percentage") {
            $pension_amount =  ($basic_salary * $employee->pension_amount) /100;
        } else {
            $pension_amount = $employee->pension_amount;
        }


		$type              = "getAmount";
        $allowance_amount  = $this->allowances($employee, $first_date, $type);
        $deduction_amount  = $this->deductions($employee, $first_date, $type);
        $arrear_amount = (float) $this->monthlyArrears($employee->id, $month_year)->sum('amount');
        $leaveMeta = $this->leaveDeductionMeta($employee, $month_year, (float) $basic_salary);
        $attendanceOt = $this->monthlyAttendanceOvertime($employee, $month_year, (float) $basic_salary);

		$data = [];
		$data['employee']         = $employee->id;
		$data['basic_salary']     = $basic_salary;
		$data['total_allowance']  = $allowance_amount;
		$data['total_commission'] = $employee->commissions->sum('commission_amount');
		$data['monthly_payable']  = $employee->loans->sum('monthly_payable');
		$data['amount_remaining'] = $employee->loans->sum('amount_remaining');
		$data['total_deduction']  = $deduction_amount + $leaveMeta['amount'];
		$data['total_overtime']   = $employee->overtimes->sum('overtime_amount') + $attendanceOt['amount'];
		$data['total_other_payment'] = $employee->otherPayments->sum('other_payment_amount') + $arrear_amount;
        $data['total_arrear'] = $arrear_amount;
        $data['total_leave_deduction'] = $leaveMeta['amount'];
        $data['lop_days'] = $leaveMeta['days'];
		$data['payslip_type']     = $payslip_type;
		$data['pension_amount']   = $pension_amount;

		if ($payslip_type == 'Monthly')
		{
			// $data['total_salary'] = $this->totalSalary($employee); //will be deleted----
			$data['total_salary'] = $this->totalSalary($employee, $payslip_type, $basic_salary, $allowance_amount, $deduction_amount, $pension_amount, 1, $arrear_amount, $leaveMeta['amount']) + $attendanceOt['amount'];
		} else
		{
			$total = 0;
			$total_hours = $this->totalWorkedHours($employee);
			sscanf($total_hours, '%d:%d', $hour, $min);
			//converting in minute
			$total += $hour * 60 + $min;
			$data['total_hours'] = $total_hours;
			$data['worked_amount'] = ($data['basic_salary'] / 60) * $total;
			$data['total_salary'] = $this->totalSalary($employee, $payslip_type, $basic_salary, $allowance_amount, $deduction_amount, $pension_amount, $total, $arrear_amount, $leaveMeta['amount']) + $attendanceOt['amount'];
		}
		return response()->json(['data' => $data]);
	}


	public function payEmployee($id, Request $request)
	{
		$logged_user = auth()->user();

		if ($logged_user->can('make-payment'))
		{
            if (Payslip::where('employee_id', $id)->where('month_year', $request->month_year)->exists()) {
                return response()->json(['error' => __('Payslip for this month is already generated.')]);
            }

			$first_date = date('Y-m-d', strtotime('first day of ' . $request->month_year));

			DB::beginTransaction();
				try
				{
					$employee = Employee::with(['allowances' => function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'commissions'=> function ($query) use ($first_date)
                        {
                            $query->where('first_date', $first_date);
                        },
                        'loans'=> function ($query) use ($first_date)
                        {
                            $query->where('first_date','<=', $first_date)
                            ->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
                        },
                        'deductions' => function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'otherPayments'=> function ($query) use ($first_date)
                        {
                            $query->where('first_date', $first_date);
                        },
						'overtimes'=> function ($query) use ($request)
						{
							$query->where('month_year', $request->month_year);
						}])
						->select('id', 'first_name', 'last_name', 'basic_salary', 'payslip_type','pension_type','pension_amount','company_id')
						->findOrFail($id);


                    $type          = "getArray";
                    $allowances    = $this->allowances($employee, $first_date, $type); //getArray
                    $deductions    = $this->deductions($employee, $first_date, $type);
                    $arrears = $this->monthlyArrears($employee->id, $request->month_year);
                    $basicSalaryForLop = (float) ($request->basic_salary ?? 0);
                    $attendanceOt = $this->monthlyAttendanceOvertime($employee, $request->month_year, $basicSalaryForLop);
                    $leaveMeta = $this->leaveDeductionMeta($employee, $request->month_year, $basicSalaryForLop);
                    if ($leaveMeta['amount'] > 0) {
                        $deductions[] = [
                            'deduction_title' => 'Leave Deduction (LOP '.$leaveMeta['days'].' days)',
                            'deduction_amount' => (float) $leaveMeta['amount'],
                            'deduction_type' => 'LOP',
                        ];
                    }
                    $arrearRows = $arrears->map(function ($item) {
                        return [
                            'other_payment_title' => $this->arrearPayslipTitle($item),
                            'other_payment_amount' => (float) $item->amount,
                        ];
                    })->values()->all();

					$data = [];
					$data['payslip_key']    = Str::random('20');
					$data['payslip_number'] = mt_rand(1000000000,9999999999);
					$data['payment_type']   = $request->payslip_type;
					$salaryValidator = \Illuminate\Support\Facades\Validator::make($request->only('net_salary'), [
						'net_salary' => 'required|numeric|min:0|max:99999999',
					]);
					if ($salaryValidator->fails()) {
						return response()->json(['errors' => $salaryValidator->errors()->all()], 422);
					}

					$data['basic_salary']   = $request->basic_salary;
					$data['allowances']     = $allowances;
					$data['commissions']    = $employee->commissions;
					$data['loans']          = $employee->loans;
					$data['deductions']     = $deductions;
					$data['overtimes']      = array_merge($employee->overtimes->toArray(), $attendanceOt['rows']);
					$data['other_payments'] = array_merge($employee->otherPayments->toArray(), $arrearRows);
					$data['month_year']     = $request->month_year;
					$data['net_salary']     = $request->net_salary;
					$data['status']         = 1;
					$data['employee_id']    = $employee->id;
					$data['hours_worked']   = $this->payslipHoursWorked($request->payslip_type, $employee, $request);
					$data['pension_type']   = $employee->pension_type;
					$data['pension_amount'] = $request->pension_amount;
					$data['company_id']     = $employee->company_id;

					if ($data['payment_type'] == NULL) { //No Need This Line
						return response()->json(['payment_type_error' => __('Please select a payslip-type for this employee.')]);
					}

					$account_balance = DB::table('finance_bank_cashes')->where('id', config('variable.account_id'))->pluck('account_balance')->first();

					if ((int)$account_balance < (int)$request->net_salary)
					{
						return response()->json(['error' => 'requested balance is less then available balance']);
					}

					$new_balance = (int)$account_balance - (int)$request->net_salary;

					$finance_data = [];

					$finance_data['account_id'] = config('variable.account_id');
					$finance_data['amount'] = $request->net_salary;
					$finance_data ['expense_date'] = now()->format(env('Date_Format'));
					$finance_data ['expense_reference'] = trans('file.Payroll');


					FinanceBankCash::whereId($finance_data['account_id'])->update(['account_balance' => $new_balance]);

					$Expense = FinanceTransaction::create($finance_data);

					$finance_data['id'] = $Expense->id;

					FinanceExpense::create($finance_data);

					if ($employee->loans)
					{
						foreach ($employee->loans as $loan)
						{
							if($loan->time_remaining == '0')
							{
								$amount_remaining = 0;
								$time_remaining   = 0;
								$monthly_payable  = 0;
							}
							else
							{
								$amount_remaining = (int) $loan->amount_remaining - (int) $loan->monthly_payable;
								$time_remaining   = (int) $loan->time_remaining - 1;
								$monthly_payable  = $amount_remaining !=0 ? $loan->monthly_payable : 0;
							}
							SalaryLoan::whereId($loan->id)->update(['amount_remaining' => $amount_remaining, 'time_remaining' => $time_remaining,
								'monthly_payable' => $monthly_payable]);
						}
						$employee_loan = Employee::with('loans:id,employee_id,loan_title,loan_amount,time_remaining,amount_remaining,monthly_payable')
							->select('id', 'first_name', 'last_name', 'basic_salary', 'payslip_type')
							->findOrFail($id);
						$data['loans'] = $employee_loan->loans;
					}
					Payslip::create($data);
                    app(AttendancePolicyService::class)->markPolicyLogsProcessedForPayroll($employee->id, $request->month_year);
                    if ($arrears->isNotEmpty()) {
                        SalaryArrear::whereIn('id', $arrears->pluck('id')->all())->update(['is_processed' => true]);
                    }

					DB::commit();

				} catch (Exception $e)
				{
					DB::rollback();
					return response()->json(['error' => $e->getMessage()]);
				} catch (Throwable $e)
				{
					DB::rollback();
					return response()->json(['error' => $e->getMessage()]);
				}

				return response()->json(['success' => __('Data Added successfully.')]);
		}
		return response()->json(['success' => __('You are not authorized')]);
	}


	//--- Updated ----
	public function payBulk(Request $request)
	{
		$logged_user = auth()->user();
		if ($logged_user->can('make-bulk_payment'))
		{
			if (request()->ajax())
			{
                $first_date = date('Y-m-d', strtotime('first day of ' . $request->month_year));
				$employeeArrayId = $request->all_checkbox_id;
				//$employeesId = Employee::whereIntegerInRaw('id',$employeeArrayId)->whereIntegerNotInRaw('id',$paid_employee)->pluck('id');

				if (!empty($request->filter_company && $request->filter_department)) //No Need
				{
					$employees = Employee::with(['salaryBasic' => function ($query)
                        {
                            $query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
                        },
                        'allowances' => function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'commissions'=> function ($query) use ($first_date)
                        {
                            $query->where('first_date', $first_date);
                        },
                        'loans'=> function ($query) use ($first_date)
                        {
                            $query->where('first_date','<=', $first_date)
                            ->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
                        },
                        'deductions' => function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'otherPayments'=> function ($query) use ($first_date)
                        {
                            $query->where('first_date', $first_date);
                        },
						'overtimes'=> function ($query) use ($request)
						{
							$query->where('month_year', $request->month_year);
						}])
						->select('id', 'first_name', 'last_name', 'basic_salary', 'payslip_type','pension_type','pension_amount','company_id')
						->where('company_id', $request->filter_company)
						->where('department_id', $request->filter_department)
						->whereIntegerInRaw('id', $employeeArrayId)
                        ->where('is_active',1)->where('exit_date',NULL)
						->get();
				}
                elseif (!empty($request->filter_company)) //No Need
				{
					$employees = Employee::with(['salaryBasic' => function ($query)
                        {
                            $query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
                        },
                        'allowances' => function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'commissions'=> function ($query) use ($first_date)
                        {
                            $query->where('first_date', $first_date);
                        },
                        'loans'=> function ($query) use ($first_date)
                        {
                            $query->where('first_date','<=', $first_date)
                            ->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
                        },
                        'deductions' => function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'otherPayments'=> function ($query) use ($first_date)
                        {
                            $query->where('first_date', $first_date);
                        },
						'overtimes'=> function ($query) use ($request)
						{
							$query->where('month_year', $request->month_year);
						}])
						->select('id', 'first_name', 'last_name', 'basic_salary', 'payslip_type','pension_type','pension_amount','company_id')
						->where('company_id', $request->filter_company)
						->whereIntegerInRaw('id', $employeeArrayId)
                        ->where('is_active',1)->where('exit_date',NULL)
						->get();
				}
                else
				{
					$employees = Employee::with(['salaryBasic' => function ($query)
                        {
                            $query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
                        },
                        'allowances' => function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'commissions'=> function ($query) use ($first_date)
                        {
                            $query->where('first_date', $first_date);
                        },
                        'loans'=> function ($query) use ($first_date)
                        {
                            $query->where('first_date','<=', $first_date)
                            ->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
                        },
                        'deductions' => function ($query)
						{
							$query->orderByRaw('DATE_FORMAT(first_date, "%y-%m")');
						},
						'otherPayments'=> function ($query) use ($first_date)
                        {
                            $query->where('first_date', $first_date);
                        },
						'overtimes'=> function ($query) use ($request)
						{
							$query->where('month_year', $request->month_year);
						}])
						->select('id', 'first_name', 'last_name', 'basic_salary', 'payslip_type','pension_type','pension_amount','company_id')
						->whereIntegerInRaw('id', $employeeArrayId)
                        ->where('is_active',1)->where('exit_date',NULL)
						->get();
				}


				DB::beginTransaction();
					try
					{
						$total_sum = 0;
						foreach ($employees as $employee)
						{
                            //payslip_type & basic_salary
                            $salaryBasic = $this->salaryBasicForMonth((int) $employee->id, $first_date, $request->month_year);
                            if (! $salaryBasic) {
                                return response()->json(['payment_type_error' => __('Please set basic salary for the selected month before generating payslip.')]);
                            }
                            $payslip_type = $salaryBasic->payslip_type ?: 'Monthly';
                            $basicsalary = (float) $salaryBasic->basic_salary;

                            //Pension Amount
                            if ($employee->pension_type=="percentage") {
                                $pension_amount =  ($basicsalary * $employee->pension_amount) /100;
                            } else {
                                $pension_amount = $employee->pension_amount;
                            }

                            $type1          = "getArray";
                            $allowances    = $this->allowancesWithHra($employee, $first_date, $salaryBasic);
                            $deductions    = $this->deductions($employee, $first_date, $type1) ?? [];
                            $arrears = $this->monthlyArrears($employee->id, $request->month_year);
                            $arrearAmount = (float) $arrears->sum('amount');
                            $attendanceOt = $this->monthlyAttendanceOvertime($employee, $request->month_year, (float) $basicsalary);
                            $leaveMeta = $this->leaveDeductionMeta($employee, $request->month_year, (float) $basicsalary);
                            if ($leaveMeta['amount'] > 0) {
                                $deductions[] = [
                                    'deduction_title' => 'Leave Deduction (LOP '.$leaveMeta['days'].' days)',
                                    'deduction_amount' => (float) $leaveMeta['amount'],
                                    'deduction_type' => 'LOP',
                                ];
                            }
                            $arrearRows = $arrears->map(function ($item) {
                                return [
                                    'other_payment_title' => $this->arrearPayslipTitle($item),
                                    'other_payment_amount' => (float) $item->amount,
                                ];
                            })->values()->all();

                            $type2             = "getAmount";
                            $allowance_amount  = $this->allowances($employee, $first_date, $type2)
                                + $this->hraAmountFromSalaryBasic($salaryBasic);
                            $deduction_amount  = $this->deductions($employee, $first_date, $type2);


							//Net Salary
                            $total_hours = '00:00';
                            if ($payslip_type == 'Monthly'){
                                $net_salary = $this->totalSalary($employee, $payslip_type, $basicsalary, $allowance_amount, $deduction_amount, $pension_amount, 1, $arrearAmount, $leaveMeta['amount']);
                                $total_hours = $this->totalWorkedHours($employee);
                            }
                            else{
                                $total = 0;
                                $total_hours = $this->totalWorkedHours($employee);
                                sscanf($total_hours, '%d:%d', $hour, $min);
                                $total += $hour * 60 + $min;
                                $net_salary = $this->totalSalary($employee, $payslip_type, $basicsalary, $allowance_amount, $deduction_amount, $pension_amount, $total, $arrearAmount, $leaveMeta['amount']);
                            }
                            $net_salary = round($net_salary + $attendanceOt['amount'], 2);

							$data = [];
							$data['payslip_key']    = Str::random('20');
							$data['payslip_number'] = mt_rand(1000000000,9999999999);
							$data['payment_type']   = $payslip_type;
							$data['basic_salary']   = $basicsalary; //
							$data['allowances']     = $allowances;
							$data['commissions']    = $employee->commissions;
							$data['loans']          = $employee->loans;
							$data['deductions']     = $deductions;
							$data['overtimes']      = array_merge($employee->overtimes->toArray(), $attendanceOt['rows']);
							$data['other_payments'] = array_merge($employee->otherPayments->toArray(), $arrearRows);
							$data['month_year']     = $request->month_year;
							$data['net_salary']     = $net_salary;
							$data['status']         = 1;
                            $data['employee_id']    = $employee->id;
                            $data['hours_worked']   = $payslip_type === 'Hourly' ? (int) ($total ?? 0) : 0;
                            $data['pension_type']   = $employee->pension_type;
                            $data['pension_amount'] = $pension_amount;
                            $data['company_id']     = $employee->company_id;

							$total_sum = $total_sum + $net_salary;

							if ($employee->loans)
							{
								foreach ($employee->loans as $loan)
								{
									if($loan->time_remaining == '0')
									{
										$amount_remaining = 0;
										$time_remaining = 0;
										$monthly_payable = 0;
									}
									else
									{
										$amount_remaining = $loan->amount_remaining - $loan->monthly_payable;
										$time_remaining = $loan->time_remaining - 1;
										$monthly_payable = $amount_remaining !=0 ? $loan->monthly_payable : 0;
									}
									SalaryLoan::whereId($loan->id)->update(['amount_remaining' => $amount_remaining, 'time_remaining' => $time_remaining,
										'monthly_payable' => $monthly_payable]);
								}
								$employee_loan = Employee::with('loans:id,employee_id,loan_title,loan_amount,time_remaining,amount_remaining,monthly_payable')
									->select('id', 'first_name', 'last_name', 'basic_salary', 'payslip_type')
									->findOrFail($employee->id);
								$data['loans'] = $employee_loan->loans;
							}

							if (empty($data['payment_type'])) {
								return response()->json(['payment_type_error' => __('Please set payslip type on employee Set Salary for this month.')]);
							}
							Payslip::create($data);
                            app(AttendancePolicyService::class)->markPolicyLogsProcessedForPayroll($employee->id, $request->month_year);
                            if ($arrears->isNotEmpty()) {
                                SalaryArrear::whereIn('id', $arrears->pluck('id')->all())->update(['is_processed' => true]);
                            }
						}


						$account_balance = DB::table('finance_bank_cashes')->where('id', config('variable.account_id'))->pluck('account_balance')->first();

						if ((int)$account_balance < $total_sum)
						{
							throw new Exception("requested balance is less then available balance");
						}

						$new_balance = (int)$account_balance - (int)$total_sum;

						$finance_data = [];

						$finance_data['account_id'] = config('variable.account_id');
						$finance_data['amount'] = $total_sum;
						$finance_data ['expense_date'] = now()->format(env('Date_Format'));
						$finance_data ['expense_reference'] = trans('file.Payroll');


						FinanceBankCash::whereId($finance_data['account_id'])->update(['account_balance' => $new_balance]);

						$Expense = FinanceTransaction::create($finance_data);

						$finance_data['id'] = $Expense->id;

						FinanceExpense::create($finance_data);

						DB::commit();
					} catch (Exception $e)
					{
						DB::rollback();
						return response()->json(['error' =>  $e->getMessage()]);
					} catch (Throwable $e)
					{
						DB::rollback();
						return response()->json(['error' => $e->getMessage()]);
					}

					return response()->json(['success' => __('Paid Successfully')]);
			}
		}

		return response()->json(['error' => __('Error')]);
	}

    protected function monthlyArrears(int $employeeId, string $monthYear)
    {
        $target = Carbon::parse('first day of '.$monthYear)->startOfDay();
        $all = SalaryArrear::where('employee_id', $employeeId)
            ->where('is_processed', false)
            ->get();

        return $all->filter(function ($arrear) use ($target) {
            try {
                $arrearMonth = Carbon::parse('first day of '.$arrear->month_year_for)->startOfDay();
                return $arrearMonth->lte($target);
            } catch (\Throwable $e) {
                return true;
            }
        })->values();
    }

    protected function salaryBasicForMonth(int $employeeId, string $firstDate, ?string $monthYear = null): ?SalaryBasic
    {
        if ($monthYear) {
            $byMonth = SalaryBasic::where('employee_id', $employeeId)
                ->where('month_year', $monthYear)
                ->orderByDesc('id')
                ->first();
            if ($byMonth) {
                return $byMonth;
            }
        }

        $salaryBasic = SalaryBasic::where('employee_id', $employeeId)
            ->whereNotNull('first_date')
            ->whereDate('first_date', '<=', $firstDate)
            ->orderByDesc('first_date')
            ->first();

        if ($salaryBasic) {
            return $salaryBasic;
        }

        return SalaryBasic::where('employee_id', $employeeId)
            ->orderByRaw('COALESCE(first_date, created_at) DESC')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Set Salary (salary_basics) is the source of truth for legacy pay list & bulk pay.
     */
    protected function resolveMonthSalaryData(Employee $employee, string $monthYear): array
    {
        $firstDate = date('Y-m-d', strtotime('first day of ' . $monthYear));
        $salaryBasic = $this->salaryBasicForMonth((int) $employee->id, $firstDate, $monthYear);

        $basic = $salaryBasic ? (float) $salaryBasic->basic_salary : (float) ($employee->basic_salary ?? 0);
        $payslipType = $salaryBasic?->payslip_type ?? $employee->payslip_type ?? 'Monthly';

        return [
            'salary_basic' => $salaryBasic,
            'basic_salary' => $basic,
            'payslip_type' => $payslipType ?: 'Monthly',
            'hra_amount' => $this->hraAmountFromSalaryBasic($salaryBasic),
        ];
    }

    protected function hraAmountFromSalaryBasic(?SalaryBasic $salaryBasic): float
    {
        if (! $salaryBasic) {
            return 0.0;
        }

        $hra = (float) ($salaryBasic->hra_amount ?? 0);
        if ($hra > 0) {
            return round($hra, 2);
        }

        $basic = (float) $salaryBasic->basic_salary;

        return $basic > 0
            ? SalaryBasic::suggestedMonthlyHra($salaryBasic->hra_city_type, $basic)
            : 0.0;
    }

    protected function allowancesWithHra(Employee $employee, string $firstDate, ?SalaryBasic $salaryBasic): array
    {
        $allowances = $this->allowances($employee, $firstDate, 'getArray') ?? [];

        $hra = $this->hraAmountFromSalaryBasic($salaryBasic);
        if ($hra <= 0) {
            return $allowances;
        }

        foreach ($allowances as $row) {
            $title = is_array($row) ? ($row['allowance_title'] ?? '') : ($row->allowance_title ?? '');
            if (stripos($title, 'hra') !== false || stripos($title, 'house rent') !== false) {
                return $allowances;
            }
        }

        $allowances[] = [
            'employee_id' => $employee->id,
            'allowance_title' => __('House Rent Allowance (HRA)'),
            'allowance_amount' => $hra,
            'is_taxable' => 1,
        ];

        return $allowances;
    }

    protected function arrearPayslipTitle(SalaryArrear $arrear): string
    {
        $label = (float) $arrear->amount < 0 || $arrear->arrear_type === 'recovery'
            ? 'Arrear Recovery'
            : 'Arrear';
        $component = $arrear->component ? ' - '.$arrear->component : '';
        $from = $arrear->from_month ?: $arrear->month_year_for;
        $to = $arrear->to_month ?: $from;
        $period = $from === $to ? $from : $from.' to '.$to;

        return $label.$component.' ('.$period.')';
    }

    protected function leaveDeductionMeta(Employee $employee, string $monthYear, float $basicSalary): array
    {
        $monthStart = Carbon::parse('first day of '.$monthYear)->startOfDay();
        $company = Company::find($employee->company_id);
        $basis = (string) ($company->lop_days_basis ?? 'month_days');
        $divisor = match ($basis) {
            'working_26' => 26,
            'working_22' => 22,
            default => (int) $monthStart->daysInMonth,
        };

        $totalLopDays = app(AttendanceIntegrationService::class)->calculateLOPDays($employee->id, $monthYear);
        if ($totalLopDays <= 0) {
            return ['days' => 0, 'amount' => 0, 'basis' => $basis];
        }

        $amount = round((max($basicSalary, 0) / max($divisor, 1)) * $totalLopDays, 2);

        return [
            'days' => round($totalLopDays, 2),
            'amount' => $amount,
            'basis' => $basis,
        ];
    }

    protected function payslipHoursWorked(string $paymentType, Employee $employee, Request $request): string
    {
        $hours = $request->worked_hours ?? $request->total_hours ?? null;
        if ($paymentType === 'Hourly') {
            return $hours && $hours !== '' ? (string) $hours : (string) $this->totalWorkedHours($employee);
        }

        return 0;
    }

    protected function unpaidLeaveDaysForMonth(int $employeeId, int $companyId, Carbon $monthStart, Carbon $monthEnd): float
    {
        $leaves = leave::with('LeaveType:id,is_paid')
            ->where('employee_id', $employeeId)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $monthEnd->toDateString())
            ->whereDate('end_date', '>=', $monthStart->toDateString())
            ->get();

        if ($leaves->isEmpty()) {
            return 0;
        }

        $holidays = Holiday::where('company_id', $companyId)
            ->where(function ($q) use ($monthStart, $monthEnd) {
                $q->whereBetween('start_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->orWhereBetween('end_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->orWhere(function ($sq) use ($monthStart, $monthEnd) {
                        $sq->whereDate('start_date', '<=', $monthStart->toDateString())
                            ->whereDate('end_date', '>=', $monthEnd->toDateString());
                    });
            })
            ->get(['start_date', 'end_date']);

        $days = 0.0;

        foreach ($leaves as $lv) {
            if ((bool) optional($lv->LeaveType)->is_paid) {
                continue;
            }

            $start = Carbon::parse($lv->getRawOriginal('start_date'))->max($monthStart);
            $end = Carbon::parse($lv->getRawOriginal('end_date'))->min($monthEnd);
            if ($start->gt($end)) {
                continue;
            }

            if ((bool) $lv->is_half_day && $start->isSameDay($end)) {
                if (! $start->isSunday() && ! $this->isCompanyHoliday($start, $holidays)) {
                    $days += 0.5;
                }
                continue;
            }

            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                if (! $cursor->isSunday() && ! $this->isCompanyHoliday($cursor, $holidays)) {
                    $days += 1;
                }
                $cursor->addDay();
            }
        }

        return $days;
    }

    protected function isCompanyHoliday(Carbon $day, $holidays): bool
    {
        foreach ($holidays as $holiday) {
            $hStart = Carbon::parse($holiday->start_date)->startOfDay();
            $hEnd = Carbon::parse($holiday->end_date)->endOfDay();
            if ($day->between($hStart, $hEnd)) {
                return true;
            }
        }

        return false;
    }

    protected function monthlyAttendanceOvertime(Employee $employee, string $monthYear, float $basicSalary): array
    {
        $monthStart = Carbon::parse('first day of '.$monthYear)->startOfDay();
        $monthEnd = Carbon::parse('last day of '.$monthYear)->endOfDay();
        $company = Company::find($employee->company_id);
        $minMinutes = max((int) ($company->overtime_min_minutes ?? 30), 0);

        $hours = (float) OvertimeRequest::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->sum('hours');

        if ($hours <= 0) {
            $hours = (float) Attendance::where('employee_id', $employee->id)
                ->whereBetween('attendance_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->where('overtime_status', 'approved')
                ->sum('overtime_hours');
        }

        $minutes = (int) round($hours * 60);
        if ($minutes < $minMinutes) {
            return ['amount' => 0.0, 'rows' => []];
        }

        $ratePerHour = round(((float) $basicSalary / 30 / 8), 2);
        $amount = round($hours * $ratePerHour, 2);

        return [
            'amount' => $amount,
            'rows' => [[
                'overtime_title' => 'Attendance OT (Auto)',
                'no_of_days' => 0,
                'overtime_hours' => round($hours, 2),
                'overtime_rate' => $ratePerHour,
                'overtime_amount' => $amount,
            ]],
        ];
    }

    protected function allowances($employee, $first_date, $type)
    {
        if ($type == 'getArray') {
            $allowances = [];
            if (!$employee->allowances->isEmpty()) {
                foreach($employee->allowances as $item) {
                    if($item->first_date <= $first_date){
                        $allowances = array();
                        foreach($employee->allowances as $key => $value) {
                            if($value->first_date <= $first_date){
                                //$allowances = array();
                                if ($item->first_date == $value->first_date) {
                                    $allowances[] =  $employee->allowances[$key];
                                }
                            }
                        }

                    }
                }
            }

            return $allowances;
        }
        elseif ($type == 'getAmount') {
            $allowance_amount = 0;
            if (!$employee->allowances->isEmpty()) {
                foreach($employee->allowances as $item) {
                    if($item->first_date <= $first_date){
                        // $allowance_amount = SalaryAllowance::where('month_year',$item->month_year)->where('employee_id',$item->employee_id)->sum('allowance_amount');
                        $allowance_amount = 0;
                        foreach($employee->allowances as $value) {
                            if($value->first_date <= $first_date){
                                if ($item->first_date == $value->first_date) {
                                    $allowance_amount += $value->allowance_amount;
                                }
                            }
                        }
                    }
                }
            }

            return $allowance_amount;
        }

    }

    protected function deductions($employee, $first_date, $type)
    {
        if ($type == 'getArray') {
            $deductions = [];
            if (! $employee->deductions->isEmpty()) {
                foreach ($employee->deductions as $item) {
                    if ($item->first_date <= $first_date) {
                        foreach ($employee->deductions as $key => $value) {
                            if ($value->first_date <= $first_date && $item->first_date == $value->first_date) {
                                $deductions[] = $employee->deductions[$key];
                            }
                        }
                    }
                }
            }

            return $deductions;
        }

        if ($type == 'getAmount') {
            $deduction_amount = 0;
            if (!$employee->deductions->isEmpty()) {
                foreach($employee->deductions as $item) {
                    if($item->first_date <= $first_date){
                        $deduction_amount = 0;
                        foreach($employee->deductions as $value) {
                            if($value->first_date <= $first_date){
                                if ($item->first_date == $value->first_date) {
                                    $deduction_amount += $value->deduction_amount;
                                }
                            }
                        }
                    }
                }
            }
            return $deduction_amount;
        }
        elseif($type=="getArray") {
            if (!$employee->deductions->isEmpty()) {
                foreach($employee->deductions as $item) {
                    if($item->first_date <= $first_date){
                        $deductions = array();
                        foreach($employee->deductions as $key => $value) {
                            if($value->first_date <= $first_date){
                                if ($item->first_date == $value->first_date) {
                                    $deductions[] =  $employee->deductions[$key];
                                }
                            }
                        }
                    }
                }
            }else {
                $deductions = [];
            }
            return $deductions;
        }
    }
}


