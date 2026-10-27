<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveType;
use Carbon\Carbon;

/**
 * Single place that decides how many leaves an employee has for a leave type.
 *
 * Balance rows are stored per "leave year". The `year` column holds the year in
 * which the leave year starts: a calendar-year type uses 2026 for Jan-Dec 2026,
 * a financial-year type (April start) uses 2026 for Apr 2026 - Mar 2027.
 *
 * Opening balance = leaves credited so far in the leave year + carry forward.
 * Credits:
 *  - Accrual based: accrual_per_month credited every month on allocation day.
 *  - Monthly:       allocation_value credited every month on allocation day.
 *  - Quarterly:     allocation_value credited every quarter (start + offset days).
 *  - Yearly:        allocation_value credited on allocation day/month.
 *  - Onboarding:    allocation_value once, at the start of the leave year.
 * Allocation day 29-31 falls back to the last day of shorter months (e.g. Feb).
 * Pro-rata only applies to lump-sum types (onboarding/yearly) for mid-year joiners;
 * periodic types are naturally pro-rata because credits start after joining.
 * "Leave per year" (allocated_day), when set, caps the credits in one leave year.
 */
class LeaveBalanceService
{
    public function leaveYear(LeaveType $leaveType, $date = null): int
    {
        return $leaveType->getYearStart($date)->year;
    }

    /**
     * Recalculate and save the balance row for the leave year containing $date.
     */
    public function refresh(LeaveType $leaveType, Employee $employee, $date = null): EmployeeLeaveBalance
    {
        $date = $date ? Carbon::parse($date) : Carbon::now();
        $year = $this->leaveYear($leaveType, $date);

        $record = EmployeeLeaveBalance::firstOrNew([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => $year,
        ]);

        $used = (float) ($record->used ?? 0);
        $opening = $this->credited($leaveType, $employee, $date) + $this->carryForward($leaveType, $employee, $year);

        $record->opening_balance = round($opening, 2);
        $record->used = $used;
        $record->remaining = round(max($opening - $used, 0), 2);
        $record->save();

        return $record;
    }

    /**
     * Leaves credited from the start of the leave year (or joining date) up to $date.
     */
    public function credited(LeaveType $leaveType, Employee $employee, Carbon $date): float
    {
        $yearStart = $leaveType->getYearStart($date);
        $yearEnd = $leaveType->getYearEnd($date);
        $joining = $this->joiningDate($employee);

        if ($joining->greaterThan($yearEnd)) {
            return 0;
        }

        $from = $joining->greaterThan($yearStart) ? $joining->copy()->startOfDay() : $yearStart->copy();
        $upTo = $date->copy()->endOfDay()->min($yearEnd);
        $isMidYearJoiner = $joining->greaterThan($yearStart);
        $value = (float) ($leaveType->allocation_value ?: $leaveType->allocated_day);

        if ($leaveType->is_accrual_based) {
            $perMonth = (float) ($leaveType->accrual_per_month ?: $value);
            $total = $perMonth * $this->monthlyCredits($leaveType, $yearStart, $from, $upTo);
        } else {
            switch ($leaveType->allocation_frequency) {
                case 'monthly':
                    $total = $value * $this->monthlyCredits($leaveType, $yearStart, $from, $upTo);
                    break;

                case 'quarterly':
                    $total = $value * $this->quarterlyCredits($leaveType, $yearStart, $from, $upTo);
                    break;

                case 'yearly':
                    $creditDate = $this->yearlyCreditDate($leaveType, $yearStart, $yearEnd);
                    $total = $creditDate->lessThanOrEqualTo($upTo) ? $value : 0;
                    if ($total > 0 && $leaveType->pro_rata_applicable && $isMidYearJoiner) {
                        $total = $value * $this->remainingYearFactor($from, $yearStart, $yearEnd);
                    }
                    break;

                case 'onboarding':
                default:
                    $total = $value;
                    if ($leaveType->pro_rata_applicable && $isMidYearJoiner) {
                        $total = $value * $this->remainingYearFactor($from, $yearStart, $yearEnd);
                    }
                    break;
            }
        }

        $cap = (float) $leaveType->allocated_day;
        if ($cap > 0) {
            $total = min($total, $cap);
        }

        return round(max($total, 0), 2);
    }

