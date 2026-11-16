<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendancePolicyLog;
use App\Models\Employee;
use App\Models\leave as Leave;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Single source of truth for per-day attendance status (reports, monthly grid, cron absent).
 */
class AttendanceDayStatusService
{
    public function __construct(
        protected AttendancePolicyService $policyService,
    ) {
    }

    public function toStorageDate(string|Carbon $date): string
    {
        if ($date instanceof Carbon) {
            return $date->format('Y-m-d');
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }

        $format = env('Date_Format') ?: 'Y-m-d';

        try {
            return Carbon::createFromFormat($format, $date)->format('Y-m-d');
        } catch (\Exception $e) {
            try {
                return Carbon::parse($date)->format('Y-m-d');
            } catch (\Exception $e) {
                return ''; // Fallback for unparseable dates
            }
        }
    }

    /**
     * Group attendance rows by Y-m-d (avoids formatted accessor mismatch).
     *
     * @param  Collection<int, Attendance>  $attendances
     * @return array<string, Collection<int, Attendance>>
     */
    public function groupAttendancesByDate(Collection $attendances): array
    {
        return $attendances->groupBy(fn (Attendance $a) => $a->getRawOriginal('attendance_date'))->all();
    }

    /**
     * @param  Collection<int, Attendance>|null  $dayAttendances  Records for this day only
     * @return array{
     *   code: string,
     *   label: string,
     *   counts_as_present: bool,
     *   counts_as_absent: bool,
     *   counts_as_half_day: bool,
     *   counts_as_leave: bool,
     *   is_pending: bool,
     * }
     */
    public function resolveDay(
        Employee $employee,
        string $dateYmd,
        ?Collection $dayAttendances = null,
        ?Carbon $asOf = null
    ): array {
        $dateYmd = $this->toStorageDate($dateYmd);
        $date = Carbon::parse($dateYmd)->startOfDay();
        $asOf = ($asOf ?? Carbon::now())->copy()->startOfDay();

        $employee->loadMissing(['officeShift', 'company.companyHolidays']);

        if ($employee->joining_date) {
            $joinYmd = $this->toStorageDate($employee->joining_date);
            if ($dateYmd < $joinYmd) {
                return $this->result('N', __('Not Join'), false, false, false, false, false);
            }
        }

        if ($employee->exit_date) {
            $exitYmd = $this->toStorageDate($employee->exit_date);
            if ($dateYmd > $exitYmd) {
                return $this->result('', '—', false, false, false, false, false);
            }
        }

        $dayInKey = strtolower($date->format('l')) . '_in';
        $shift = $employee->officeShift;
        $isShiftOff = !$shift || empty($shift->{$dayInKey}) || $shift->isOffOn($date);

        if ($isShiftOff) {
            return $this->result('O', __('Off Day'), false, false, false, false, false);
        }

        if ($this->isHoliday($employee, $dateYmd)) {
            return $this->result('H', trans('file.Holiday'), false, false, false, false, false);
        }

        $onLeave = $this->isOnApprovedLeave($employee->id, $dateYmd);

        $records = $dayAttendances ?? collect();
        $hasRealPunch = $records->contains(fn (Attendance $a) => $this->hasClockIn($a));

        if ($onLeave && !$hasRealPunch) {
            return $this->result('L', __('On Leave'), false, false, false, true, false);
        }

        if ($records->isNotEmpty()) {
            return $this->resolveFromAttendanceRecords($records, $onLeave);
        }

        if ($date->gt($asOf)) {
            return $this->result('', '—', false, false, false, false, false);
        }

        if ($date->equalTo($asOf)) {
            return $this->result('', __('Pending'), false, false, false, false, true);
        }

        return $this->result('A', trans('file.Absent'), false, true, false, false, false);
    }

