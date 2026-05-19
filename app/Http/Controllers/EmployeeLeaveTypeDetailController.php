<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeLeaveTypeDetail;
use App\Models\LeaveType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EmployeeLeaveTypeDetailController extends Controller
{
    public function index($employee)
	{
        if (request()->ajax())
        {
            $employeeModel = Employee::find($employee);
            $currentYear = Carbon::now()->year;
            $leaveTypeUnserialize = [];

            if ($employeeModel) {
                $leaveTypeUnserialize = LeaveType::query()
                    ->leftJoin('employee_leave_balances', function ($join) use ($employee, $currentYear) {
                        $join->on('employee_leave_balances.leave_type_id', '=', 'leave_types.id')
                            ->where('employee_leave_balances.employee_id', '=', $employee)
                            ->where('employee_leave_balances.year', '=', $currentYear);
                    })
                    ->where(function ($query) use ($employeeModel) {
                        $query->where('leave_types.company_id', $employeeModel->company_id)
                            ->orWhereNull('leave_types.company_id');
                    })
                    ->orderBy('leave_types.leave_type')
                    ->get([
                        'leave_types.id as leave_type_id',
                        'leave_types.leave_type',
                        DB::raw('COALESCE(NULLIF(leave_types.allocation_value, 0), leave_types.allocated_day, employee_leave_balances.opening_balance, 0) as allocated_day'),
                        DB::raw('COALESCE(employee_leave_balances.remaining, COALESCE(NULLIF(leave_types.allocation_value, 0), leave_types.allocated_day, 0)) as remaining_allocated_day'),
                    ])
                    ->map(function ($row) {
                        return [
                            'leave_type_id' => $row->leave_type_id,
                            'leave_type' => $row->leave_type,
                            'allocated_day' => number_format((float) $row->allocated_day, 2, '.', ''),
                            'remaining_allocated_day' => number_format((float) $row->remaining_allocated_day, 2, '.', ''),
                        ];
                    })
                    ->all();
            }

            if (empty($leaveTypeUnserialize) && $employeeLeaveTypeDetail = EmployeeLeaveTypeDetail::where('employee_id',$employee)->first()) {
                $leaveTypeUnserialize = unserialize($employeeLeaveTypeDetail->leave_type_detail);
            }



            return datatables()->of($leaveTypeUnserialize)
                ->setRowId(function ($row)
                {
                    return $row['leave_type_id'];
                })
                ->addColumn('leave_type', function ($row)
                {
                    return $row['leave_type'];
                })
                ->addColumn('allocated_day', function ($row)
                {
                    return $row['allocated_day'];
                })
                ->addColumn('remaining', function ($row)
                {
                    return $row['remaining_allocated_day'];
                })
                ->make(true);
        }
    }
}



// if ($employeeLeaveTypeDetail) {
//     $leaveTypeUnserialize = unserialize($employeeLeaveTypeDetail->leave_type_detail);

    // $remainingleaveTypeUnserialize = unserialize($employeeLeaveTypeDetail->leave_type_remaining);
    // for($i=0; $i< count($leaveTypeUnserialize) ; $i++) {
    //     $data[$i]['leave_type_id'] = $leaveTypeUnserialize[$i]['leave_type_id'];
    //     $data[$i]['leave_type'] = $leaveTypeUnserialize[$i]['leave_type'];
    //     $data[$i]['allocated_day'] = $leaveTypeUnserialize[$i]['allocated_day'];
    //     $data[$i]['remaining_allocated_day'] = $leaveTypeUnserialize[$i]['remaining_allocated_day'];
    // }
// }
