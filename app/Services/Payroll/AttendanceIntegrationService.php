<?php

namespace App\Services\Payroll;

use App\Models\Attendance;
use App\Models\AttendancePolicyLog;
use App\Models\Employee;
use App\Models\leave;
use App\Services\AttendancePolicyService;
use Carbon\Carbon;

class AttendanceIntegrationService
{
    public function __construct(
        protected AttendancePolicyService $policyService
    ) {}

    /**
     * LOP days = unpaid approved leaves + attendance policy logs (lop / lop_shortfall).
     */
    public function calculateLOPDays($employee_id, $month_year)
    {
        $date = Carbon::parse($month_year);
        $startDate = $date->copy()->startOfMonth();
        $endDate = $date->copy()->endOfMonth();

        $employee = Employee::with(['officeShift.weekdays', 'officeShift.weekRules'])->find($employee_id);
        $lopDays = $this->unpaidLeaveDays(
            $employee_id,
            $startDate,
            $endDate,
            $employee ? $employee->officeShift : null
        );

        if ($employee) {
            $policyLop = $this->policyService->policyLopDaysForPayroll($employee_id, $month_year, true);
            $lopDays += $policyLop;

            if ($policyLop <= 0) {
                $lopDays += $this->legacyAttendancePolicyLopDays($employee, $startDate, $endDate);
            }
        }

        return round($lopDays, 2);
    }

    protected function unpaidLeaveDays(int $employeeId, Carbon $startDate, Carbon $endDate, $officeShift = null): float
    {
        $lopDays = 0;
        $unpaidLeaves = leave::where('employee_id', $employeeId)
            ->where('status', 'approved')
            ->whereHas('LeaveType', function ($q) {
                $q->where('is_paid', false);
            })
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                    ->orWhereBetween('end_date', [$startDate, $endDate]);
            })
            ->get();

        foreach ($unpaidLeaves as $leaveRecord) {
            $leaveStart = Carbon::parse($leaveRecord->start_date);
            $leaveEnd = Carbon::parse($leaveRecord->end_date);

            $effectiveStart = $leaveStart->max($startDate);
            $effectiveEnd = $leaveEnd->min($endDate);

            $lopDays += leave::calculateLeaveDays(
                $effectiveStart,
                $effectiveEnd,
                $leaveRecord->is_half_day,
                $leaveRecord->company_id,
                $officeShift
            );
        }

        return $lopDays;
    }

    protected function legacyAttendancePolicyLopDays(Employee $employee, Carbon $startDate, Carbon $endDate): float
    {
        $days = 0.0;
        $records = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->whereIn('attendance_status', ['absent', 'half_day'])
            ->get(['attendance_date', 'attendance_status']);

        $loggedDates = AttendancePolicyLog::where('employee_id', $employee->id)
            ->whereBetween('action_date', [$startDate, $endDate])
            ->pluck('action_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip();

        foreach ($records as $attendance) {
            $dateKey = Carbon::parse($attendance->attendance_date)->toDateString();
            if ($loggedDates->has($dateKey)) {
                continue;
            }

            $policy = $this->policyService->resolvePolicy($employee, Carbon::parse($attendance->attendance_date));
            if (!$policy?->auto_lop_enabled) {
                continue;
            }

            $days += $this->policyService->deductionDaysForStatus($policy, (string) $attendance->attendance_status);
        }

        return $days;
    }

    public function calculateOvertimeHours($employee_id, $month_year)
    {
        $date = Carbon::parse($month_year);
        $startDate = $date->copy()->startOfMonth();
        $endDate = $date->copy()->endOfMonth();

        return round((float) Attendance::where('employee_id', $employee_id)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->sum('overtime_hours'), 2);
    }
}