    /**
     * Unused leaves of the previous leave year, limited by max_carry_forward.
     */
    public function carryForward(LeaveType $leaveType, Employee $employee, int $year): float
    {
        if (! $leaveType->carry_forward_allowed) {
            return 0;
        }

        $previous = EmployeeLeaveBalance::where('employee_id', $employee->id)
            ->where('leave_type_id', $leaveType->id)
            ->where('year', $year - 1)
            ->first();

        if (! $previous) {
            return 0;
        }

        $unused = max((float) $previous->opening_balance - (float) $previous->used, 0);
        $max = (float) $leaveType->max_carry_forward;

        return round($max > 0 ? min($unused, $max) : $unused, 2);
    }

    /** Number of monthly credit dates that fall within [$from, $upTo]. */
    protected function monthlyCredits(LeaveType $leaveType, Carbon $yearStart, Carbon $from, Carbon $upTo): int
    {
        $day = (int) ($leaveType->allocation_day ?: 1);
        $count = 0;

        for ($i = 0; $i < 12; $i++) {
            $month = $yearStart->copy()->startOfMonth()->addMonthsNoOverflow($i);
            $creditDate = $month->copy()->day(min($day, $month->daysInMonth));

            if ($creditDate->greaterThan($upTo)) {
                break;
            }
            if ($creditDate->greaterThanOrEqualTo($from)) {
                $count++;
            }
        }

        return $count;
    }

    /** Number of quarterly credit dates that fall within [$from, $upTo]. */
    protected function quarterlyCredits(LeaveType $leaveType, Carbon $yearStart, Carbon $from, Carbon $upTo): int
    {
        $offset = (int) ($leaveType->allocation_offset_days ?? 0);
        $count = 0;

        for ($q = 0; $q < 4; $q++) {
            $creditDate = $yearStart->copy()->addMonthsNoOverflow($q * 3)->addDays($offset);

            if ($creditDate->greaterThan($upTo)) {
                break;
            }
            if ($creditDate->greaterThanOrEqualTo($from)) {
                $count++;
            }
        }

        return $count;
    }

    protected function yearlyCreditDate(LeaveType $leaveType, Carbon $yearStart, Carbon $yearEnd): Carbon
    {
        if (! $leaveType->allocation_month) {
            return $yearStart->copy();
        }

        // Pick the occurrence of allocation_month that lies inside this leave year
        $year = $leaveType->allocation_month >= $yearStart->month ? $yearStart->year : $yearEnd->year;
        $month = Carbon::create($year, $leaveType->allocation_month, 1);

        return $month->day(min((int) ($leaveType->allocation_day ?: 1), $month->daysInMonth))->startOfDay();
    }

    protected function remainingYearFactor(Carbon $from, Carbon $yearStart, Carbon $yearEnd): float
    {
        $totalDays = $yearStart->diffInDays($yearEnd) + 1;
        $remaining = $from->diffInDays($yearEnd) + 1;

        return min($remaining / $totalDays, 1);
    }

    protected function joiningDate(Employee $employee): Carbon
    {
        // Missing / zero joining date: treat as an existing employee (no joining restriction)
        $raw = $employee->getRawOriginal('joining_date');
        if (empty($raw) || str_starts_with((string) $raw, '0000')) {
            return Carbon::create(1970, 1, 1);
        }

        try {
            return Carbon::parse($raw)->startOfDay();
        } catch (\Throwable) {
            return Carbon::create(1970, 1, 1);
        }
    }
}
