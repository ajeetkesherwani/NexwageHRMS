<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AutoPunchOut extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hrms:auto-punch-out';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically punches out employees who forgot to clock out, 2 hours after their shift ends.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $now = Carbon::now();
        // The database stores the date in Y-m-d, even though the mutator converts it to d-m-Y when reading
        $today = $now->format('Y-m-d'); 
        
        $this->info("Running AutoPunchOut command at {$now->toDateTimeString()}");

        // Get attendances for today where clock_out is empty and clock_in is not empty
        $attendances = Attendance::with(['employee.officeShift.weekdays'])
            ->where('attendance_date', $today)
            ->where(function ($query) {
                $query->whereNotNull('clock_in')->where('clock_in', '!=', '');
            })
            ->where(function ($query) {
                $query->whereNull('clock_out')->orWhere('clock_out', '');
            })
            ->get();

        if ($attendances->isEmpty()) {
            $this->info("No open attendances found for today.");
            return Command::SUCCESS;
        }

        $punchedOutCount = 0;

        // Day of week 0 (Sunday) to 6 (Saturday) - assuming Carbon matches your shift week days
        $dayOfWeek = $now->dayOfWeek;

        foreach ($attendances as $attendance) {
            $employee = $attendance->employee;
            if (!$employee || !$employee->officeShift) {
                continue;
            }

            $shift = $employee->officeShift;
            
            // Get the shift timing for today
            $weekday = $shift->daysByWeek()->get($dayOfWeek);

            if (!$weekday || $weekday->is_off || !$weekday->out_time) {
                // If it's off day or out_time is missing, we can't determine the end time automatically
                continue;
            }

            // Create carbon instances for out_time today
            $outTimeStr = $weekday->out_time;
            try {
                // Assuming out_time is like "19:00:00"
                $outTime = Carbon::createFromFormat('Y-m-d H:i:s', $today . ' ' . $outTimeStr);
            } catch (\Exception $e) {
                try {
                    $outTime = Carbon::createFromFormat('Y-m-d H:i', $today . ' ' . $outTimeStr);
                } catch (\Exception $e) {
                    continue;
                }
            }

            // Check if 2 hours have passed since the shift's out_time
            if ($now->greaterThanOrEqualTo($outTime->copy()->addHours(2))) {
                // Punch out the employee using their exact out_time
                $attendance->clock_out = $outTime->format('H:i:s');
                
                try {
                    $clock_in_time = Carbon::parse($today . ' ' . $attendance->clock_in);
                    $total_work = $clock_in_time->diff($outTime)->format('%H:%I');
                    $attendance->total_work = $total_work;
                } catch (\Exception $e) {
                    $attendance->total_work = '00:00';
                }
                
                $attendance->early_leaving = '00:00';
                $attendance->overtime = '00:00';
                $attendance->save();

                $punchedOutCount++;
                $this->info("Auto punched out Employee ID {$employee->id} at {$attendance->clock_out}");
                Log::info("Auto punched out Employee ID {$employee->id} for Attendance ID {$attendance->id} at {$attendance->clock_out}");
            }
        }

        $this->info("Successfully punched out {$punchedOutCount} employees.");

        return Command::SUCCESS;
    }
}
