<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\AttendancePolicyLog;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Services\AttendanceDayStatusService;
use App\Services\AttendancePolicyService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ApplyAttendanceRules extends Command
{
    protected $signature = 'hrms:apply-attendance-rules
                            {--date= : Date to process (Y-m-d), defaults to today}
                            {--company= : Optional company/branch id filter}
                            {--dry-run : Preview rule outcomes without saving changes}';

    protected $description = 'Check recorded punches and apply missing attendance policy rules (supports --dry-run).';

    public function handle(
        AttendancePolicyService $policyService,
        AttendanceDayStatusService $dayStatusService
    ): int
    {
        $timezone = config('app.timezone', 'Asia/Kolkata');
        $dateInput = $this->option('date') ?: Carbon::now($timezone)->format('Y-m-d');
        $dateParts = explode('-', $dateInput);
        if (
            count($dateParts) !== 3
            || !ctype_digit($dateParts[0])
            || !ctype_digit($dateParts[1])
            || !ctype_digit($dateParts[2])
            || !checkdate((int) $dateParts[1], (int) $dateParts[2], (int) $dateParts[0])
        ) {
            $this->error('Invalid date. Use Y-m-d format, for example 2026-11-02.');

            return Command::FAILURE;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $dateInput, $timezone);

        if ($date->format('Y-m-d') !== $dateInput) {
            $this->error('Invalid date. Use Y-m-d format, for example 2026-11-02.');

            return Command::FAILURE;
        }

        if ($date->isFuture()) {
            $this->error('Attendance rules cannot be applied to a future date.');

            return Command::FAILURE;
        }

        $companyOption = $this->option('company');
        if ($companyOption !== null && (!ctype_digit((string) $companyOption) || (int) $companyOption <= 0)) {
            $this->error('Company must be a positive numeric company/branch id.');

            return Command::FAILURE;
        }

        $companyId = $companyOption !== null ? (int) $companyOption : null;
        $dryRun = (bool) $this->option('dry-run');
        $this->info(($dryRun ? 'Previewing' : 'Applying') . " attendance rules for {$date->format('Y-m-d')}...");

        $stats = ['punch_in' => 0, 'punch_out' => 0, 'skipped' => 0];
        $absenceStats = ['marked' => 0, 'skipped' => 0];
        $plans = [];

        if ($dryRun) {
            DB::beginTransaction();
        }

        try {
            Attendance::with([
                'employee.officeShift.weekdays',
                'employee.officeShift.weekRules',
                'employee.company.companyHolidays',
                'overtimeRequest',
            ])
                ->whereDate('attendance_date', $date->format('Y-m-d'))
                ->whereHas('employee', function ($query) use ($companyId) {
                    if ($companyId) {
                        $query->where('company_id', $companyId);
                    }
                })
                ->chunkById(100, function ($attendances) use ($date, $policyService, $dryRun, &$stats, &$plans) {
                foreach ($attendances as $attendance) {
                    $employee = $attendance->employee;
                    if (!$employee || !$attendance->clock_in || $attendance->clock_in === '00:00') {
                        $stats['skipped']++;

                        continue;
                    }

                    if (!$dryRun) {
                        DB::beginTransaction();
                    }
                    try {
                        $attendanceDate = $date->copy()->setTimeFromTimeString($attendance->clock_in);
                        $shift = $employee->officeShift;
                        $isOffDay = (bool) $attendance->is_off_day
                            || ($shift && $shift->isOffOn($date))
                            || $this->isHoliday($employee, $date);
                        $scheduledTimes = $policyService->getShiftTimes($shift, $date);

                        $hasPunchInActions = AttendancePolicyLog::where('attendance_id', $attendance->id)
                            ->whereIn('attendance_status', ['late', 'half_day', 'absent'])
                            ->exists();
                        $punchIn = null;
                        $punchInSummary = 'Already evaluated';
                        $shiftName = $shift?->name ?? 'No shift assigned';
                        $shiftHours = $scheduledTimes['in'] && $scheduledTimes['out']
                            ? "{$scheduledTimes['in']} - {$scheduledTimes['out']}"
                            : 'No schedule';
                        $actions = ['logs' => []];

                        if (!$hasPunchInActions) {
                            $punchIn = $policyService->evaluatePunchIn(
                                $employee,
                                $attendanceDate,
                                $isOffDay,
                                $shift,
                                (int) $attendance->id
                            );
                            $actions = $punchIn['actions'];
                            $punchInSummary = $punchIn['attendance_status'];
                            if ($punchIn['raw_late_minutes'] > 0) {
                                $punchInSummary .= " ({$punchIn['raw_late_minutes']} min after shift start";
                                if ($punchIn['late_grace_minutes'] > 0) {
                                    $punchInSummary .= ", {$punchIn['late_grace_minutes']} min grace";
                                }
                                if ($punchIn['late_minutes'] > 0) {
                                    $punchInSummary .= ", {$punchIn['late_minutes']} min counted late";
                                } else {
                                    $punchInSummary .= ', within grace';
                                }
                                $punchInSummary .= ')';
                            } elseif (!$punchIn['shift_in']) {
                                $punchInSummary .= ' (no scheduled start time)';
                            } elseif ($isOffDay) {
                                $punchInSummary .= ' (off day/holiday)';
                            }

                            $attendance->update([
                                'attendance_status' => $punchIn['attendance_status'],
                                'time_late' => $punchIn['time_late'] ?? '00:00',
                            ]);
                            $stats['punch_in']++;
                        }

                        $punchOutSummary = 'No punch-out recorded';
                        if ($attendance->clock_out && $attendance->clock_out !== '00:00') {
                            $hasPunchOutActions = AttendancePolicyLog::where('attendance_id', $attendance->id)
                                ->whereIn('attendance_status', ['early_exit', 'short_hours'])
                                ->exists();

                            if ($hasPunchOutActions) {
                                $punchOutSummary = 'Already evaluated';
                            } else {
                                $clockOut = $date->copy()->setTimeFromTimeString($attendance->clock_out);
                                $punchOut = $policyService->evaluatePunchOut(
                                    $employee,
                                    $attendanceDate,
                                    $clockOut,
                                    $isOffDay,
                                    $shift,
                                    $employee->company,
                                    null,
                                    (int) $attendance->id
                                );
                                $actions = $this->mergeActions($actions, $punchOut['actions']);

                                $overtimeRequest = $attendance->overtimeRequest;
                                if ($punchOut['overtime_hours'] > 0) {
                                    $overtimeRequest = $overtimeRequest ?: OvertimeRequest::firstOrCreate(
                                        ['employee_id' => $employee->id, 'attendance_id' => $attendance->id],
                                        [
                                            'hours' => $punchOut['overtime_hours'],
                                            'status' => 'pending',
                                            'reason' => 'Attendance policy overtime',
                                        ]
                                    );
                                }

                                $attendanceData = [
                                    'total_work' => $punchOut['total_work'],
                                    'early_leaving' => $punchOut['early_leaving'] ?? '00:00',
                                ];
                                if (!$attendance->overtimeRequest) {
                                    $attendanceData['overtime'] = $punchOut['overtime'];
                                    $attendanceData['overtime_hours'] = $punchOut['overtime_hours'];
                                    $attendanceData['overtime_status'] = $overtimeRequest?->status;
                                }

                                $attendance->update($attendanceData);
                                $punchOutSummary = "{$punchOut['total_work']} worked, "
                                    . ($punchOut['early_minutes'] > 0 ? "{$punchOut['early_minutes']} min early" : 'no early exit')
                                    . ", {$punchOut['overtime_hours']} OT hour(s)";
                                $stats['punch_out']++;
                            }
                        }

                        if ($dryRun) {
                            $actionSummaries = collect($actions['logs'] ?? [])
                                ->map(fn ($log) => $log->remarks ?: $log->action_type)
                                ->implode('; ');
                            $plans[] = [
                                $attendance->id,
                                $employee->id,
                                $shiftName,
                                $shiftHours,
                                $attendance->clock_in,
                                $punchInSummary,
                                $attendance->clock_out ?: '—',
                                $punchOutSummary,
                                $actionSummaries ?: 'No additional penalty action',
                            ];
                        }

                        if (!$dryRun) {
                            DB::commit();
                        }
                    } catch (\Throwable $exception) {
                        if (!$dryRun && DB::transactionLevel() > 0) {
                            DB::rollBack();
                        }

                        throw $exception;
                    }
                }
            });
            $absenceStats = $dayStatusService->markMissedAbsencesForDate(
                $date->format('Y-m-d'),
                $companyId,
                true
            );
            if ($dryRun) {
                DB::rollBack();
            }
        } catch (\Throwable $exception) {
            if ($dryRun && DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            throw $exception;
        }

        if ($dryRun) {
            $this->table(
                ['Attendance', 'Employee', 'Assigned shift', 'Shift hours', 'Punch in', 'Punch-in result', 'Punch out', 'Punch-out result', 'Policy actions'],
                $plans
            );
            $this->comment('Dry run only: all database changes were rolled back.');
            $this->comment("Absent records that would be created/updated: {$absenceStats['marked']}.");
        }

        $this->info(
            ($dryRun ? 'Preview complete.' : 'Done.') . " Punch-ins checked: {$stats['punch_in']}, "
            . "punch-outs checked: {$stats['punch_out']}, absent records: {$absenceStats['marked']}, "
            . "skipped: " . ($stats['skipped'] + $absenceStats['skipped']) . "."
        );

        return Command::SUCCESS;
    }

    protected function isHoliday(Employee $employee, Carbon $date): bool
    {
        $employee->loadMissing('company.companyHolidays');

        return (bool) $employee->company?->companyHolidays?->contains(function ($holiday) use ($date) {
            return $date->toDateString() >= Carbon::parse($holiday->start_date)->toDateString()
                && $date->toDateString() <= Carbon::parse($holiday->end_date)->toDateString();
        });
    }

    protected function mergeActions(array $current, array $additional): array
    {
        return [
            'logs' => array_merge($current['logs'] ?? [], $additional['logs'] ?? []),
        ];
    }
}
