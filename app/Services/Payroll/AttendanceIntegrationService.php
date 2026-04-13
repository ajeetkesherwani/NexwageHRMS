<?php

namespace App\Services\Payroll;

use App\Models\Attendance;
use App\Models\leave;
use Carbon\Carbon;

class AttendanceIntegrationService
{
    /**
     * Calculate LOP (Loss of Pay) days for a specific month
     */
    public function calculateLOPDays($employee_id, $month_year)
    {
        $date = Carbon::parse($month_year);
        $startDate = $date->copy()->startOfMonth();
        $endDate = $date->copy()->endOfMonth();

        // 1. Get unpaid leaves
        $unpaidLeaves = leave::where('employee_id', $employee_id)
            ->where('status', 'approved')
            ->whereHas('LeaveType', function($q) {
                $q->where('is_paid', false);
            })
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                  ->orWhereBetween('end_date', [$startDate, $endDate]);
            })
            ->get();

        $lopDays = 0;
        foreach ($unpaidLeaves as $leave) {
            // Trim leave dates to current month if they overlap
            $leaveStart = Carbon::parse($leave->start_date);
            $leaveEnd = Carbon::parse($leave->end_date);
            
            $effectiveStart = $leaveStart->max($startDate);
            $effectiveEnd = $leaveEnd->min($endDate);
            
            // Calculate using the existing model helper if possible, or simple diff
            $lopDays += leave::calculateLeaveDays($effectiveStart, $effectiveEnd, $leave->is_half_day, $leave->company_id);
        }

        // 2. Identify Absents (Days with no attendance record, no leave, no holiday, no weekend)
        // This requires checking the company's shift/work-days policy.
        // For now, focusing on explicit LOP/Unpaid leaves as they are the source of truth for LOP.

        return $lopDays;
    }

    /**
     * Calculate Overtime hours based on attendance
     */
    public function calculateOvertimeHours($employee_id, $month_year)
    {
        $date = Carbon::parse($month_year);
        $startDate = $date->copy()->startOfMonth();
        $endDate = $date->copy()->endOfMonth();

        $totalOvertimeMinutes = Attendance::where('employee_id', $employee_id)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->sum('overtime_hours') * 60; // Assuming overtime_hours is decimal

        return round($totalOvertimeMinutes / 60, 2);
    }
}
