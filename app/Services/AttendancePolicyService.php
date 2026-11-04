<?php

namespace App\Services;

use App\Models\AttendancePolicy;
use App\Models\AttendancePolicyLog;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance as EmployeeLeaveAllocation;
use App\Models\LeaveType;
use Carbon\Carbon;

/**
 * Resolves attendance policies and computes punch metrics (late, status, leave/LOP actions).
 */
class AttendancePolicyService
{
    public function resolvePolicy(Employee $employee, Carbon $date): ?AttendancePolicy
    {
        $employee->loadMissing('company');
        $ownerId = (int) ($employee->company?->user_id ?? 0);
        if ($ownerId <= 0) {
            return null;
        }

        $employeeBranchCompanyId = (int) ($employee->company_id ?? 0);

        $base = AttendancePolicy::query()
            ->where('company_id', $ownerId)
            ->where('status', true)
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', $date);
            })
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date);
            });

        if ($employeeBranchCompanyId > 0) {
            $branchPolicy = (clone $base)
                ->where('branch_id', $employeeBranchCompanyId)
                ->orderByDesc('id')
                ->first();
            if ($branchPolicy) {
                return $branchPolicy;
            }
        }

        return (clone $base)->whereNull('branch_id')->orderByDesc('id')->first();
    }

    public function deductionDaysForStatus(AttendancePolicy $policy, string $status): float
    {
        return match ($status) {
            'half_day' => (float) ($policy->half_day_deduction_days ?? 0.5),
            'absent' => (float) ($policy->absent_deduction_days ?? 1),
            default => 0.0,
        };
    }

    public function getShiftTimes($shift, Carbon $date): array
    {
        $dayIn = strtolower($date->format('l')) . '_in';
        $dayOut = strtolower($date->format('l')) . '_out';

        return [
            'in' => $shift ? ($shift->$dayIn ?? null) : null,
            'out' => $shift ? ($shift->$dayOut ?? null) : null,
        ];
    }

    public function evaluatePunchIn(Employee $employee, Carbon $punchTime, bool $isOffDay, $shift): array
    {
        $policy = $this->resolvePolicy($employee, $punchTime);
        $times = $this->getShiftTimes($shift, $punchTime);
        $dateStr = $punchTime->format('Y-m-d');
        
        $isLate = false;
        $lateMinutes = 0;
        $timeLate = null;
        $attendanceStatus = 'present';
        
        if ($times['in'] && !$isOffDay) {
            $shiftInDt = Carbon::parse($dateStr . ' ' . $times['in']);
            $rawLate = max(0, $shiftInDt->diffInMinutes($punchTime, false));
            $grace = (int) ($policy?->late_grace_minutes ?? 0);
            $lateMinutes = max(0, $rawLate - $grace);

            if ($lateMinutes > 0) {
                $isLate = true;
                $timeLate = $this->formatMinutes($lateMinutes);
            }

            if ($policy) {
                if ($policy->absent_after_minutes && $lateMinutes >= (int) $policy->absent_after_minutes) {
                    $attendanceStatus = 'absent';
                } elseif ($policy->halfday_after_minutes && $lateMinutes >= (int) $policy->halfday_after_minutes) {
                    $attendanceStatus = 'half_day';
                }
            }
        }

        $actions = ['lop_days' => 0.0, 'leave_deducted' => 0.0, 'logs' => []];

        
        if ($policy && in_array($attendanceStatus, ['half_day', 'absent'], true)) {
            $actions = $this->applyStatusActions($employee, $policy, $attendanceStatus, $punchTime);
        }
        
        return [
            'policy' => $policy,
            'is_late' => $isLate,
            'late_minutes' => $lateMinutes,
            'time_late' => $timeLate,
            'attendance_status' => $attendanceStatus,
            'shift_in' => $times['in'],
            'shift_out' => $times['out'],
            'actions' => $actions,
        ];
    }

    public function evaluatePunchOut(
        Employee $employee,
        Carbon $clockIn,
        Carbon $clockOut,
        bool $isOffDay,
        $shift,
        $company,
        ?AttendancePolicy $policy = null
    ): array {
        $policy = $policy ?? $this->resolvePolicy($employee, $clockOut);
        $times = $this->getShiftTimes($shift, $clockOut);
        $dateStr = $clockOut->format('Y-m-d');

        $totalMinutes = $clockIn->diffInMinutes($clockOut);
        $totalWork = $this->formatMinutes($totalMinutes);
        $totalHours = round($totalMinutes / 60, 2);

        $earlyMinutes = 0;
        $earlyLeaving = null;

        if ($times['out'] && !$isOffDay) {
            $shiftOutDt = Carbon::parse($dateStr . ' ' . $times['out']);
            if ($clockOut->lt($shiftOutDt)) {
                $rawEarly = $clockOut->diffInMinutes($shiftOutDt);
                $grace = (int) ($policy?->early_exit_grace_minutes ?? 0);
                $earlyMinutes = max(0, $rawEarly - $grace);
                if ($earlyMinutes > 0) {
                    $earlyLeaving = $this->formatMinutes($earlyMinutes);
                }
            }
        }

        $overtimeHours = 0.0;
        $overtime = '00:00';
        $overtimeStatus = null;

        $otRule = $policy ? \App\Models\AttendancePolicyOtRule::where('attendance_policy_id', $policy->id)->where('status', true)->first() : null;

        if ($otRule && $otRule->ot_enabled) {
            $extraMinutes = 0;
            if ($isOffDay) {
                $extraMinutes = $totalMinutes;
            } elseif ($times['in'] && $times['out']) {
                $shiftMinutes = Carbon::parse($dateStr . ' ' . $times['in'])
                    ->diffInMinutes(Carbon::parse($dateStr . ' ' . $times['out']));
                $extraMinutes = max(0, $totalMinutes - $shiftMinutes);
            }

            $startAfter = (int) ($otRule->ot_start_after_minutes ?? 0);
            $minOt = (int) ($otRule->minimum_ot_minutes ?? 0);

            if ($extraMinutes >= $startAfter && $extraMinutes >= $minOt) {
                $calculableMinutes = $extraMinutes;

                $roundOff = (int) ($otRule->round_off_minutes ?? 0);
                if ($roundOff > 0) {
                    $calculableMinutes = floor($calculableMinutes / $roundOff) * $roundOff;
                }

                // Both limits are stored in minutes (see OT rule form + migration).
                $maxOtDay = (int) ($otRule->max_ot_per_day ?? 0);
                if ($maxOtDay > 0 && $calculableMinutes > $maxOtDay) {
                    $calculableMinutes = $maxOtDay;
                }

                $maxOtMonth = (int) ($otRule->max_ot_per_month ?? 0);
                if ($maxOtMonth > 0 && $calculableMinutes > 0) {
                    $usedHours = (float) \App\Models\Attendance::where('employee_id', $employee->id)
                        ->whereBetween('attendance_date', [
                            $clockOut->copy()->startOfMonth()->format('Y-m-d'),
                            $clockOut->copy()->endOfMonth()->format('Y-m-d'),
                        ])
                        ->whereDate('attendance_date', '!=', $dateStr)
                        ->sum('overtime_hours');
                    $remaining = max(0, $maxOtMonth - (int) round($usedHours * 60));
                    $calculableMinutes = min($calculableMinutes, $remaining);
                }

                $calculableMinutes = (int) $calculableMinutes;

                if ($calculableMinutes > 0) {
                    $overtimeHours = round($calculableMinutes / 60, 2);
                    $overtime = $this->formatMinutes($calculableMinutes);
                    $overtimeStatus = $otRule->auto_approve ? 'approved' : 'pending';
                }
            }
        } elseif (!$otRule) {
            // Fallback to old logic if no rule is defined
            if ($isOffDay) {
                $overtimeHours = $totalHours;
                $overtime = $totalWork;
                $overtimeStatus = 'pending';
            } elseif ($times['in'] && $times['out']) {
                $shiftMinutes = Carbon::parse($dateStr . ' ' . $times['in'])
                    ->diffInMinutes(Carbon::parse($dateStr . ' ' . $times['out']));
                $extraMinutes = max(0, $totalMinutes - $shiftMinutes);
                $minOtMinutes = (int) ($company->overtime_min_minutes ?? 30);

                if ($extraMinutes >= $minOtMinutes) {
                    $overtimeHours = round($extraMinutes / 60, 2);
                    $overtime = $this->formatMinutes($extraMinutes);
                    $overtimeStatus = 'pending';
                }
            }
        }

        $shortMinutes = 0;
        if ($policy && !$isOffDay && $times['in'] && $times['out']) {
            $shiftMinutes = Carbon::parse($dateStr . ' ' . $times['in'])
                ->diffInMinutes(Carbon::parse($dateStr . ' ' . $times['out']));
            $shortMinutes = max(0, $shiftMinutes - $totalMinutes);
        }

        return [
            'total_minutes' => $totalMinutes,
            'total_work' => $totalWork,
            'total_hours' => $totalHours,
            'early_minutes' => $earlyMinutes,
            'early_leaving' => $earlyLeaving,
            'short_minutes' => $shortMinutes,
            'overtime' => $overtime,
            'overtime_hours' => $overtimeHours,
            'overtime_status' => $overtimeStatus,
            'shift_in' => $times['in'],
            'shift_out' => $times['out'],
        ];
    }

    /**
     * Apply leave / LOP per policy and write audit logs for payroll & employee profile.
     *
     * @return array{lop_days: float, leave_deducted: float, logs: array<int, AttendancePolicyLog>}
     */
    public function applyStatusActions(
        Employee $employee,
        AttendancePolicy $policy,
        string $status,
        Carbon $actionDate,
        ?int $attendanceId = null
    ): array {
        $days = $this->deductionDaysForStatus($policy, $status);
        
        if ($days <= 0) {
            return ['lop_days' => 0.0, 'leave_deducted' => 0.0, 'logs' => []];
        }

        $employee->loadMissing('company');
        $logs = [];
        $leaveDeducted = 0.0;
        $lopDays = 0.0;
        $leaveTypeId = (int) ($policy->deduct_leave_type_id ?? 0);

        if ($policy->auto_leave_deduction && $leaveTypeId > 0) {
            $deductResult = $this->deductLeaveBalance($employee->id, $leaveTypeId, $days);
            
            $leaveDeducted = $deductResult['deducted'];
            $shortfall = $deductResult['shortfall'];

            if ($leaveDeducted > 0) {
                $leaveName = LeaveType::find($leaveTypeId)?->leave_type ?? 'Leave';
                $logs[] = $this->writeLog($employee, $policy, $status, $actionDate, 'leave_deduct', $leaveDeducted, $attendanceId, $leaveTypeId,
                    "Deducted {$leaveDeducted} day(s) from {$leaveName}. Balance: {$deductResult['before']} → {$deductResult['after']}.",
                    $deductResult['before'],
                    $deductResult['after'],
                    false
                );
            }

            if ($shortfall > 0) {
                $payrollNote = $policy->auto_lop_enabled
                    ? "{$shortfall} day(s) will count in payroll LOP."
                    : 'Enable Payroll LOP on policy to deduct salary for remaining days.';
                $logs[] = $this->writeLog($employee, $policy, $status, $actionDate, 'lop_shortfall', $shortfall, $attendanceId, $leaveTypeId,
                    "Leave balance not enough (needed {$days}, available {$deductResult['before']}). {$payrollNote}",
                    $deductResult['before'],
                    $deductResult['after'],
                    (bool) $policy->auto_lop_enabled
                );
                if ($policy->auto_lop_enabled) {
                    $lopDays += $shortfall;
                }
            }
        }

        if ($policy->auto_lop_enabled && $leaveDeducted <= 0 && $lopDays <= 0) {
            $logs[] = $this->writeLog($employee, $policy, $status, $actionDate, 'lop', $days, $attendanceId, $leaveTypeId ?: null,
                'Marked for payroll LOP (salary deduction).',
                null,
                null,
                true
            );
            $lopDays = $days;
        }
        // dd($lopDays, $leaveDeducted, $logs);
        return ['lop_days' => $lopDays, 'leave_deducted' => $leaveDeducted, 'logs' => $logs];
    }

    /**
     * @return array{deducted: float, shortfall: float, before: float, after: float}
     */
    protected function deductLeaveBalance(int $employeeId, int $leaveTypeId, float $days): array
    {
        $allocation = EmployeeLeaveAllocation::where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->orderByDesc('id')
            ->first();
        // dd($allocation);
        $before = (float) ($allocation->remaining ?? 0);
        if (!$allocation || $allocation->remaining === null) {
            return ['deducted' => 0.0, 'shortfall' => $days, 'before' => $before, 'after' => $before];
        }

        $deducted = min($days, max(0, $before));
        $shortfall = max(0, $days - $deducted);
        $after = max(0, $before - $deducted);

        $allocation->remaining = $after;
        $allocation->save();

        return ['deducted' => $deducted, 'shortfall' => $shortfall, 'before' => $before, 'after' => $after];
    }

    protected function writeLog(
        Employee $employee,
        AttendancePolicy $policy,
        string $status,
        Carbon $actionDate,
        string $actionType,
        float $days,
        ?int $attendanceId,
        ?int $leaveTypeId,
        string $remarks,
        ?float $balanceBefore = null,
        ?float $balanceAfter = null,
        bool $countsForPayroll = false
    ): AttendancePolicyLog {
        return AttendancePolicyLog::create([
            'employee_id' => $employee->id,
            'company_id' => $employee->company_id,
            'attendance_policy_id' => $policy->id,
            'attendance_id' => $attendanceId,
            'leave_type_id' => $leaveTypeId,
            'action_date' => $actionDate->toDateString(),
            'attendance_status' => $status,
            'action_type' => $actionType,
            'days' => $days,
            'leave_balance_before' => $balanceBefore,
            'leave_balance_after' => $balanceAfter,
            'remarks' => $remarks,
            'counts_for_payroll' => $countsForPayroll,
        ]);
    }

    public function policyLopDaysForPayroll(int $employeeId, string $monthYear, bool $onlyUnprocessed = true): float
    {
        $monthStart = Carbon::parse('first day of '.$monthYear)->startOfDay();
        $monthEnd = Carbon::parse('last day of '.$monthYear)->endOfDay();

        $query = AttendancePolicyLog::where('employee_id', $employeeId)
            ->whereBetween('action_date', [$monthStart, $monthEnd])
            ->where('counts_for_payroll', true);

        if ($onlyUnprocessed) {
            $query->where('included_in_payroll', false);
        }

        return (float) $query->sum('days');
    }

    public function markPolicyLogsProcessedForPayroll(int $employeeId, string $monthYear): void
    {
        $monthStart = Carbon::parse('first day of '.$monthYear)->startOfDay();
        $monthEnd = Carbon::parse('last day of '.$monthYear)->endOfDay();

        AttendancePolicyLog::where('employee_id', $employeeId)
            ->whereBetween('action_date', [$monthStart, $monthEnd])
            ->where('counts_for_payroll', true)
            ->where('included_in_payroll', false)
            ->update([
                'included_in_payroll' => true,
                'payroll_month_year' => $monthYear,
            ]);
    }

    protected function formatMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
