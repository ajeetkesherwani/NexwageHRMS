<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Holiday;
use App\Models\company;
use App\Models\leave;
use App\Models\SalaryDeduction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SalaryDeductionController extends Controller
{

	public function show(Employee $employee)
	{
		$logged_user = auth()->user();

		if (auth()->user()->can('view-details-employee'))
		{
			if (request()->ajax())
			{
                $monthYear = request('month_year');
                if ($monthYear) {
                    return datatables()->of($this->lopRows($employee, $monthYear))
                        ->setRowId(fn ($row) => md5($row['month_year'].'-'.$row['deduction_title']))
                        ->addColumn('action', fn () => '')
                        ->rawColumns(['action'])
                        ->make(true);
                }

				return datatables()->of(SalaryDeduction::where('employee_id', $employee->id)->orderByRaw('DATE_FORMAT(first_date, "%y-%m")')->get())
					->setRowId(function ($deduction)
					{
						return $deduction->id;
					})
					->addColumn('action', function ($data)
					{
						if (auth()->user()->can('modify-details-employee'))
						{
							$button = '<button type="button" name="edit" id="' . $data->id . '" class="deduction_edit btn btn-primary btn-sm"><i class="dripicons-pencil"></i></button>';
							$button .= '&nbsp;&nbsp;';
							$button .= '<button type="button" name="delete" id="' . $data->id . '" class="deduction_delete btn btn-danger btn-sm"><i class="dripicons-trash"></i></button>';

							return $button;
						} else
						{
							return '';
						}
					})
					->rawColumns(['action'])
					->make(true);
			}
			return view('employee.salary.deduction.index',compact('employee'));
		}
		return response()->json(['success' => __('You are not authorized')]);

	}

    protected function lopRows(Employee $employee, string $monthYear): array
    {
        $monthStart = Carbon::parse('first day of '.$monthYear)->startOfDay();
        $monthEnd = Carbon::parse('last day of '.$monthYear)->endOfDay();

        $unpaidDays = $this->unpaidLeaveDaysForMonth($employee->id, (int) $employee->company_id, $monthStart, $monthEnd);
        if ($unpaidDays <= 0) {
            return [];
        }

        $basicSalary = (float) (optional($employee->salaryBasic()->orderByDesc('first_date')->first())->basic_salary ?? 0);
        $company = company::find($employee->company_id);
        $basis = (string) ($company->lop_days_basis ?? 'month_days');
        $divisor = match ($basis) {
            'working_26' => 26,
            'working_22' => 22,
            default => (int) $monthStart->daysInMonth,
        };
        $amount = round((max($basicSalary, 0) / max($divisor, 1)) * $unpaidDays, 2);
        $basisLabel = match ($basis) {
            'working_26' => '26 Working Days',
            'working_22' => '22 Working Days',
            default => 'Month Days',
        };

        return [[
            'month_year' => $monthYear,
            'deduction_type' => 'LOP',
            'deduction_title' => 'Leave Deduction (Unpaid Leave '.$unpaidDays.' day)',
            'deduction_amount' => $amount,
            'basis' => $basisLabel,
        ]];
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

	public function store(Request $request,Employee $employee)
	{
		if (auth()->user()->can('store-details-employee'))
		{
			$validator = Validator::make($request->only('month_year','deduction_title', 'deduction_amount',
				'deduction_type'),
				[
					'month_year' => 'required',
					'deduction_title' => 'required',
					'deduction_amount' => 'required|numeric',
					'deduction_type' => 'required',
				]
			);

			if ($validator->fails())
			{
				return response()->json(['errors' => $validator->errors()->all()]);
			}

			$first_date = date('Y-m-d', strtotime('first day of ' . $request->month_year));

			$data = [];
			$data['month_year'] = $request->month_year;
			$data['first_date'] = $first_date;
			$data['deduction_title'] = $request->deduction_title;
			$data['employee_id'] = $employee->id;
			$data['deduction_amount'] = $request->deduction_amount;
			$data ['deduction_type'] = $request->deduction_type;


			SalaryDeduction::create($data);

			return response()->json(['success' => __('Data Added successfully.')]);
		}

		return response()->json(['success' => __('You are not authorized')]);
	}


		public function edit($id)
	{
		if(request()->ajax())
		{
			$data = SalaryDeduction::findOrFail($id);
			return response()->json(['data' => $data]);
		}
	}

	public function update(Request $request)
	{
		if (auth()->user()->can('modify-details-employee'))
		{
			$id = $request->hidden_id;

			$validator = Validator::make($request->only('month_year', 'deduction_title','deduction_amount',
				'deduction_type'),
				[
					'month_year' => 'required',
					'deduction_title' => 'required',
					'deduction_amount' => 'required|numeric',
					'deduction_type' =>'required',
				]
			);

			if ($validator->fails())
			{
				return response()->json(['errors' => $validator->errors()->all()]);
			}

			$first_date = date('Y-m-d', strtotime('first day of ' . $request->month_year));

			$data = [];
			$data['month_year'] = $request->month_year;
			$data['first_date'] = $first_date;
			$data['deduction_title'] =  $request->deduction_title;
			$data['deduction_amount'] = $request->deduction_amount;
			$data ['deduction_type'] = $request->deduction_type;

			SalaryDeduction::whereId($id)->update($data);

			return response()->json(['success' => __('Data is successfully updated')]);
		}
		return response()->json(['success' => __('You are not authorized')]);
	}

	/**
	 * Remove the specified resource from storage.
	 *
	 * @param int $id
	 * @return \Illuminate\Http\Response
	 */
	public function destroy($id)
	{
		if (auth()->user()->can('modify-details-employee'))
		{

			SalaryDeduction::whereId($id)->delete();

			return response()->json(['success' => __('Data is successfully deleted')]);
		}

		return response()->json(['success' => __('You are not authorized')]);
	}
}
