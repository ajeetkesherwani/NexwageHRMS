<?php

namespace App\Http\Controllers;

use App\Models\AttendancePolicyLog;
use App\Models\Employee;
use Illuminate\Http\Request;

class EmployeeAttendancePolicyLogController extends Controller
{
    public function index(Request $request, Employee $employee)
    {
        if (! auth()->user()->can('view-details-employee')) {
            abort(403);
        }

        if ($request->ajax()) {
            $logs = AttendancePolicyLog::with(['leaveType:id,leave_type'])
                ->where('employee_id', $employee->id)
                ->orderByDesc('action_date')
                ->orderByDesc('id');

            return datatables()->of($logs)
                ->addColumn('action_label', fn ($row) => AttendancePolicyLog::actionLabel($row->action_type))
                ->addColumn('leave_type_name', fn ($row) => $row->leaveType?->leave_type ?? '—')
                ->addColumn('payroll_status', function ($row) {
                    return $row->included_in_payroll
                        ? '<span class="badge badge-success">In payslip '.e($row->payroll_month_year ?? '').'</span>'
                        : '<span class="badge badge-warning">Pending payroll</span>';
                })
                ->editColumn('action_date', fn ($row) => $row->action_date?->format(env('Date_Format', 'd-m-Y')))
                ->editColumn('days', fn ($row) => number_format((float) $row->days, 2))
                ->editColumn('attendance_status', fn ($row) => ucwords(str_replace('_', ' ', $row->attendance_status)))
                ->rawColumns(['payroll_status'])
                ->make(true);
        }

        return view('employee.attendance_policy_logs.index', compact('employee'));
    }
}
