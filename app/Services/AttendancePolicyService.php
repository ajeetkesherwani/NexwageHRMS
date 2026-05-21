<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendancePolicy;
use App\Models\AttendancePenaltyRule;
use App\Models\Employee;
use App\Models\Warning;
use App\Models\EmployeeLeaveAllocation;
use Carbon\Carbon;

/**
 * Resolves attendance policies / penalty rules and computes punch metrics.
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

        $branchUserId = $ownerId;

        $base = AttendancePolicy::with([
            'penaltyRules' => fn ($q) => $q->where('status', 1)->orderByDesc('threshold'),
        ])
            ->where('company_id', $ownerId)
            ->where('status', true)
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', $date);
            })
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date);
            });

        return (clone $base)->where('branch_id', $branchUserId)->orderByDesc('id')->first()
            ?? (clone $base)->whereNull('branch_id')->orderByDesc('id')->first();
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

    /**
     * Punch-in: late minutes (after grace), status, penalties.
     */
    public function evaluatePunchIn(Employee $employee, Carbon $punchTime, bool $isOffDay, $shift): array
    {
        $policy = $this->resolvePolicy($employee, $punchTime);
        $times = $this->getShiftTimes($shift, $punchTime);
        $dateStr = $punchTime->format('Y-m-d');

        $isLate = false;
        $lateMinutes = 0;
        $timeLate = null;
        $attendanceStatus = 'present';
        $penalties = [];

        if ($times['in'] && !$isOffDay) {
            $shiftInDt = Carbon::parse($dateStr . ' ' . $times['in']);
            $rawLate = max(0, $shiftInDt->diffInMinutes($punchTime, false));
            $grace = (int) ($policy->late_grace_minutes ?? 0);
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

        if ($policy && $isLate && $this->lateWithinAllowedCount($employee->id, $punchTime, $policy)) {
            $penalties = $this->matchPenaltyRules($policy, 'late', $lateMinutes, $punchTime);
            $this->applyAutoPenalties($employee, $penalties, $policy, $punchTime);
        }

        return [
            'policy' => $policy,
            'is_late' => $isLate,
            'late_minutes' => $lateMinutes,
            'time_late' => $timeLate,
            'attendance_status' => $attendanceStatus,
            'shift_in' => $times['in'],
            'shift_out' => $times['out'],
            'penalties' => $penalties,
        ];
    }

    /**
     * Punch-out: early leave, short hours, overtime, penalties.
     */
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
                $grace = (int) ($policy->early_exit_grace_minutes ?? 0);
                $earlyMinutes = max(0, $rawEarly - $grace);
                if ($earlyMinutes > 0) {
                    $earlyLeaving = $this->formatMinutes($earlyMinutes);
                }
            }
        }

        $overtimeHours = 0.0;
        $overtime = '00:00';
        $overtimeStatus = null;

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

        $penalties = [];
        $shortMinutes = 0;

        if ($policy && !$isOffDay && $times['in'] && $times['out']) {
            $shiftMinutes = Carbon::parse($dateStr . ' ' . $times['in'])
                ->diffInMinutes(Carbon::parse($dateStr . ' ' . $times['out']));
            $shortMinutes = max(0, $shiftMinutes - $totalMinutes);

            if ($earlyMinutes > 0) {
                $penalties = array_merge(
                    $penalties,
                    $this->matchPenaltyRules($policy, 'early_exit', $earlyMinutes, $clockOut)
                );
            }
            if ($shortMinutes > 0) {
                $penalties = array_merge(
                    $penalties,
                    $this->matchPenaltyRules($policy, 'short_hours', $shortMinutes, $clockOut)
                );
            }

            if ($penalties !== []) {
                $this->applyAutoPenalties($employee, $penalties, $policy, $clockOut);
            }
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
            'penalties' => $penalties,
        ];
    }

    protected function lateWithinAllowedCount(int $employeeId, Carbon $date, AttendancePolicy $policy): bool
    {
        $allowed = (int) ($policy->late_allowed_count ?? 0);
        if ($allowed <= 0) {
            return true;
        }

        $monthCount = Attendance::where('employee_id', $employeeId)
            ->whereYear('attendance_date', $date->year)
            ->whereMonth('attendance_date', $date->month)
            ->where('time_late', '!=', '00:00')
            ->whereNotNull('time_late')
            ->where('time_late', '!=', '')
            ->count();

        return $monthCount >= $allowed;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function matchPenaltyRules(
        AttendancePolicy $policy,
        string $eventType,
        int $value,
        Carbon $date
    ): array {
        if ($value <= 0) {
            return [];
        }

        $rules = $policy->penaltyRules
            ->where('event_type', $eventType)
            ->filter(fn (AttendancePenaltyRule $rule) => $this->ruleIsEffective($rule, $date))
            ->filter(fn (AttendancePenaltyRule $rule) => $value >= (int) $rule->threshold);

        if ($rules->isEmpty()) {
            return [];
        }

        $matched = $rules->sortByDesc('threshold')->first();

        return [[
            'event_type' => $matched->event_type,
            'threshold' => (int) $matched->threshold,
            'penalty_mode' => $matched->penalty_mode,
            'penalty_value' => (float) $matched->penalty_value,
            'leave_type_id' => $matched->leave_type_id,
        ]];
    }

    protected function ruleIsEffective(AttendancePenaltyRule $rule, Carbon $date): bool
    {
        if (!$rule->status) {
            return false;
        }
        if ($rule->effective_from && $date->lt(Carbon::parse($rule->effective_from)->startOfDay())) {
            return false;
        }
        if ($rule->effective_to && $date->gt(Carbon::parse($rule->effective_to)->endOfDay())) {
            return false;
        }

        return true;
    }

    protected function applyAutoPenalties(
        Employee $employee,
        array $penalties,
        AttendancePolicy $policy,
        Carbon $date
    ): void {
        foreach ($penalties as $penalty) {
            $mode = $penalty['penalty_mode'] ?? '';
            $days = (float) ($penalty['penalty_value'] ?? 0);

            if ($mode === 'warning') {
                Warning::create([
                    'subject' => 'Attendance: ' . str_replace('_', ' ', $penalty['event_type']),
                    'description' => 'Auto penalty on ' . $date->format('Y-m-d'),
                    'company_id' => $employee->company_id,
                    'warning_to' => $employee->id,
                    'warning_type' => null,
                    'warning_date' => $date->format(env('Date_Format', 'Y-m-d')),
                    'status' => 'active',
                ]);
                continue;
            }

            if ($mode === 'leave' && $policy->auto_leave_deduction) {
                $leaveTypeId = $penalty['leave_type_id'] ?? $policy->deduct_leave_type_id;
                if ($leaveTypeId && $days > 0) {
                    $this->deductLeaveBalance($employee->id, (int) $leaveTypeId, $days);
                }
            }

            if ($mode === 'lop' && $policy->auto_lop_enabled && $days > 0) {
                // LOP is reflected via attendance_status for payroll integration
                continue;
            }
        }
    }

    protected function deductLeaveBalance(int $employeeId, int $leaveTypeId, float $days): void
    {
        $allocation = EmployeeLeaveAllocation::where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->orderByDesc('id')
            ->first();

        if ($allocation && $allocation->remaining_leave !== null) {
            $allocation->remaining_leave = max(0, (float) $allocation->remaining_leave - $days);
            $allocation->save();
        }
    }

    protected function formatMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