    /**
     * @return array{code: string, label: string, counts_as_present: bool, counts_as_absent: bool, counts_as_half_day: bool, counts_as_leave: bool, is_pending: bool}
     */
    protected function resolveFromAttendanceRecords(Collection $records, bool $onLeave): array
    {
        $primary = $records->sortByDesc('id')->first();
        $hasClockIn = $records->contains(fn (Attendance $a) => $this->hasClockIn($a));

        if ($onLeave && $hasClockIn) {
            return $this->result('P', __('Present') . ' (' . __('On Leave') . ')', true, false, false, false, false);
        }

        if ($primary && (int) $primary->clock_in_out === 1 && $hasClockIn) {
            return $this->result('P', trans('file.present'), true, false, false, false, false);
        }

        // A row without a real clock-in is not evidence of attendance. Legacy
        // placeholder rows may have a null/default status, so resolve them absent.
        $status = strtolower((string) ($primary->attendance_status ?? ($hasClockIn ? 'present' : 'absent')));
        if (!$hasClockIn && !in_array($status, ['absent', 'half_day'], true)) {
            $status = 'absent';
        }

        return match ($status) {
            'half_day' => $this->result('HD', __('Half Day'), true, false, true, false, false),
            'absent' => $hasClockIn
                ? $this->result('A', __('Absent') . ' (' . __('Late') . ')', false, true, false, false, false)
                : $this->result('A', trans('file.Absent'), false, true, false, false, false),
            default => $this->result('P', trans('file.present'), true, false, false, false, false),
        };
    }

    public function formatListStatus(?Attendance $attendance, string $dateYmd, Employee $employee): string
    {
        $records = $attendance
            ? collect([$attendance])
            : collect();

        return $this->resolveDay($employee, $dateYmd, $records)['label'];
    }

    /**
     * Mark employees absent for a calendar day (no clock-in). Applies attendance policy actions.
     *
     * @return array{marked: int, skipped: int}
     */
    public function markMissedAbsencesForDate(
        string $dateYmd,
        ?int $companyId = null,
        bool $includeTodayAfterShift = false
    ): array
    {
        $dateYmd = $this->toStorageDate($dateYmd);
        $date = Carbon::parse($dateYmd);

        if ($date->isFuture()) {
            return ['marked' => 0, 'skipped' => 0];
        }

        $marked = 0;
        $skipped = 0;

        $query = Employee::with(['officeShift.weekdays', 'officeShift.weekRules', 'company.companyHolidays'])
            ->where('is_active', 1)
            ->whereNull('exit_date');

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        $query->chunkById(100, function ($employees) use ($dateYmd, $date, $includeTodayAfterShift, &$marked, &$skipped) {
            foreach ($employees as $employee) {
                if ($includeTodayAfterShift && $dateYmd === Carbon::today(config('app.timezone'))->toDateString()) {
                    $shift = $employee->officeShift;
                    $shiftTimes = $this->policyService->getShiftTimes($shift, $date);
                    if (
                        !$shift
                        || $shift->isOffOn($date)
                        || !$shiftTimes['in']
                        || !$shiftTimes['out']
                        || Carbon::now(config('app.timezone'))->lt(Carbon::parse($dateYmd . ' ' . $shiftTimes['out'], config('app.timezone')))
                    ) {
                        $skipped++;

                        continue;
                    }
                }

                DB::transaction(function () use ($employee, $dateYmd, $includeTodayAfterShift, &$marked, &$skipped) {
                    Employee::whereKey($employee->id)->lockForUpdate()->first();
                    $dayAttendances = Attendance::where('employee_id', $employee->id)
                        ->whereDate('attendance_date', $dateYmd)
                        ->lockForUpdate()
                        ->get();

                    $resolved = $this->resolveDay($employee, $dateYmd, $dayAttendances);
                    if (
                        $includeTodayAfterShift
                        && $dateYmd === Carbon::today(config('app.timezone'))->toDateString()
                        && $resolved['is_pending']
                    ) {
                        $resolved['is_pending'] = false;
                        $resolved['code'] = 'A';
                    }

                    if ($resolved['is_pending'] || $resolved['code'] !== 'A') {
                        $skipped++;

                        return;
                    }

                    $attendance = $dayAttendances->sortByDesc('id')->first();
                    if (!$attendance) {
                        $attendance = Attendance::create([
                            'employee_id' => $employee->id,
                            'attendance_date' => $dateYmd,
                            'clock_in' => '00:00',
                            'clock_out' => '00:00',
                            'clock_in_ip' => '',
                            'clock_out_ip' => '',
                            'clock_in_out' => 0,
                            'time_late' => '00:00',
                            'early_leaving' => '00:00',
                            'overtime' => '00:00',
                            'total_work' => '00:00',
                            'total_rest' => '00:00',
                            'attendance_status' => 'absent',
                        ]);
                    } else {
                        $attendance->attendance_status = 'absent';
                        $attendance->save();
                    }

                    $actionDate = Carbon::parse($dateYmd);
                    $policy = $this->policyService->resolvePolicy($employee, $actionDate);
                    $actionsAlreadyApplied = AttendancePolicyLog::where('attendance_id', $attendance->id)->exists();
                    if ($policy && !$actionsAlreadyApplied) {
                        $this->policyService->applyStatusActions(
                            $employee,
                            $policy,
                            'absent',
                            $actionDate,
                            (int) $attendance->id
                        );
                    }

                    $marked++;
                    Log::info("Marked missed absent: employee #{$employee->id} on {$dateYmd}");
                });
            }
        });

        return ['marked' => $marked, 'skipped' => $skipped];
    }

