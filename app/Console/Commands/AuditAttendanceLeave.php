<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AuditAttendanceLeave extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hrms:audit-attendance-leave
                            {--date= : Date to audit (Y-m-d), defaults to yesterday}
                            {--auto-close-missed : Auto-close attendances without clock_out}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Daily audit: validates attendance vs leave conflicts and auto-closes missed punch-outs.';

    public function handle(): int
    {
        $date = $this->option('date')
            ? Carbon::parse($this->option('date'))->format('Y-m-d')
            : Carbon::yesterday()->format('Y-m-d');

        $this->info("Auditing attendance for: {$date}");

        // -------------------------------------------------------------------
        // 1. Auto-close missed punch-outs (clock_in_out = 1, no clock_out)
        // -------------------------------------------------------------------
        if ($this->option('auto-close-missed')) {
            $missed = Attendance::whereDate('attendance_date', $date)
                ->where('clock_in_out', 1)
                ->whereNull('clock_out')
                ->get();

            foreach ($missed as $attendance) {
                $employee = Employee::with('officeShift')->find($attendance->employee_id);
                $shiftOutKey = strtolower(Carbon::parse($date)->format('l')) . '_out';
                $shiftOut = $employee->officeShift->$shiftOutKey ?? null;

                // Default: close at shift end or 17:00
                $autoClockOut = $shiftOut ?? '17:00';
                $attendance->update([
                    'clock_out'   => $autoClockOut,
                    'clock_in_out' => 0,
                    'attendance_status' => 'present',
                ]);

                Log::info("Auto-closed punch-out for employee #{$attendance->employee_id} on {$date} at {$autoClockOut}");
            }

            $this->info("Auto-closed {$missed->count()} missed punch-out(s).");
        }

        // -------------------------------------------------------------------
        // 2. Detect attendance on approved leave days → mark worked_on_leave
        // -------------------------------------------------------------------
        $attendancesOnDate = Attendance::whereDate('attendance_date', $date)->get();

        $conflicts = 0;
        foreach ($attendancesOnDate as $attendance) {
            $hasApprovedLeave = DB::table('leaves')
                ->where('employee_id', $attendance->employee_id)
                ->where('status', 'approved')
                ->whereDate('start_date', '<=', $date)
                ->whereDate('end_date', '>=', $date)
                ->exists();

            if ($hasApprovedLeave && !$attendance->is_leave_override) {
                $attendance->update([
                    'is_leave_override' => true,
                    'worked_on_leave'   => true,
                ]);
                $conflicts++;
                Log::info("Conflict: Employee #{$attendance->employee_id} worked on approved leave on {$date}.");
            }
        }

        $this->info("Resolved {$conflicts} attendance-leave conflict(s).");

        // -------------------------------------------------------------------
        // 3. Detect off-day workers → mark is_off_day and create OT requests
        // -------------------------------------------------------------------
        $otCreated = 0;
        $dayName = strtolower(Carbon::parse($date)->format('l')) . '_in';

        foreach ($attendancesOnDate as $attendance) {
            $employee = Employee::with('officeShift')->find($attendance->employee_id);
            if (!$employee || !$employee->officeShift) continue;

            $shiftIn = $employee->officeShift->$dayName;

            if (empty($shiftIn) && !$attendance->is_off_day) {
                // Off-day worker not yet marked
                $attendance->update(['is_off_day' => true]);

                // Create overtime request if not already present
                if ($attendance->clock_in && $attendance->clock_out && !$attendance->overtimeRequest) {
                    $start = Carbon::parse($date . ' ' . $attendance->clock_in);
                    $end   = Carbon::parse($date . ' ' . $attendance->clock_out);
                    $hours = round($start->diffInMinutes($end) / 60, 2);

                    if ($hours > 0) {
                        OvertimeRequest::create([
                            'employee_id'   => $attendance->employee_id,
                            'attendance_id' => $attendance->id,
                            'hours'         => $hours,
                            'status'        => 'pending',
                            'reason'        => 'Worked on off-day (audited)',
                        ]);
                        $otCreated++;
                    }
                }
            }
        }

        $this->info("Created {$otCreated} off-day overtime request(s).");
        $this->info('Audit complete.');

        return Command::SUCCESS;
    }
}