    /**
     * Month summary for an employee (day-by-day counts).
     *
     * @param  Collection<int, Attendance>  $monthAttendances
     * @return array{present: int, absent: int, half_day: int, leave: int, holiday: int, off_day: int, pending: int, worked_days: int}
     */
    public function monthSummary(Employee $employee, string $monthYear, Collection $monthAttendances): array
    {
        $start = Carbon::parse('first day of ' . $monthYear)->startOfDay();
        $end = Carbon::parse('last day of ' . $monthYear)->endOfDay();
        $byDate = $this->groupAttendancesByDate($monthAttendances);

        $summary = [
            'present' => 0,
            'absent' => 0,
            'half_day' => 0,
            'leave' => 0,
            'holiday' => 0,
            'off_day' => 0,
            'pending' => 0,
            'worked_days' => 0,
        ];

        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $ymd = $day->format('Y-m-d');
            $dayRecords = isset($byDate[$ymd]) ? collect($byDate[$ymd]) : collect();
            $resolved = $this->resolveDay($employee, $ymd, $dayRecords);

            match ($resolved['code']) {
                'P' => $summary['present']++,
                'HD' => $summary['half_day']++,
                'A' => $summary['absent']++,
                'L' => $summary['leave']++,
                'H' => $summary['holiday']++,
                'O' => $summary['off_day']++,
                '' => $resolved['is_pending'] ? $summary['pending']++ : null,
                default => null,
            };

            if ($resolved['counts_as_present']) {
                $summary['worked_days']++;
            }
        }

        return $summary;
    }

    protected function hasClockIn(Attendance $attendance): bool
    {
        $clockIn = trim((string) $attendance->getRawOriginal('clock_in'));

        return $clockIn !== '' && $clockIn !== '00:00';
    }

    protected function isHoliday(Employee $employee, string $dateYmd): bool
    {
        if (!$employee->company || !$employee->company->companyHolidays) {
            return false;
        }

        foreach ($employee->company->companyHolidays as $holiday) {
            $start = $this->toStorageDate($holiday->start_date);
            $end = $this->toStorageDate($holiday->end_date);
            if ($start <= $dateYmd && $end >= $dateYmd) {
                return true;
            }
        }

        return false;
    }

    protected function isOnApprovedLeave(int $employeeId, string $dateYmd): bool
    {
        return Leave::where('employee_id', $employeeId)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $dateYmd)
            ->whereDate('end_date', '>=', $dateYmd)
            ->exists();
    }

    protected function result(
        string $code,
        string $label,
        bool $countsAsPresent,
        bool $countsAsAbsent,
        bool $countsAsHalfDay,
        bool $countsAsLeave,
        bool $isPending
    ): array {
        return [
            'code' => $code,
            'label' => $label,
            'counts_as_present' => $countsAsPresent,
            'counts_as_absent' => $countsAsAbsent,
            'counts_as_half_day' => $countsAsHalfDay,
            'counts_as_leave' => $countsAsLeave,
            'is_pending' => $isPending,
        ];
    }
}
